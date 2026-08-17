<?php
/* collections.php — подборки товаров («Готовые решения», «Распродажа»).
 *
 * Подборка не хранит сами товары: в data/collections.json лежат только артикулы,
 * а цены, наличие и картинки подтягиваются из обычных разделов при каждом
 * открытии страницы. Поэтому синхронизация с Google Sheets обновляет подборки
 * автоматически, а товар остаётся в своей категории.
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/helpers.php';

define('COLLECTIONS_FILE', DATA_DIR . 'collections.json');

/* Значения по умолчанию — с ними страницы работают ещё до первого сохранения в админке */
function collections_defaults(): array {
	return [
		'solutions' => [
			'title'       => 'Готовые решения',
			'url'         => '/solutions/',
			'heading'     => 'Готовые решения',
			'intro'       => 'Подобранные специалистами WERGRAUF комплекты для ванной, душа и кухни.',
			'description' => 'Готовые решения WERGRAUF — подобранные специалистами комплекты для ванной, душа и кухни. Цены, характеристики, доставка.',
			'articles'    => [],
			'prices'      => [],
		],
		'sale' => [
			'title'       => 'Распродажа',
			'url'         => '/sale/',
			'heading'     => 'Распродажа',
			'intro'       => 'Товары со скидкой. Количество ограничено.',
			'description' => 'Распродажа WERGRAUF — смесители, душевые системы и аксессуары со скидкой. Успейте купить по сниженной цене.',
			'articles'    => [],
			'prices'      => [],
		],
	];
}

/* Читает файл подборок, дополняя недостающие поля значениями по умолчанию */
function load_collections(): array {
	$defaults = collections_defaults();

	$saved = [];
	if (is_file(COLLECTIONS_FILE)) {
		$saved = json_decode(file_get_contents(COLLECTIONS_FILE), true) ?? [];
	}

	$result = [];
	foreach ($defaults as $key => $default) {
		$result[$key] = array_merge($default, is_array($saved[$key] ?? null) ? $saved[$key] : []);
		/* url менять нельзя — он завязан на папку с index.php */
		$result[$key]['url']      = $default['url'];
		$result[$key]['articles'] = array_values(array_filter(
			array_map('strval', (array)($result[$key]['articles'] ?? []))
		));

		/* Цены по акции: артикул => цена. Держим только положительные и только
		   для тех артикулов, что реально есть в подборке. */
		$prices = [];
		foreach ((array)($result[$key]['prices'] ?? []) as $article => $price) {
			$price = (int)$price;
			if ($price > 0 && in_array((string)$article, $result[$key]['articles'], true)) {
				$prices[(string)$article] = $price;
			}
		}
		$result[$key]['prices'] = $prices;
	}
	return $result;
}

function save_collections(array $collections): bool {
	return (bool)file_put_contents(
		COLLECTIONS_FILE,
		json_encode($collections, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
	);
}

/**
 * Собирает товары подборки по артикулам, сохраняя заданный в админке порядок.
 * К каждому товару добавляет _section / _section_url — ссылка на карточку
 * ведёт в тот раздел, где товар лежит на самом деле.
 *
 * Товары не в наличии из подборки не убираются (заказчик хочет их показывать),
 * но помечаются флагом _out_of_stock — карточка выводит их без кнопки покупки.
 * Скрытые товары (hidden) исключаются всегда: их прячут намеренно.
 *
 * @param array $prices артикул => цена по акции, перебивает цену из каталога
 */
function collection_products(array $articles, array $prices = []): array {
	if (!$articles) return [];

	$wanted = array_flip($articles);
	$found  = [];

	foreach (SECTION_URLS as $section => $section_url) {
		foreach (load_products($section) as $p) {
			$article = (string)($p['article'] ?? '');
			if ($article === '' || !isset($wanted[$article]) || isset($found[$article])) {
				continue;
			}
			if (!empty($p['hidden'])) {
				continue;
			}

			$p['_section']       = $section;
			$p['_section_url']   = $section_url;
			$p['_out_of_stock']  = (int)($p['stock'] ?? 0) <= 0;

			$p = apply_collection_price($p, $prices[$article] ?? 0);

			$found[$article] = $p;
		}
	}

	/* Порядок — как в админке, а не как в разделах */
	$ordered = [];
	foreach ($articles as $article) {
		if (isset($found[$article])) $ordered[] = $found[$article];
	}
	return $ordered;
}

/**
 * Ставит акционную цену так, чтобы скидка на карточке считалась
 * от первоначальной цены товара, а не от текущей каталожной.
 * База — наибольшая из old_price / price: в каталоге old_price это цена до скидки.
 */
function apply_collection_price(array $p, int $sale_price): array {
	if ($sale_price <= 0) return $p;

	$base = max((int)($p['old_price'] ?? 0), (int)($p['price'] ?? 0));
	if ($sale_price >= $base) return $p;   // «скидка» вверх — игнорируем

	$p['old_price']         = $base;
	$p['price']             = $sale_price;
	$p['_collection_price'] = true;
	return $p;
}
