<?php
/* source_include/order_items.php — позиции заказа по данным каталога (cart/order_create.php).

   Корзина живёт в браузере (localStorage), поэтому всё, что она присылает, можно подделать.
   Из присланного берём только артикул, раздел, количество и признак «промокод применён».
   Название, фото, ссылку, цену и скидку — из каталога (аудит безопасности 29.11, п. 1).

   Цена: каталожная или цена подборки («Готовые решения», «Распродажа») — если браузер прислал
   одну из них, берём её (товар клали в корзину со страницы подборки); иначе — каталожную
   (например, корзина пролежала, а цена с тех пор поменялась).
   Скидка по промокоду — только если у товара в каталоге есть промокод и процент. Сам код
   открыт на карточке товара, поэтому его ввод проверяет корзина в браузере, как и раньше.
   Скрытых и удалённых товаров в заказе не будет. */

require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/helpers.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/collections.php';

const ORDER_MAX_ITEMS = 50;  // позиций в заказе
const ORDER_MAX_QTY   = 99;  // штук одной позиции

// Все видимые товары: артикул => [раздел => товар]. Один раз за запрос.
function order_catalog(): array {
	static $index = null;
	if ($index !== null) return $index;
	$index = [];
	foreach (array_keys(SECTION_URLS) as $section) {
		foreach (load_products($section) as $p) {
			$article = (string)($p['article'] ?? '');
			if ($article === '' || !empty($p['hidden'])) continue;
			$index[$article][$section] = $p;
		}
	}
	return $index;
}

// Цены подборок: артикул => [цены]
function order_collection_prices(): array {
	static $prices = null;
	if ($prices !== null) return $prices;
	$prices = [];
	foreach (load_collections() as $c) {
		foreach ($c['prices'] as $article => $price) {
			$prices[(string)$article][] = (int)$price;
		}
	}
	return $prices;
}

/**
 * Собирает позиции заказа из присланной корзины.
 * Возвращает список позиций в прежнем формате заказа (поля как в data/orders/*.json).
 * Пустой список — ни одного товара из корзины в продаже нет.
 */
function order_build_items(array $client_items): array {
	$catalog   = order_catalog();
	$coll      = order_collection_prices();
	$by_url    = array_flip(SECTION_URLS); // '/shower_system/' => 'shower_system'
	$items     = [];

	foreach (array_slice(array_values($client_items), 0, ORDER_MAX_ITEMS) as $ci) {
		if (!is_array($ci)) continue;
		$article = trim((string)($ci['article'] ?? ''));
		if ($article === '' || empty($catalog[$article])) continue;

		// Раздел — присланный, если товар там есть; иначе первый, где он лежит
		$section = $by_url[(string)($ci['section_url'] ?? '')] ?? '';
		if (!isset($catalog[$article][$section])) $section = array_key_first($catalog[$article]);
		$p = $catalog[$article][$section];

		// Допустимые цены: каталожная и цены подборок (как их считает apply_collection_price)
		$catalog_price = (int)($p['price'] ?? 0);
		if ($catalog_price <= 0) continue; // цена не задана — продавать нечего
		$allowed = [$catalog_price];
		foreach ($coll[$article] ?? [] as $sale) {
			$allowed[] = (int)apply_collection_price($p, $sale)['price'];
		}
		$client_price = (int)($ci['price'] ?? 0);
		$price = in_array($client_price, $allowed, true) ? $client_price : $catalog_price;

		// Промокод — только тот, что задан у товара в каталоге
		$pct = (float)str_replace(',', '.', (string)($p['discount_percent'] ?? ''));
		$promo_applied = !empty($ci['promo_applied']) && trim((string)($p['promo_code'] ?? '')) !== ''
			&& $pct > 0 && $pct < 100;
		$effective_price = $promo_applied ? (int)round($price * (1 - $pct / 100)) : $price;

		$qty = min(ORDER_MAX_QTY, max(1, (int)($ci['qty'] ?? 1)));

		$items[] = [
			'article'          => $article,
			'name'             => (string)($p['name'] ?? ''),
			'image'            => (string)($p['image'] ?? ''),
			'slug'             => (string)($p['slug'] ?? ''),
			'section_url'      => SECTION_URLS[$section],
			'price'            => $price,
			'effective_price'  => $effective_price,
			'qty'              => $qty,
			'line_total'       => $effective_price * $qty,
			'promo_applied'    => $promo_applied,
			'discount_percent' => $promo_applied ? (string)($p['discount_percent'] ?? '') : '',
		];
	}

	return $items;
}
