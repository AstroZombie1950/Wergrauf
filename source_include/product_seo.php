<?php
/* product_seo.php — SEO карточки товара: разметка Schema.org (Product + BreadcrumbList),
   запасные title/description и H1 с цветом.
   Подключается из source_include/product_template.php и shower_system/product.php.
   JSON собирается массивом и выводится через json_encode — кавычки, переносы строк
   и прочие символы из описаний разметку не ломают. */

require_once $_SERVER['DOCUMENT_ROOT'] . '/reviews/helpers.php';

/* Абсолютный адрес картинки */
function ps_abs_url(string $url): string {
	return str_starts_with($url, '/') ? 'https://wergrauf.ru' . $url : $url;
}

/* Значение характеристики по ключу (spec_color, spec_material…) */
function ps_spec(array $product, string $key): string {
	foreach ($product['specs'] ?? [] as $spec) {
		if (($spec['key'] ?? '') === $key) return trim((string)($spec['value'] ?? ''));
	}
	return '';
}

/* Код модели из названия: «…тропическим душем 3P-30B» → 3P-30B */
function ps_model(string $name): string {
	// Хвосты через дефис — часть модели: FB-01G-L260, FB-02BY-L260
	if (preg_match_all('/\b([A-Z0-9]{1,5}-[A-Z0-9]{2,10}[A-Za-z]*(?:-[A-Z0-9]+)*)\b/u', $name, $m)) {
		return end($m[1]);
	}
	return '';
}

/* <script type="application/ld+json"> с готовым массивом */
function ps_script(array $data): string {
	$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT);
	return "\t<script type=\"application/ld+json\">\n" . $json . "\n\t</script>\n";
}

/**
 * Выводит разметку товара и хлебных крошек.
 * $canonical — полный адрес карточки, $section_name / $section_url — раздел каталога.
 */
function product_schema(array $product, string $canonical, string $section_name, string $section_url, string $section = ''): string {
	$name = (string)($product['name'] ?? '');

	// Описание — обычным текстом, без лишних пробелов и переносов
	// Описание без непроверяемых обещаний; пустое — вводный абзац карточки
	$description = trim(preg_replace('/\s+/u', ' ', strip_tags(product_description_clean((string)($product['description'] ?? '')))));
	if ($description === '') $description = product_lead($product, $section);

	// Картинки: главная + галерея, абсолютные адреса, до 5 штук
	$images = [];
	foreach (array_merge([(string)($product['image'] ?? '')], (array)($product['gallery'] ?? [])) as $img) {
		$img = trim((string)$img);
		if ($img !== '') $images[] = ps_abs_url($img);
	}
	$images = array_slice(array_values(array_unique($images)), 0, 5);
	if (!$images) $images = ['https://wergrauf.ru/images/logo_img.png'];

	$in_stock = (int)($product['stock'] ?? 0) > 0;

	$offer = [
		'@type'           => 'Offer',
		'price'           => (int)($product['price'] ?? 0),
		'priceCurrency'   => 'RUB',
		'priceValidUntil' => date('Y-m-d', strtotime('+1 year')),
		'availability'    => $in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
		'itemCondition'   => 'https://schema.org/NewCondition',
		'url'             => $canonical,
		'seller'          => ['@type' => 'Organization', 'name' => 'WERGRAUF'],
	];

	$data = [
		'@context' => 'https://schema.org',
		'@type'    => 'Product',
		'name'     => $name,
	];
	if ($description !== '') $data['description'] = $description;
	$data['image'] = count($images) === 1 ? $images[0] : $images;
	$data['sku']   = (string)($product['article'] ?? '');
	if ($model = ps_model($name))                          $data['model']    = $model;
	if ($color = ps_spec($product, 'spec_color'))          $data['color']    = $color;
	if ($material = ps_spec($product, 'spec_material'))    $data['material'] = $material;
	$data['brand']  = ['@type' => 'Brand', 'name' => 'WERGRAUF'];
	$data['offers'] = $offer;

	// Отзывы — только опубликованные и только если они есть
	$reviews = reviews_get_published((string)($product['article'] ?? ''));
	if ($reviews) {
		$data['aggregateRating'] = [
			'@type'       => 'AggregateRating',
			'ratingValue' => round(reviews_avg($reviews), 1),
			'reviewCount' => count($reviews),
			'bestRating'  => 5,
			'worstRating' => 1,
		];
		$data['review'] = [];
		foreach (array_slice($reviews, 0, 10) as $r) {
			$review = [
				'@type'        => 'Review',
				'author'       => ['@type' => 'Person', 'name' => trim((string)($r['name'] ?? '')) ?: 'Покупатель'],
				'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)($r['rating'] ?? 0), 'bestRating' => 5, 'worstRating' => 1],
				'reviewBody'   => trim((string)($r['text'] ?? '')),
			];
			if (!empty($r['created_at'])) $review['datePublished'] = date('Y-m-d', (int)$r['created_at']);
			$data['review'][] = $review;
		}
	}

	$breadcrumbs = [
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => [
			['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная',     'item' => 'https://wergrauf.ru/'],
			['@type' => 'ListItem', 'position' => 2, 'name' => $section_name, 'item' => 'https://wergrauf.ru' . $section_url],
			['@type' => 'ListItem', 'position' => 3, 'name' => $name,         'item' => $canonical],
		],
	];

	return ps_script($data) . ps_script($breadcrumbs);
}

/* ===== Цвет и H1 ===== */

/* Цвет из характеристики «Цвет»: «матовое золото;белый» → «матовое золото / белый» */
function ps_color(array $product): string {
	$parts = array_filter(array_map('trim', explode(';', ps_spec($product, 'spec_color'))));
	return implode(' / ', $parts);
}

/* Есть ли цвет уже в названии (по корню самого длинного слова каждого цвета) */
function ps_color_in_name(string $name, string $color): bool {
	foreach (explode(' / ', $color) as $part) {
		$words = preg_split('/\s+/u', $part);
		usort($words, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
		$stem = mb_substr($words[0] ?? '', 0, 5);
		if ($stem !== '' && mb_stripos($name, $stem) !== false) return true;
	}
	return false;
}

/* Название с цветом: «…3P-30B» → «…3P-30B, черный»; если цвет уже в названии — как есть */
function product_name_with_color(array $product): string {
	$name  = trim((string)($product['name'] ?? ''));
	$color = ps_color($product);
	if ($color === '' || ps_color_in_name($name, $color)) return $name;
	return $name . ', ' . $color;
}

/* ===== Title / description / вводный абзац карточки — генерируются для ВСЕХ товаров =====
   Мета-поля из Google-таблицы (meta_title, meta_description) больше не используются:
   синхронизация отключена 2026-11-28, тексты собираются по шаблону раздела под запросы
   из SEMANTIC-CORE.md. Название товара (H1) не меняется — к нему только дописывается цвет. */

/* Цвет в нужном роде: m — смеситель, f — душевая система / лейка, p — крючки */
function ps_color_form(array $product, string $gender = 'm'): string {
	$forms = [
		'черный'    => ['m' => 'черный',  'f' => 'черная',  'p' => 'черные'],
		'белый'     => ['m' => 'белый',   'f' => 'белая',   'p' => 'белые'],
		'матовый'   => ['m' => 'матовый', 'f' => 'матовая', 'p' => 'матовые'],
		'сатиновый' => ['m' => 'сатин',   'f' => 'сатин',   'p' => 'сатин'],
	];
	$parts = [];
	foreach (array_filter(array_map('trim', explode(';', mb_strtolower(ps_spec($product, 'spec_color'))))) as $part) {
		$parts[] = implode(' ', array_map(fn($w) => $forms[$w][$gender] ?? $w, preg_split('/\s+/u', $part)));
	}
	return implode(' / ', $parts);
}

/* Материал: «Нержавеющая стать; Латунь» → «нержавеющая сталь и латунь» */
function ps_material(array $product): string {
	$v = preg_replace('/\bстать\b/u', 'сталь', mb_strtolower(ps_spec($product, 'spec_material')));
	$parts = array_values(array_filter(array_map('trim', explode(';', $v))));
	if (count($parts) < 2) return $parts[0] ?? '';
	return implode(', ', array_slice($parts, 0, -1)) . ' и ' . end($parts);
}

/* «3 режима», «4 режима» */
function ps_modes(array $product): string {
	$n = (int)ps_spec($product, 'spec_modes_count');
	if ($n <= 0) return '';
	return $n . ' ' . ($n % 10 === 1 && $n % 100 !== 11 ? 'режим'
		: (in_array($n % 10, [2, 3, 4]) && !in_array($n % 100, [12, 13, 14]) ? 'режима' : 'режимов'));
}

/* Тип товара под запрос + род для цвета: ['Душевая система скрытого монтажа с тропическим душем 30×30', 'f'] */
function ps_type(array $p, string $section): array {
	$name = (string)($p['name'] ?? '');
	$low  = mb_strtolower($name);
	$desc = mb_strtolower((string)($p['description'] ?? ''));
	$slug = strtolower((string)($p['slug'] ?? ''));

	switch ($section) {
		case 'shower_system':
			$t = 'Душевая система' . (str_contains($low, 'скрытого монтажа') ? ' скрытого монтажа' : '') . ' с тропическим душем';
			if ($size = ps_spec($p, 'spec_shower_size')) $t .= ' ' . str_replace(['x', 'х', 'X', 'Х'], '×', $size);
			return [$t, 'f'];

		case 'kitchen_faucets':
			$f = [];
			if (str_contains($low, 'гибк')) $f[] = 'гибким изливом';
			if (str_contains($low, 'фильтр')) $f[] = 'фильтром для питьевой воды';
			elseif (str_contains($low . ' ' . $desc, 'питьев')) $f[] = 'краном для питьевой воды';
			return ['Смеситель для кухни' . ($f ? ' с ' . implode(' и ', $f) : ''), 'm'];

		case 'sink_faucets':
			$falls = str_contains($low, 'водопад');
			if (str_contains($slug, 'l260') || str_contains($low, 'высок')) {
				return ['Высокий смеситель' . ($falls ? '-водопад' : '') . ' для накладной раковины'
					. (str_contains($low, 'удлинен') ? ' с удлиненным изливом' : ''), 'm'];
			}
			return ['Смеситель для раковины' . ($falls ? ' водопад' . (str_contains($low, 'низк') ? ' низкий' : '') : ''), 'm'];

		case 'bath_faucets':
			return ['Смеситель для ванны с душем', 'm'];

		case 'floor_faucets':
			return ['Напольный смеситель для ванны' . (str_contains($low, 'водопад') ? ' водопад' : ''), 'm'];

		case 'hygienic_shower':
			$mount = str_contains($low, 'открытого монтажа') ? ' открытого монтажа'
				: (preg_match('/внутрь стены|скрыт|встраива/u', $desc) ? ' скрытого монтажа' : '');
			return ['Смеситель с гигиеническим душем' . $mount, 'm'];

		case 'towel_warmers':
			return ['Электрический полотенцесушитель лесенка'
				. (mb_strtolower(ps_spec($p, 'spec_shelf')) === 'да' ? ' с полкой' : ''), 'm'];
	}

	// Аксессуары, комплектующие: название без бренда, кода модели и цвета
	$t = preg_replace('/\b(wergrauf)\b/iu', '', $name);
	if ($model = ps_model($name)) $t = str_replace($model, '', $t);
	$t = preg_replace('/[.,]?\s*(черный|черная|хром|сатин|золото)\b.*$/iu', '', $t);   // «…FB-10B. Черный матовый»
	$t = trim(preg_replace(['/\s+([,.])/u', '/\s{2,}/u', '/^[,.\s]+|[,.\s]+$/u'], ['$1', ' ', ''], $t));
	$t = str_replace('Дозатор для моющего средства', 'Дозатор для жидкого мыла и моющего средства', $t);
	if (preg_match('/^удлинит/iu', $t)) $t = 'Удлинитель для душевой стойки';          // без «трубка. Переходник…»
	if (preg_match('/^донный клапан/iu', $t)) $t = 'Донный клапан для раковины клик-клак';
	if (preg_match('/^крючки/iu', $t)) $t = 'Самоклеящиеся крючки для ванной';
	$first = mb_strtolower(strtok($t, ' ') ?: '');
	$gender = in_array($first, ['крючки', 'самоклеящиеся'], true) ? 'p'
		: (preg_match('/^(душевая|лейка|удлинительная)/u', $first) ? 'f' : 'm');
	return [$t, $gender];
}

/* Ядро: «Душевая система с тропическим душем 30×30, черная, 3P-30B» */
function product_seo_core(array $p, string $section): string {
	[$type, $gender] = ps_type($p, $section);
	$model = ps_model((string)($p['name'] ?? ''));
	$parts = [$type];
	if ($color = ps_color_form($p, $gender)) $parts[] = $color;
	$parts[] = $model !== '' ? $model : 'арт. ' . ($p['article'] ?? '');
	return implode(', ', $parts);
}

/* Главные характеристики для description и вводного абзаца — по разделу, только из данных */
function product_key_specs(array $p, string $section): array {
	$out = [];
	$mat = ps_material($p);
	switch ($section) {
		case 'shower_system':
			$out[] = 'ручная лейка, излив и смеситель в комплекте';
			if ($m = ps_modes($p)) $out[] = $m;
			if ($h = ps_spec($p, 'spec_stand_height')) $out[] = 'стойка ' . preg_replace('/\s*см$/u', ' см', $h);
			break;
		case 'bath_faucets':
			$out[] = 'лейка и шланг в комплекте';
			break;
		case 'hygienic_shower':
			$out[] = 'лейка, шланг и держатель в комплекте';
			break;
		case 'towel_warmers':
			$out[] = 'с терморегулятором';
			if ($c = ps_spec($p, 'spec_connection')) $out[] = mb_strtolower($c) . ' подключение';
			$out[] = 'скрыто или в розетку';
			break;
	}
	if ($mat) $out[] = $mat;
	return $out;
}

/* title: «{ядро} — купить | WERGRAUF» */
function product_meta_title(array $product, string $section = ''): string {
	$core = product_seo_core($product, $section);
	// Длинное ядро (кухонные смесители) — без «купить», чтобы не раздувать заголовок
	return $core . (mb_strlen($core) > 70 ? ' | WERGRAUF' : ' — купить | WERGRAUF');
}

/* description до 160 символов: ядро, характеристики, цена, наличие, гарантия и доставка */
function product_meta_description(array $product, string $section = ''): string {
	$first = product_seo_core($product, $section) . '.';
	$specs = product_key_specs($product, $section);
	$sp = fn(array $l) => $l ? ' ' . mb_strtoupper(mb_substr(implode(', ', $l), 0, 1)) . mb_substr(implode(', ', $l), 1) . '.' : '';

	$price = (int)($product['price'] ?? 0);
	$offer = $price > 0 ? ' Цена ' . number_format($price, 0, '', ' ') . ' ₽' : '';
	if ($offer !== '' && (int)($product['stock'] ?? 0) > 0) $offer .= ', в наличии';
	if ($offer !== '') $offer .= '.';
	$tail = ' Гарантия 12 месяцев, доставка по России.';

	// Длинное — сначала укорачиваем характеристики, потом убираем хвост
	foreach ([
		$first . $sp($specs) . $offer . $tail,
		$first . $sp(array_slice($specs, 0, 2)) . $offer . $tail,
		$first . $sp(array_slice($specs, 0, 1)) . $offer . $tail,
		$first . $sp(array_slice($specs, 0, 2)) . $offer,
		$first . $offer . $tail,
		$first . $offer,
	] as $variant) {
		if (mb_strlen($variant) <= 160) return $variant;
	}
	return mb_strimwidth($first . $offer, 0, 160, '…');
}

/* Вводный абзац над описанием — уникальный для каждой карточки (у цветов одной модели
   общее описание). Только факты из данных товара. Возвращает обычный текст. */
function product_lead(array $p, string $section): string {
	$s = [product_seo_core($p, $section) . '.'];
	switch ($section) {
		case 'shower_system':
			$kit = 'В комплекте тропический душ';
			if ($size = ps_spec($p, 'spec_shower_size')) $kit .= ' ' . str_replace(['x', 'х', 'X', 'Х'], '×', $size) . ' см';
			$hose = trim((string)($p['Длина_шланга_см'] ?? ''));
			$kit .= ', ручная лейка' . (ctype_digit($hose) ? ' на шланге ' . $hose . ' см' : '') . ', смеситель и излив для набора воды';
			$s[] = $kit . (($m = ps_modes($p)) ? ' — ' . $m . '.' : '.');
			if ($h = ps_spec($p, 'spec_stand_height')) $s[] = 'Высота стойки — ' . preg_replace('/\s*см$/u', ' см', $h) . '.';
			break;
		case 'bath_faucets':
			$s[] = 'Настенный смеситель с изливом для набора воды, ручная лейка и шланг идут в комплекте.';
			break;
		case 'hygienic_shower':
			$s[] = 'Лейка, шланг и держатель идут в комплекте.';
			break;
		case 'towel_warmers':
			$s[] = 'С терморегулятором. Подключение — скрытое или вилкой в розетку'
				. (($c = ps_spec($p, 'spec_connection')) ? ', сторона подключения — ' . preg_replace('/ое$/u', 'ая', mb_strtolower($c)) : '') . '.';
			break;
	}
	$mat = ps_material($p);
	$coat = mb_strtolower(ps_spec($p, 'spec_coating'));
	if ($mat) $s[] = 'Материал — ' . $mat . ($coat !== '' && !str_contains($coat, ',') ? ', покрытие ' . $coat : '') . '.';
	$s[] = 'Гарантия 12 месяцев.';
	return implode(' ', $s);
}

/* Описание товара для вывода: без непроверяемых обещаний о происхождении
   (например «немецкого качества» в HS-20G). Данные товара не меняются. */
function product_description_clean(string $text): string {
	// Построчно, чтобы сохранить переносы (описание выводится через nl2br)
	$lines = preg_split('/\R/u', $text);
	foreach ($lines as &$line) {
		$sentences = preg_split('/(?<=[.!?])[ \t]+/u', $line);
		$line = implode(' ', array_filter($sentences, fn($x) => !preg_match('/немецк|германи/iu', $x)));
	}
	unset($line);
	return trim(implode("\n", $lines));
}

/* ===== Перелинковка: «Похожие товары» и «Другие товары из этой коллекции» =====
   Порядок постоянный (раньше был shuffle): робот видит одни и те же ссылки при каждом обходе. */

/* Модель из слага — часть до первого дефиса: 3p-30b → 3p */
function ps_slug_base(string $slug): string {
	return strtok($slug, '-') ?: $slug;
}

/* Похожие: та же модель в других цветах/размерах, затем ближайшие по цене. Только в наличии. */
function product_similar(array $products, array $current, int $limit = 6): array {
	$slug  = (string)($current['slug'] ?? '');
	$base  = ps_slug_base($slug);
	$price = (int)($current['price'] ?? 0);

	$pool = array_values(array_filter($products, fn($p) =>
		($p['slug'] ?? '') !== $slug && empty($p['hidden']) && (int)($p['stock'] ?? 0) > 0
	));
	usort($pool, fn($a, $b) =>
		[ps_slug_base((string)($a['slug'] ?? '')) !== $base, abs((int)($a['price'] ?? 0) - $price)]
		<=>
		[ps_slug_base((string)($b['slug'] ?? '')) !== $base, abs((int)($b['price'] ?? 0) - $price)]
	);
	return array_slice($pool, 0, $limit);
}

/* Товары той же коллекции из всех разделов: в наличии, по порядку разделов, внутри — по цене */
function product_collection_products(string $collection, string $current_slug, int $limit = 10): array {
	$collection = mb_strtolower(trim($collection));
	if ($collection === '') return [];

	$result = [];
	$sec_i  = 0;
	foreach (array_keys(SECTION_NAMES) as $sec) {
		$url = SECTION_URLS[$sec] ?? "/$sec/";
		foreach (load_products($sec) as $p) {
			if (($p['slug'] ?? '') === $current_slug) continue;
			if ((int)($p['stock'] ?? 0) <= 0) continue;
			if (!empty($p['hidden'])) continue;
			if (mb_strtolower(ps_spec($p, 'spec_collection')) !== $collection) continue;
			$p['_section_url'] = $url;
			$p['_sec_i']       = $sec_i;
			$result[] = $p;
		}
		$sec_i++;
	}
	usort($result, fn($a, $b) => [$a['_sec_i'], (int)$a['price']] <=> [$b['_sec_i'], (int)$b['price']]);
	return array_slice($result, 0, $limit);
}

/* ===== Варианты модели: цвета и размеры (переключатели на карточке) =====
   Слаг: <серия>-<размер/номер><код цвета>[хвост], например 3p-30b, fb-01g-l260, c-01b30.
   Модель = всё, кроме кода цвета: fb-01g → fb-01, fb-01g-l260 → fb-01|-l260, c-01b30 → c-01|30.
   Раньше моделью считались только буквы до дефиса — и fb-01g «переключался» на fb-10ch. */

const PS_COLOR_CODES = ['gm', 'gb', 'gw', 'ch', 'gr', 'b', 'g', 's', 'w'];

/* Код цвета по характеристике «Цвет» — для слагов без кода (старые b-330 и т. п.) */
function ps_color_code_from_spec(array $product): string {
	$c = mb_strtolower(ps_spec($product, 'spec_color'));
	if ($c === '' || str_contains($c, ';')) return '';
	foreach (['черн' => 'b', 'хром' => 'ch', 'графит' => 'gr', 'сатин' => 's', 'бел' => 'w', 'золот' => 'g'] as $stem => $code) {
		if (str_contains($c, $stem)) return $code;
	}
	return '';
}

function ps_parse_slug(string $slug, array $product = []): array {
	$slug = strtolower($slug);
	$dash = strpos($slug, '-');
	$base = $dash === false ? $slug : substr($slug, 0, $dash);
	$rest = $dash === false ? '' : substr($slug, $dash + 1);

	if (preg_match('/^(\d+)(' . implode('|', PS_COLOR_CODES) . ')(.*)$/', $rest, $m)) {
		[, $size, $color, $tail] = $m;
		return [
			'base'  => $base,
			'size'  => $size,
			'color' => $color,
			'tail'  => $tail,
			'model' => $base . '-' . $size . ($tail !== '' ? '|' . $tail : ''),
		];
	}
	// Кода цвета в слаге нет — модель = весь слаг, цвет берём из характеристики (для кружка)
	return ['base' => $base, 'size' => '', 'color' => ps_color_code_from_spec($product), 'tail' => '', 'model' => $slug];
}

/* Варианты текущего товара: ['parsed' => …, 'colors' => [код => слаг], 'sizes' => [размер => слаг]].
   Цвета — только той же модели. Размеры (если $has_sizes) — та же серия, тот же цвет и «хвост»,
   и только у слагов с кодом цвета (у старых слагов размеров не строим). */
function product_variants(array $products, array $current, bool $has_sizes): array {
	$cur = ps_parse_slug((string)($current['slug'] ?? ''), $current);
	$colors = [];
	$sizes  = [];

	foreach ($products as $p) {
		if (!empty($p['hidden']) || empty($p['slug'])) continue;
		$pp = ps_parse_slug((string)$p['slug'], $p);

		// Цвет: та же модель (старый b-330 и b-330ch — обе модели «b-330», совпадают сами)
		if ($pp['model'] === $cur['model'] && $pp['color'] !== '' && !isset($colors[$pp['color']])) {
			$colors[$pp['color']] = $p['slug'];
		}

		if ($has_sizes && $cur['size'] !== '' && $pp['size'] !== ''
			&& $pp['base'] === $cur['base'] && $pp['color'] === $cur['color'] && $pp['tail'] === $cur['tail']
			&& !isset($sizes[$pp['size']])) {
			$sizes[$pp['size']] = $p['slug'];
		}
	}
	// Текущий товар — всегда на своём месте (на случай двух товаров с одинаковым кодом)
	if ($cur['color'] !== '') $colors[$cur['color']] = $current['slug'];
	if ($cur['size'] !== '' && $sizes)  $sizes[$cur['size']] = $current['slug'];
	ksort($sizes, SORT_NATURAL);

	return ['parsed' => $cur, 'colors' => $colors, 'sizes' => $sizes];
}
