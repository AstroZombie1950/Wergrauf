<?php
/* catalog_template.php — общий шаблон каталога
   Ожидает: $section, $section_name, $section_url, $filters

   Подборки («Готовые решения», «Распродажа») собирают товары из разных
   разделов и передают готовый $catalog_products сами; у каждого товара там
   есть свой _section_url, потому что ссылка на карточку у них разная.
   Необязательные переменные: $page_description, $page_intro, $hide_filters */

require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/helpers.php';

if (!isset($catalog_products)) {
	$products = load_products($section);
	/* Скрытые не показываем. Товары не в наличии (2026-11-28, SEO) — показываем в конце
	   с плашкой «Нет в наличии» и без кнопки покупки, как в подборках: на их карточки
	   должны вести ссылки, иначе страницы «сироты» для поисковиков. */
	$catalog_products = array_values(array_filter($products, fn($p) => empty($p['hidden'])));
	foreach ($catalog_products as &$p) {
		$p['_out_of_stock'] = (int)($p['stock'] ?? 0) <= 0;
	}
	unset($p);
	/* В наличии — первыми; внутри групп порядок из админки (usort в PHP 8 стабильный) */
	usort($catalog_products, fn($a, $b) => $a['_out_of_stock'] <=> $b['_out_of_stock']);
}
/* «Доступно товаров» — только то, что можно купить */
$count = count(array_filter($catalog_products, fn($p) => empty($p['_out_of_stock'])));

/* SEO раздела: title / description / H1 — из section_texts.php (под семантическое ядро),
   если там нет — значения по умолчанию. Название раздела ($section_name) остается
   в хлебных крошках и разметке; H1 может быть длиннее («Душевые системы с тропическим душем»). */
require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/section_texts.php';
$page_title       = section_meta($section, 'title') ?: ($section_name . ' — купить в официальном магазине WERGRAUF, цены');
$page_description = section_meta($section, 'description') ?: ($page_description ?? ($section_name . ' WERGRAUF — каталог моделей с ценами. Современный дизайн, быстрая доставка.'));
$page_h1          = section_meta($section, 'h1') ?: $section_name;
$page_intro       = $page_intro ?? '';
$hide_filters     = $hide_filters ?? false;

function ct_h(string $s): string {
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* Превью для соцсетей — фото первого товара с картинкой, иначе логотип */
$og_image = '/images/logo_img.png';
foreach ($catalog_products as $p) {
	if (!empty($p['image'])) { $og_image = $p['image']; break; }
}
if (str_starts_with($og_image, '/')) $og_image = 'https://wergrauf.ru' . $og_image;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?= ct_h($page_title) ?></title>
	<meta name="description" content="<?= ct_h($page_description) ?>">
	<?php /* Пустой раздел/подборка («Товары не найдены») — не индексируем, пока не наполнят */ ?>
	<meta name="robots" content="<?= $catalog_products ? 'index, follow' : 'noindex, follow' ?>">
	<meta property="og:type" content="website">
	<meta property="og:title" content="<?= ct_h($page_title) ?>">
	<meta property="og:description" content="<?= ct_h($page_description) ?>">
	<meta property="og:url" content="https://wergrauf.ru<?= $section_url ?>">
	<meta property="og:image" content="<?= ct_h($og_image) ?>">
	<?php include $_SERVER['DOCUMENT_ROOT'] . '/source_include/head_meta.php'; ?>
	<link rel="canonical" href="https://wergrauf.ru<?= $section_url ?>">
	<link rel="preconnect" href="https://mc.yandex.ru" crossorigin>
	<link rel="stylesheet" type="text/css" href="/source_css/wg.css" media="all">
	<script type="application/ld+json">
	{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[
		{"@type":"ListItem","position":1,"name":"Главная","item":"https://wergrauf.ru/"},
		{"@type":"ListItem","position":2,"name":"<?= ct_h($section_name) ?>","item":"https://wergrauf.ru<?= $section_url ?>"}
	]}
	</script>
	<style>
	.catalog { max-width: 1280px; margin: 0 auto; padding: 10px 24px 30px; color: #4a4f59e6; }
	.catalog a { color: inherit; text-decoration: none; }
	.catalog-title { font-size: 32px; font-weight: 600; color: #36393e; margin: 5px 0 8px; }
	.catalog-intro { font-size: 15px; line-height: 1.55; max-width: 720px; margin: 0 0 14px; }
	.breadcrumbs { font-size: 14px; }
	.breadcrumbs span { margin: 0 6px; }
	.catalog-meta { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
	.catalog-count { background: #f3f4f6; padding: 8px 14px; border-radius: 8px; font-size: 14px; }
	.catalog-sort { display: flex; gap: 8px; }
	.catalog-sort button { background: none; border: none; font-size: 14px; cursor: pointer; margin-left: 16px; color: #4a4f59e6; }
	.catalog-sort button:hover { text-decoration: underline; }
	.catalog-layout { display: grid; grid-template-columns: 280px 1fr; gap: 32px; align-items: start; }
	.catalog-products { width: 100%; }
	.catalog-filters { background: #fff; border-radius: 16px; }
	.filter { border-bottom: 1px solid #e6e7eb; padding: 16px 0; }
	.filter-title { width: 100%; background: none; border: none; text-align: left; font-size: 16px; font-weight: 500; color: #36393e; cursor: pointer; display: flex; justify-content: space-between; align-items: center; }
	.filter-title::after { content: "▾"; font-size: 12px; transition: transform 0.2s; }
	.filter.is-open .filter-title::after { transform: rotate(180deg); }
	.filter-content { display: none; margin-top: 12px; padding-left: 10px; }
	.filter.is-open .filter-content { display: block; }
	.filters-reset { margin-top: 24px; background: none; border: none; color: #36393e; font-size: 14px; cursor: pointer; }
	.price-range { padding-top: 8px; }
	.price-slider-wrapper { position: relative; height: 16px; }
	.price-slider { position: absolute; left: 0; top: 50%; width: 100%; transform: translateY(-50%); pointer-events: none; -webkit-appearance: none; appearance: none; height: 2px; background: transparent; }
	.price-slider-wrapper::before { content: ""; position: absolute; left: 0; right: 0; top: 50%; height: 2px; background: #dcdfe4; transform: translateY(-50%); border-radius: 2px; }
	.price-slider-wrapper::after { content: ""; position: absolute; top: 50%; height: 2px; background: #36393e; transform: translateY(-50%); border-radius: 2px; left: var(--left); right: calc(100% - var(--right)); }
	.price-slider::-webkit-slider-thumb { -webkit-appearance: none; pointer-events: all; width: 16px; height: 16px; background: #36393e; box-shadow: 0 1px 4px rgba(0,0,0,.25); border-radius: 50%; cursor: pointer; }
	.price-slider::-moz-range-thumb { pointer-events: all; width: 16px; height: 16px; background: #36393e; border-radius: 50%; cursor: pointer; }
	.price-values { display: flex; justify-content: space-between; margin-top: 12px; font-size: 13px; }
	.catalog-products { width: 100%; }
	@media (max-width: 768px) { .catalog-products { margin-top: 0; } }
	.products-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
	.product-card { background: #fff; border-radius: 20px; padding: 20px; display: flex; flex-direction: column; height: 100%; position: relative; transition: box-shadow 0.2s; }
	.product-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.1); }
	.product-link { position: absolute; inset: 0; border-radius: 20px; z-index: 1; }
	.product-image { display: flex; justify-content: center; align-items: center; margin-bottom: 16px; aspect-ratio: 3 / 4; overflow: hidden; }
	.product-image img { max-width: 100%; max-height: 100%; object-fit: contain; width: 100%; height: 100%; }
	.product-badge-discount { position: absolute; top: 12px; right: 12px; background: #ff9800; color: #000; font-weight: 700; font-size: 12px; padding: 4px 8px; border-radius: 6px; z-index: 2; }
	/* Товар не в наличии — в подборках такие показываем, но не продаём */
	.product-badge-oos { position: absolute; top: 12px; left: 12px; background: #eceef1; color: #6b7280; font-weight: 600; font-size: 12px; padding: 4px 8px; border-radius: 6px; z-index: 2; }
	.product-card--oos .product-image { opacity: .55; }
	.product-buy.product-buy--disabled { background: #eceef1; color: #8a8f9a; cursor: not-allowed; }
	.product-buy.product-buy--disabled:hover { opacity: 1; }
	.product-title { font-size: 15px; font-weight: 500; color: #36393e; margin-bottom: 3px; line-height: 1.3; }
	.product-article { font-size: 13px; margin-bottom: 5px; color: #8a8f9a; }
	.product-price-wrap { display: flex; align-items: baseline; gap: 8px; margin-bottom: 5px; }
	.product-price { font-size: 18px; font-weight: 600; color: #36393e; }
	.product-price-old { font-size: 13px; color: #9e9e9e; text-decoration: line-through; }
	.product-buy { margin-top: auto; background: #36393e; color: #fff; border: none; border-radius: 999px; padding: 12px; font-size: 14px; cursor: pointer; position: relative; z-index: 2; transition: opacity 0.2s; font-family: inherit; }
	.product-buy:hover { opacity: .85; }
	/* SEO-текст внизу раздела — спокойный, но читаемый (не прятать: скрытый текст Яндекс не любит) */
	.catalog-seo { max-width: 900px; margin: 48px 0 0; padding-top: 32px; border-top: 1px solid #e6e7eb; font-size: 14px; line-height: 1.6; color: #6b7280; }
	.catalog-seo__title { font-size: 18px; font-weight: 600; color: #4a4f59; margin: 0 0 12px; }
	.catalog-seo__text p { margin: 0 0 10px; }
	.catalog-seo__text h3, .catalog-seo__faq-title { font-size: 16px; font-weight: 600; color: #4a4f59; margin: 20px 0 8px; }
	.catalog-seo__text ul { margin: 0 0 10px; padding-left: 20px; }
	.catalog-seo__text a { color: #4a4f59; text-decoration: underline; }
	.catalog-seo__faq { margin: 0; }
	.catalog-seo__faq dt { font-weight: 600; color: #4a4f59; margin-top: 12px; }
	.catalog-seo__faq dd { margin: 4px 0 0; }
	@media (max-width: 768px) { .catalog-seo { margin-top: 32px; padding-top: 24px; font-size: 13px; } }
	.products-empty { grid-column: 1 / -1; text-align: center; padding: 48px; color: #8a8f9a; font-size: 15px; }
	.filter-checkbox { cursor: pointer; display: flex; align-items: center; gap: 10px; font-size: 14px; color: #4a4f59e6; margin-bottom: 10px; user-select: none; }
	.filter-checkbox input { position: absolute; opacity: 0; pointer-events: none; }
	.checkbox-ui { width: 16px; height: 16px; border: 1.5px solid #b8bcc4; border-radius: 4px; background: #fff; display: inline-flex; align-items: center; justify-content: center; transition: all 0.15s; flex-shrink: 0; position: relative; top: -1px; }
	.checkbox-ui::after { content: ""; width: 8px; height: 4px; border-left: 2px solid #fff; border-bottom: 2px solid #fff; transform: rotate(-45deg); opacity: 0; transition: opacity 0.15s; }
	.filter-checkbox input:checked + .checkbox-ui { background: #36393e; border-color: #36393e; }
	.filter-checkbox input:checked + .checkbox-ui::after { opacity: 1; }
	.filter-checkbox:hover .checkbox-ui { border-color: #36393e; }
	.filters-toggle { display: none; }
	.filters-mobile-header { display: none; }
	@media (max-width: 1200px) { .products-grid { grid-template-columns: repeat(2, 1fr); } }
	@media (max-width: 768px) {
		.catalog { padding: 0 16px 30px; margin-top: 0; }
		.catalog-layout { grid-template-columns: 1fr; }
		.catalog-filters { display: none; }
		.products-grid { grid-template-columns: 1fr; }
		.catalog-meta { flex-direction: column; align-items: flex-start; }
		.filters-toggle { display: flex; position: sticky; top: 12px; z-index: 900; margin-left: auto; width: 44px; height: 44px; border-radius: 50%; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,.12); align-items: center; justify-content: center; border: none; cursor: pointer; }
		.catalog-filters.is-mobile-open { display: block; position: fixed; inset: 0; z-index: 1000; background: #fff; padding: 16px; overflow-y: auto; }
		.filters-mobile-header { display: flex; justify-content: space-between; align-items: center; font-size: 18px; font-weight: 500; margin-bottom: 16px; position: sticky; top: 0; background: #fff; padding-bottom: 12px; }
		.filters-close { background: none; border: none; font-size: 20px; cursor: pointer; }
	}
	</style>
</head>
<body class="cms-index-index cms-home chrome undefined header-fixed">
<div class="page-wrapper">
	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/head.html'); ?>

	<main class="catalog">
		<nav class="breadcrumbs">
			<a href="/">Главная</a>
			<span>—</span>
			<span><?= ct_h($section_name) ?></span>
		</nav>
		<header class="catalog-header">
			<h1 class="catalog-title"><?= ct_h($page_h1) ?></h1>
			<?php if ($page_intro): ?>
			<p class="catalog-intro"><?= ct_h($page_intro) ?></p>
			<?php endif ?>
			<div class="catalog-meta">
				<span class="catalog-count">Доступно товаров <strong id="product-count"><?= $count ?></strong></span>
				<div class="catalog-sort">
					<button type="button" data-sort="asc">Сначала дешевые</button>
					<button type="button" data-sort="desc">Сначала дорогие</button>
				</div>
			</div>
		</header>

		<div class="catalog-layout">
			<aside class="catalog-filters">
				<div class="filters-mobile-header">
					<span>Фильтры</span>
					<button class="filters-close" type="button">✕</button>
				</div>

				<!-- Цена -->
				<section class="filter is-open">
					<button class="filter-title" type="button">Цена</button>
					<div class="filter-content">
						<div class="price-range">
							<div class="price-slider-wrapper">
								<input type="range" class="price-slider price-min" min="0" max="100000" step="500" value="0" aria-label="Минимальная цена">
								<input type="range" class="price-slider price-max" min="0" max="100000" step="500" value="100000" aria-label="Максимальная цена">
							</div>
							<div class="price-values">
								<span class="price-value-min">0 ₽</span>
								<span class="price-value-max">100 000 ₽</span>
							</div>
						</div>
					</div>
				</section>

				<!-- Модель -->
				<?php if (in_array('model', $filters)): ?>
				<section class="filter" id="filter-model">
					<button class="filter-title" type="button">Модель</button>
					<div class="filter-content" id="filter-model-list"></div>
				</section>
				<?php endif ?>

				<!-- Цвет -->
				<?php if (in_array('color', $filters)): ?>
				<section class="filter" id="filter-color">
					<button class="filter-title" type="button">Цвет</button>
					<div class="filter-content" id="filter-color-list"></div>
				</section>
				<?php endif ?>

				<!-- Коллекция -->
				<?php if (in_array('collection', $filters)): ?>
				<section class="filter" id="filter-collection">
					<button class="filter-title" type="button">Коллекция</button>
					<div class="filter-content" id="filter-collection-list"></div>
				</section>
				<?php endif ?>

				<!-- Режимы (душевые системы) -->
				<?php if (in_array('modes', $filters)): ?>
				<section class="filter" id="filter-modes">
					<button class="filter-title" type="button">Режимы</button>
					<div class="filter-content" id="filter-modes-list"></div>
				</section>
				<?php endif ?>

				<!-- Дизайн (душевые системы) -->
				<?php if (in_array('design', $filters)): ?>
				<section class="filter" id="filter-design">
					<button class="filter-title" type="button">Дизайн</button>
					<div class="filter-content" id="filter-design-list"></div>
				</section>
				<?php endif ?>

				<!-- Тип (полотенцесушители) -->
				<?php if (in_array('heater_type', $filters)): ?>
				<section class="filter" id="filter-heater-type">
					<button class="filter-title" type="button">Тип</button>
					<div class="filter-content" id="filter-heater-type-list"></div>
				</section>
				<?php endif ?>

				<!-- Форма (полотенцесушители) -->
				<?php if (in_array('heater_shape', $filters)): ?>
				<section class="filter" id="filter-heater-shape">
					<button class="filter-title" type="button">Форма</button>
					<div class="filter-content" id="filter-heater-shape-list"></div>
				</section>
				<?php endif ?>

				<!-- Встраиваемый -->
				<?php if (in_array('built_in', $filters)): ?>
				<section class="filter" id="filter-built-in">
					<button class="filter-title" type="button">Тип установки</button>
					<div class="filter-content">
						<label class="filter-checkbox">
							<input type="checkbox" value="built_in">
							<span class="checkbox-ui"></span>
							<span class="checkbox-label">Встраиваемый</span>
						</label>
					</div>
				</section>
				<?php endif ?>

				<!-- Встраиваемая / Термостат (душевые) -->
				<?php if (in_array('extra', $filters)): ?>
				<section class="filter" id="filter-extra">
					<button class="filter-title" type="button">Дополнительно</button>
					<div class="filter-content">
						<label class="filter-checkbox">
							<input type="checkbox" value="embedded">
							<span class="checkbox-ui"></span>
							<span class="checkbox-label">Встраиваемая</span>
						</label>
						<label class="filter-checkbox">
							<input type="checkbox" value="thermostat">
							<span class="checkbox-ui"></span>
							<span class="checkbox-label">С термостатом</span>
						</label>
					</div>
				</section>
				<?php endif ?>

				<button class="filters-reset" type="button">Очистить фильтры</button>
			</aside>

			<section class="catalog-products">
				<button class="filters-toggle" type="button" aria-label="Фильтры">
					<svg width="20" height="20" viewBox="0 0 20 20" fill="none">
						<path d="M2 5h16M5 10h10M8 15h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
					</svg>
				</button>
				<div class="products-grid" id="products-grid">
					<?php if (!$catalog_products): ?>
						<div class="products-empty">Товары не найдены</div>
					<?php else: $card_i = 0; foreach ($catalog_products as $p):
						/* У подборок товар живёт в своём разделе — ссылка оттуда */
						$p_section_url = $p['_section_url'] ?? $section_url;
						$p_url   = $p_section_url . ct_h($p['slug'] ?? '') . '/';
						$p_price = (int)($p['price'] ?? 0);
						$p_old   = (int)($p['old_price'] ?? 0);
						$has_old = $p_old > $p_price;
						$p_disc  = $has_old ? round((1 - $p_price / $p_old) * 100) : 0;
						/* В подборках товар может быть не в наличии — показываем, но не продаём */
						$p_oos   = !empty($p['_out_of_stock']);
						// Тот же payload, что catalogAddToCart ждёт в JS
						$buy = str_replace('"', '&quot;', json_encode([
							'article'          => (string)($p['article'] ?? ''),
							'name'             => $p['name'] ?? '',
							'price'            => $p_price,
							'old_price'        => $p_old,
							'image'            => $p['image'] ?? '',
							'slug'             => $p['slug'] ?? '',
							'section_url'      => $p_section_url,
							'promo_code'       => $p['promo_code'] ?? '',
							'discount_percent' => $p['discount_percent'] ?? '',
						], JSON_UNESCAPED_UNICODE));
					?>
						<article class="product-card<?= $p_oos ? ' product-card--oos' : '' ?>">
							<a href="<?= $p_url ?>" class="product-link" aria-label="<?= ct_h($p['name'] ?? '') ?>"></a>
							<?php if ($p_oos): ?><span class="product-badge-oos">Нет в наличии</span><?php endif ?>
							<?php if ($has_old): ?><span class="product-badge-discount"><?= $p_disc ?>%</span><?php endif ?>
							<div class="product-image">
								<img src="<?= ct_h(wg_img_variant($p['image'] ?? '', '-card')) ?>" alt="<?= ct_h($p['name'] ?? '') ?>" loading="<?= $card_i < 3 ? 'eager' : 'lazy' ?>"<?= $card_i === 0 ? ' fetchpriority="high"' : '' ?> width="600" height="800">
							</div>
							<h3 class="product-title"><?= ct_h($p['name'] ?? '') ?></h3>
							<div class="product-article">арт. <?= ct_h((string)($p['article'] ?? '')) ?></div>
							<div class="product-price-wrap">
								<span class="product-price"><?= number_format($p_price, 0, '', "\xC2\xA0") ?>&nbsp;₽</span>
								<?php if ($has_old): ?><span class="product-price-old"><?= number_format($p_old, 0, '', "\xC2\xA0") ?>&nbsp;₽</span><?php endif ?>
							</div>
							<?php if ($p_oos): ?>
								<button class="product-buy product-buy--disabled" type="button" disabled>Нет в наличии</button>
							<?php else: ?>
								<button class="product-buy" type="button" onclick="catalogAddToCart(<?= $buy ?>,event)">Купить</button>
							<?php endif ?>
						</article>
					<?php $card_i++; endforeach; endif ?>
				</div>
			</section>
		</div>

		<?php /* SEO-текст раздела внизу, под товарами (source_include/section_texts.php) */
		if ($seo_text = section_text($section)): ?>
		<section class="catalog-seo">
			<?php if (!empty($seo_text['title'])): ?><h2 class="catalog-seo__title"><?= ct_h($seo_text['title']) ?></h2><?php endif ?>
			<div class="catalog-seo__text"><?= $seo_text['html'] ?></div>
			<?php if (!empty($seo_text['faq'])): ?>
			<h3 class="catalog-seo__faq-title">Частые вопросы</h3>
			<dl class="catalog-seo__faq">
				<?php foreach ($seo_text['faq'] as $qa): ?>
				<dt><?= ct_h($qa['q']) ?></dt>
				<dd><?= ct_h($qa['a']) ?></dd>
				<?php endforeach ?>
			</dl>
			<?php endif ?>
		</section>
		<?php endif ?>
	</main>

	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/foot.html'); ?>

	<script>
	const PRODUCTS_DATA   = <?= json_encode($catalog_products, JSON_UNESCAPED_UNICODE) ?>;
	const SECTION_URL     = '<?= $section_url ?>';
	const ACTIVE_FILTERS  = <?= json_encode($filters) ?>;
	</script>

	<script src="/source_js/catalog.js" defer></script>
</div>
</body>
</html>