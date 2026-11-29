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
	<link rel="stylesheet" type="text/css" href="/source_css/wg.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/wg.css') ?>" media="all">
	<script type="application/ld+json">
	{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[
		{"@type":"ListItem","position":1,"name":"Главная","item":"https://wergrauf.ru/"},
		{"@type":"ListItem","position":2,"name":"<?= ct_h($section_name) ?>","item":"https://wergrauf.ru<?= $section_url ?>"}
	]}
	</script>
	<style>
	/* Ширина и поля — общий .container (wg.css), отступы — переменные wg.css */
	.catalog { padding-top: var(--page-top); padding-bottom: var(--section-gap); color: #4a4f59e6; }
	.catalog a { color: inherit; text-decoration: none; }
	.catalog-title { font-size: 32px; font-weight: 600; line-height: 1.2; color: #36393e; margin: 0 0 var(--space-2); }
	.catalog-intro { font-size: 15px; line-height: 1.55; margin: 0 0 var(--space-4); }
	.catalog-header { margin-bottom: var(--title-gap); }
	.catalog-meta { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-top: var(--space-3); }
	.catalog-count { background: #f3f4f6; padding: 8px 14px; border-radius: var(--radius-sm); font-size: 14px; }
	.catalog-sort { display: flex; gap: var(--space-5); }
	.catalog-sort button { background: none; border: none; padding: 4px 0; font-size: 14px; font-family: inherit; cursor: pointer; color: #4a4f59e6; }
	.catalog-sort button:hover { text-decoration: underline; }
	.catalog-layout { display: grid; grid-template-columns: 260px 1fr; gap: var(--space-6); align-items: start; }
	.catalog-products { width: 100%; }
	.catalog-filters { background: #fff; border-radius: 16px; }
	/* Фильтры: заголовок-кнопка со стрелкой, содержимое раскрывается плавно (catalog.js → wgCollapse) */
	.filter { border-bottom: 1px solid #e6e7eb; }
	.filter:first-of-type { border-top: 1px solid #e6e7eb; }
	.filter-title { width: 100%; padding: 14px 4px; background: none; border: none; text-align: left; font-size: 15px; font-weight: 500; font-family: inherit; color: #36393e; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
	.filter-title:hover { color: #000; }
	.filter-title::after { content: ""; flex-shrink: 0; width: 7px; height: 7px; margin-right: 4px; border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; transform: translateY(-2px) rotate(45deg); transition: transform var(--dur) var(--ease); opacity: .6; }
	.filter.is-open .filter-title::after { transform: translateY(2px) rotate(-135deg); }
	.filter-content { display: none; padding: 0 4px 16px; }
	.filter.is-open .filter-content { display: block; }
	.filters-reset { margin-top: var(--space-4); padding: 8px 4px; background: none; border: none; color: #6b7280; font-size: 14px; font-family: inherit; cursor: pointer; text-decoration: underline; }
	.filters-reset:hover { color: #36393e; }
	.price-range { padding: 8px 8px 0; }
	.price-slider-wrapper { position: relative; height: 24px; }
	.price-slider { position: absolute; left: 0; top: 50%; width: 100%; transform: translateY(-50%); pointer-events: none; -webkit-appearance: none; appearance: none; height: 24px; margin: 0; background: transparent; }
	.price-slider-wrapper::before { content: ""; position: absolute; left: 0; right: 0; top: 50%; height: 2px; background: #dcdfe4; transform: translateY(-50%); border-radius: 2px; }
	.price-slider-wrapper::after { content: ""; position: absolute; top: 50%; height: 2px; background: #36393e; transform: translateY(-50%); border-radius: 2px; left: var(--left); right: calc(100% - var(--right)); }
	.price-slider::-webkit-slider-thumb { -webkit-appearance: none; pointer-events: all; width: 16px; height: 16px; background: #36393e; box-shadow: 0 1px 4px rgba(0,0,0,.25); border-radius: 50%; cursor: pointer; }
	.price-slider::-moz-range-thumb { pointer-events: all; width: 16px; height: 16px; background: #36393e; border-radius: 50%; cursor: pointer; }
	.price-values { display: flex; justify-content: space-between; margin-top: 12px; font-size: 13px; }
	.catalog-products { width: 100%; }
	@media (max-width: 768px) { .catalog-products { margin-top: 0; } }
	/* Карточки — общий компонент .pcard (wg.css) */
	.products-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: var(--space-5); }
	/* SEO-текст внизу раздела — спокойный, но читаемый (не прятать: скрытый текст Яндекс не любит) */
	.catalog-seo { margin: var(--section-gap) 0 0; padding-top: var(--title-gap); border-top: 1px solid #e6e7eb; font-size: 14px; line-height: 1.6; color: #6b7280; }
	.catalog-seo__title { font-size: 18px; font-weight: 600; color: #4a4f59; margin: 0 0 12px; }
	.catalog-seo__text p { margin: 0 0 10px; }
	.catalog-seo__text h3, .catalog-seo__faq-title { font-size: 16px; font-weight: 600; color: #4a4f59; margin: 20px 0 8px; }
	.catalog-seo__text ul { margin: 0 0 10px; padding-left: 20px; }
	.catalog-seo__text a { color: #4a4f59; text-decoration: underline; }
	.catalog-seo__faq { margin: 0; }
	.catalog-seo__faq dt { font-weight: 600; color: #4a4f59; margin-top: 12px; }
	.catalog-seo__faq dd { margin: 4px 0 0; }
	@media (max-width: 768px) { .catalog-seo { font-size: 13px; } }
	.products-empty { grid-column: 1 / -1; text-align: center; padding: 48px; color: #6b7280; font-size: 15px; }
	.filter-checkbox { cursor: pointer; display: flex; align-items: center; gap: 10px; font-size: 14px; color: #4a4f59e6; margin-bottom: 10px; user-select: none; }
	.filter-checkbox input { position: absolute; opacity: 0; pointer-events: none; }
	.checkbox-ui { width: 16px; height: 16px; border: 1.5px solid #b8bcc4; border-radius: 4px; background: #fff; display: inline-flex; align-items: center; justify-content: center; transition: all 0.15s; flex-shrink: 0; position: relative; top: -1px; }
	.checkbox-ui::after { content: ""; width: 8px; height: 4px; border-left: 2px solid #fff; border-bottom: 2px solid #fff; transform: rotate(-45deg); opacity: 0; transition: opacity 0.15s; }
	.filter-checkbox input:checked + .checkbox-ui { background: #36393e; border-color: #36393e; }
	.filter-checkbox input:checked + .checkbox-ui::after { opacity: 1; }
	.filter-checkbox:hover .checkbox-ui { border-color: #36393e; }
	.filters-toggle { display: none; }
	.filters-mobile-header { display: none; }
	@media (max-width: 1279px) { .products-grid { grid-template-columns: repeat(3, 1fr); } }
	@media (max-width: 1023px) { .products-grid { grid-template-columns: repeat(2, 1fr); gap: var(--space-4); } }
	@media (max-width: 768px) {
		.catalog-layout { grid-template-columns: 1fr; }
		.catalog-filters { display: none; }
		.products-grid { grid-template-columns: repeat(2, 1fr); gap: var(--space-3); }
		.catalog-title { font-size: 24px; }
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

	<main class="catalog container">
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
						<article class="pcard<?= $p_oos ? ' pcard--oos' : '' ?>">
							<a href="<?= $p_url ?>" class="pcard__media" tabindex="-1" aria-hidden="true">
								<img src="<?= ct_h(wg_img_variant($p['image'] ?? '', '-card')) ?>" alt="<?= ct_h($p['name'] ?? '') ?>" loading="<?= $card_i < 3 ? 'eager' : 'lazy' ?>"<?= $card_i === 0 ? ' fetchpriority="high"' : '' ?> width="600" height="800">
								<?php if ($p_oos): ?><span class="pcard__flag">Нет в наличии</span><?php endif ?>
							</a>
							<div class="pcard__body">
								<div class="pcard__price">
									<span class="pcard__price-now"><?= number_format($p_price, 0, '', "\xC2\xA0") ?>&nbsp;₽</span>
									<?php if ($has_old): ?><del class="pcard__price-old"><?= number_format($p_old, 0, '', "\xC2\xA0") ?>&nbsp;₽</del><?php endif ?>
									<?php if ($has_old): ?><span class="pcard__discount">-<?= $p_disc ?>%</span><?php endif ?>
								</div>
								<h2 class="pcard__title"><a href="<?= $p_url ?>"><?= ct_h($p['name'] ?? '') ?></a></h2>
								<div class="pcard__sku">Арт. <?= ct_h((string)($p['article'] ?? '')) ?></div>
								<div class="pcard__buy">
									<?php if ($p_oos): ?>
										<button class="pcard__btn" type="button" disabled>Нет в наличии</button>
									<?php else: ?>
										<button class="pcard__btn" type="button" onclick="catalogAddToCart(<?= $buy ?>,event)">В корзину</button>
									<?php endif ?>
								</div>
							</div>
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
	<?php /* Превью для карточек (-card) — те же, что в серверной разметке: при фильтрации
	         скрипт не качает полноразмерные фото */
	foreach ($catalog_products as &$__p) { $__p['_img_card'] = wg_img_variant($__p['image'] ?? '', '-card'); }
	unset($__p); ?>
	const PRODUCTS_DATA   = <?= json_encode($catalog_products, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
	const SECTION_URL     = '<?= $section_url ?>';
	const ACTIVE_FILTERS  = <?= json_encode($filters, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
	</script>

	<script src="/source_js/catalog.js?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_js/catalog.js') ?>" defer></script>
</div>
</body>
</html>