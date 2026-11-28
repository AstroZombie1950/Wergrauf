<?php
/* sitemap.php — генерация XML-карты сайта
   Статичные страницы — список ниже, разделы и товары — через load_products()
   (как каталог и карточки: с правками админки, без скрытых, с ручными товарами).

   lastmod — только настоящий: время изменения данных (файл раздела / правки админки,
   подборки, главная). У статичных страниц его нет: время файлов после деплоя
   всегда «сегодня», а фальшивые даты Яндекс перестаёт учитывать. */

require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/helpers.php';

$base = 'https://wergrauf.ru';

/* Время изменения самого свежего из файлов, '' если ни одного нет */
function sm_mtime(string ...$files): string {
	$t = 0;
	foreach ($files as $f) {
		if (is_file($f)) $t = max($t, filemtime($f));
	}
	return $t ? date('Y-m-d', $t) : '';
}

/* Статичные страницы (lastmod — только у тех, где есть данные) */
$static = [
	['loc' => '/',                 'priority' => '1.0', 'changefreq' => 'weekly',  'lastmod' => sm_mtime(DATA_DIR . 'home.json')],
	['loc' => '/solutions/',       'priority' => '0.8', 'changefreq' => 'weekly',  'lastmod' => sm_mtime(DATA_DIR . 'collections.json')],
	['loc' => '/sale/',            'priority' => '0.8', 'changefreq' => 'weekly',  'lastmod' => sm_mtime(DATA_DIR . 'collections.json')],
	['loc' => '/about_company/',   'priority' => '0.5', 'changefreq' => 'monthly'],
	['loc' => '/contacts/',        'priority' => '0.6', 'changefreq' => 'monthly'],
	['loc' => '/delivery/',        'priority' => '0.6', 'changefreq' => 'monthly'],
	['loc' => '/payment/',         'priority' => '0.6', 'changefreq' => 'monthly'],
	['loc' => '/pickup/',          'priority' => '0.5', 'changefreq' => 'monthly'],
	['loc' => '/warranty/',        'priority' => '0.5', 'changefreq' => 'monthly'],
	['loc' => '/return/',          'priority' => '0.5', 'changefreq' => 'monthly'],
	['loc' => '/service/',         'priority' => '0.4', 'changefreq' => 'monthly'],
	['loc' => '/partners/',        'priority' => '0.4', 'changefreq' => 'monthly'],
	['loc' => '/instructions/',    'priority' => '0.4', 'changefreq' => 'monthly'],
	['loc' => '/requisites/',      'priority' => '0.3', 'changefreq' => 'yearly'],
	['loc' => '/rules/',           'priority' => '0.3', 'changefreq' => 'yearly'],
	['loc' => '/confidentiality/', 'priority' => '0.3', 'changefreq' => 'yearly'],
	['loc' => '/privacy_policy/',  'priority' => '0.3', 'changefreq' => 'yearly'],
	['loc' => '/cookie/',          'priority' => '0.3', 'changefreq' => 'yearly'],
];

/* Одна запись <url>; $images — абсолютные адреса фото (для Google Картинок) */
function sm_url(string $loc, string $lastmod, string $changefreq, string $priority, array $images = []): string {
	$out = "\t<url>\n\t\t<loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n";
	if ($lastmod !== '') $out .= "\t\t<lastmod>{$lastmod}</lastmod>\n";
	$out .= "\t\t<changefreq>{$changefreq}</changefreq>\n\t\t<priority>{$priority}</priority>\n";
	foreach ($images as $img) {
		$out .= "\t\t<image:image><image:loc>" . htmlspecialchars($img, ENT_XML1) . "</image:loc></image:image>\n";
	}
	return $out . "\t</url>\n";
}

/* Фото товара: главное + галерея, абсолютные адреса, до 5 штук */
function sm_images(array $p, string $base): array {
	$list = array_merge([(string)($p['image'] ?? '')], (array)($p['gallery'] ?? []));
	$out  = [];
	foreach ($list as $img) {
		$img = trim((string)$img);
		if ($img === '') continue;
		$out[] = str_starts_with($img, '/') ? $base . $img : $img;
	}
	return array_slice(array_values(array_unique($out)), 0, 5);
}

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

/* Подборки без товаров — не в sitemap (на странице «Товары не найдены», она закрыта noindex) */
require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/collections.php';
$empty_collections = [];
foreach (load_collections() as $c) {
	if (!collection_products($c['articles'], $c['prices'])) $empty_collections[] = $c['url'];
}

foreach ($static as $p) {
	if (in_array($p['loc'], $empty_collections, true)) continue;
	echo sm_url($base . $p['loc'], $p['lastmod'] ?? '', $p['changefreq'], $p['priority']);
}

/* Разделы и товары */
foreach (SECTION_URLS as $section => $section_url) {
	$products = array_filter(load_products($section), fn($p) => empty($p['hidden']) && !empty($p['slug']));
	if (!$products) continue;

	// Данные раздела меняются синхронизацией с таблицей и правками в админке
	$lastmod = sm_mtime(DATA_DIR . $section . '.json', OVERRIDE_DIR . $section . '.json');

	echo sm_url($base . $section_url, $lastmod, 'weekly', '0.8');

	foreach ($products as $p) {
		echo sm_url($base . $section_url . $p['slug'] . '/', $lastmod, 'weekly', '0.7', sm_images($p, $base));
	}
}

echo '</urlset>';
