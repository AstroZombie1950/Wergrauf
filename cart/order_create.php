<?php
/* cart/order_create.php — создание заказа
   Принимает JSON POST, возвращает JSON */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../source_include/telegram.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
	exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
	echo json_encode(['ok' => false, 'error' => 'Неверный формат данных']);
	exit;
}

// --- Валидация ---
$name   = trim($data['name']  ?? '');
$phone  = trim($data['phone'] ?? '');
$email  = trim($data['email'] ?? '');
$items  = $data['items']  ?? [];
$source = $data['source'] ?? 'cart'; // cart | one_click

// Способ получения. Заказ в один клик оформляется без этого шага — метод 'unset',
// адрес уточняет менеджер.
$d_in     = is_array($data['delivery'] ?? null) ? $data['delivery'] : [];
$d_method = in_array($d_in['method'] ?? '', ['delivery', 'pickup'], true) ? $d_in['method'] : 'unset';
$d_zone   = in_array($d_in['zone']   ?? '', ['mkad', 'outside'], true)   ? $d_in['zone']   : '';
$d_addr   = trim((string)($d_in['address'] ?? ''));

$errors = [];

if (!preg_match('/^[а-яёА-ЯЁa-zA-Z ]{2,}$/u', $name)) {
	$errors[] = 'Некорректное имя';
}

$phone_digits = preg_replace('/\D/', '', $phone);
if (strlen($phone_digits) !== 11 || !str_starts_with($phone_digits, '7')) {
	$errors[] = 'Некорректный номер телефона';
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
	$errors[] = 'Некорректный email';
}

if (empty($items)) {
	$errors[] = 'Корзина пуста';
}

if ($d_method === 'delivery') {
	if (mb_strlen($d_addr) < 5) {
		$errors[] = 'Укажите адрес доставки';
	}
	if ($d_zone === '') {
		$errors[] = 'Укажите, доставка внутри МКАД или за МКАД';
	}
}

if (!empty($errors)) {
	echo json_encode(['ok' => false, 'error' => implode('. ', $errors)]);
	exit;
}

// --- Формируем заказ ---
$order_id  = 'ORD-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
$timestamp = time();

// Считаем суммы
$subtotal = 0;
$order_items = [];
foreach ($items as $item) {
	$price = (int)($item['price'] ?? 0);
	$qty   = max(1, (int)($item['qty'] ?? 1));

	// Применяем промокод если был применён
	$effective_price = $price;
	$promo_applied   = !empty($item['promo_applied']);
	if ($promo_applied && !empty($item['discount_percent'])) {
		$pct = (float)$item['discount_percent'];
		$effective_price = (int)round($price * (1 - $pct / 100));
	}

	$line_total = $effective_price * $qty;
	$subtotal  += $line_total;

	$order_items[] = [
		'article'         => $item['article'] ?? '',
		'name'            => $item['name']    ?? '',
		'image'           => $item['image']   ?? '',
		'slug'            => $item['slug']    ?? '',
		'section_url'     => $item['section_url'] ?? '',
		'price'           => $price,
		'effective_price' => $effective_price,
		'qty'             => $qty,
		'line_total'      => $line_total,
		'promo_applied'   => $promo_applied,
		'discount_percent'=> $item['discount_percent'] ?? '',
	];
}

// Стоимость доставки считаем на сервере — из тарифов в config.php
$delivery = calc_delivery($d_method, $d_zone, $d_addr, $subtotal);

$order = [
	'id'         => $order_id,
	'created_at' => $timestamp,
	'date'       => date('d.m.Y H:i'),
	'status'     => 'new',           // new | paid | cancelled
	'source'     => $source,
	'customer'   => [
		'name'  => $name,
		'phone' => $phone,
		'email' => $email,
	],
	'items'      => $order_items,
	'delivery'   => $delivery,
	'subtotal'   => $subtotal,
	// Для доставки за МКАД километраж заранее неизвестен: в total входит только
	// базовая часть, остаток менеджер добавляет вручную (delivery.pending).
	'total'      => $subtotal + $delivery['cost'],
];

// --- Сохраняем заказ ---
if (!is_dir(ORDERS_DIR)) mkdir(ORDERS_DIR, 0755, true);

$order_file = ORDERS_DIR . $order_id . '.json';
if (!file_put_contents($order_file, json_encode($order, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))) {
	echo json_encode(['ok' => false, 'error' => 'Не удалось сохранить заказ']);
	exit;
}

// --- Telegram ---
// Писем нет (решение 28.11): на VPS почтового сервера нет, заказчик почту не читает.
// Email покупателя (если указан) сохраняется в заказе и уходит в Telegram как контакт.
tg_notify($order);

echo json_encode(['ok' => true, 'order_id' => $order_id]);
exit;

/* ===== УВЕДОМЛЕНИЯ ===== */

function fmt_price(int $p): string {
	return number_format($p, 0, '.', ' ') . ' ₽';
}

/* ===== ДОСТАВКА ===== */

/**
 * Считает доставку по тарифам из config.php.
 * pending = в total вошла только базовая часть, точную сумму назовёт менеджер.
 */
function calc_delivery(string $method, string $zone, string $address, int $subtotal): array {
	if ($method === 'pickup') {
		return [
			'method'  => 'pickup',
			'zone'    => '',
			'address' => PICKUP_ADDRESS,
			'cost'    => 0,
			'pending' => false,
			'label'   => 'Самовывоз, ' . PICKUP_ADDRESS . ' (' . PICKUP_HOURS . ')',
		];
	}

	if ($method !== 'delivery') {
		return [
			'method'  => 'unset',
			'zone'    => '',
			'address' => '',
			'cost'    => 0,
			'pending' => true,
			'label'   => 'Способ получения не выбран — уточнит менеджер',
		];
	}

	if ($zone === 'outside') {
		return [
			'method'  => 'delivery',
			'zone'    => 'outside',
			'address' => $address,
			'cost'    => DELIVERY_OUTSIDE_BASE,
			'pending' => true,
			'label'   => 'Курьером за МКАД — от ' . fmt_price(DELIVERY_OUTSIDE_BASE)
			           . ' (+' . DELIVERY_PER_KM . ' ₽ за км от МКАД, считает менеджер)',
		];
	}

	$free = $subtotal >= DELIVERY_FREE_FROM;

	return [
		'method'  => 'delivery',
		'zone'    => 'mkad',
		'address' => $address,
		'cost'    => $free ? 0 : DELIVERY_MKAD_COST,
		'pending' => false,
		'label'   => $free
			? 'Курьером внутри МКАД — бесплатно (заказ от ' . fmt_price(DELIVERY_FREE_FROM) . ')'
			: 'Курьером внутри МКАД — ' . fmt_price(DELIVERY_MKAD_COST),
	];
}

function tg_notify(array $order): void {
	$c     = $order['customer'];
	$src   = $order['source'] === 'one_click' ? '⚡ Один клик' : '🛒 Корзина';
	$lines = '';
	foreach ($order['items'] as $item) {
		$disc   = $item['promo_applied'] ? " (-{$item['discount_percent']}%)" : '';
		$lines .= '• ' . tg_esc($item['name']) . " × {$item['qty']}{$disc} = " . fmt_price($item['line_total']) . "\n";
	}

	$d      = $order['delivery'];
	$d_icon = $d['method'] === 'pickup' ? '🏪' : '🚚';
	$d_text = "\n{$d_icon} <b>Получение:</b> " . tg_esc($d['label']) . "\n";
	if ($d['method'] === 'delivery' && $d['address'] !== '') {
		$d_text .= "📍 <b>Адрес:</b> " . tg_esc($d['address']) . "\n";
	}

	$text = "🆕 <b>Новый заказ {$order['id']}</b> [{$src}]\n\n"
		. "👤 <b>Покупатель:</b> " . tg_esc($c['name']) . "\n"
		. "📞 <b>Телефон:</b> " . tg_esc($c['phone']) . "\n"
		. ($c['email'] ? "✉️ <b>Email:</b> " . tg_esc($c['email']) . "\n" : '')
		. $d_text
		. "\n<b>Состав:</b>\n{$lines}"
		. "\n💰 <b>Итого:</b> " . ($d['pending'] ? 'от ' : '') . fmt_price($order['total'])
		. ($d['pending'] ? "\n⚠️ Стоимость доставки нужно уточнить и добавить вручную" : '')
		. "\n\n🔗 " . SITE_URL . "/order/?id={$order['id']}";

	tg_send($text);
}
