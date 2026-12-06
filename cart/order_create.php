<?php
/* cart/order_create.php — создание заказа
   Принимает JSON POST, возвращает JSON */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../source_include/telegram.php';
require_once __DIR__ . '/../source_include/order_items.php';
require_once __DIR__ . '/../source_include/rate_limit.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
	exit;
}

// Защита от заваливания заказами (аудит 29.11, п. 7): не больше ORDER_IP_LIMIT заказов
// с одного IP за час, тело запроса — не больше 100 КБ (корзина на 50 позиций — около 20 КБ)
const ORDER_IP_LIMIT  = 10;
const ORDER_IP_WINDOW = 3600;

if (rl_blocked('order_attempts', rl_ip(), ORDER_IP_LIMIT)) {
	echo json_encode(['ok' => false, 'error' => 'Слишком много заказов подряд. Позвоните нам или попробуйте через час.']);
	exit;
}

$raw  = (string)file_get_contents('php://input', false, null, 0, 100001);
if (strlen($raw) > 100000) {
	echo json_encode(['ok' => false, 'error' => 'Слишком большой заказ. Позвоните нам — оформим по телефону.']);
	exit;
}
$data = json_decode($raw, true);

if (!$data) {
	echo json_encode(['ok' => false, 'error' => 'Неверный формат данных']);
	exit;
}

// --- Валидация ---
$name   = trim($data['name']  ?? '');
$phone  = trim($data['phone'] ?? '');
$email  = trim($data['email'] ?? '');
$items  = is_array($data['items'] ?? null) ? $data['items'] : [];
$source = ($data['source'] ?? '') === 'one_click' ? 'one_click' : 'cart';

// Способ получения. Заказ в один клик оформляется без этого шага — метод 'unset',
// адрес уточняет менеджер.
$d_in     = is_array($data['delivery'] ?? null) ? $data['delivery'] : [];
$d_method = in_array($d_in['method'] ?? '', ['delivery', 'pickup'], true) ? $d_in['method'] : 'unset';
$d_zone   = in_array($d_in['zone']   ?? '', ['mkad', 'outside'], true)   ? $d_in['zone']   : '';
$d_addr   = trim((string)($d_in['address'] ?? ''));

$errors = [];

if (!preg_match('/^[а-яёА-ЯЁa-zA-Z ]{2,60}$/u', $name)) {
	$errors[] = 'Некорректное имя';
}

$phone_digits = preg_replace('/\D/', '', $phone);
if (strlen($phone_digits) !== 11 || !str_starts_with($phone_digits, '7')) {
	$errors[] = 'Некорректный номер телефона';
}

if ($email !== '' && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
	$errors[] = 'Некорректный email';
}

if (empty($items)) {
	$errors[] = 'Корзина пуста';
}

if ($d_method === 'delivery') {
	if (mb_strlen($d_addr) < 5) {
		$errors[] = 'Укажите адрес доставки';
	} elseif (mb_strlen($d_addr) > 300) {
		$errors[] = 'Адрес слишком длинный — не больше 300 символов';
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
// Номер заказа открывает страницу с именем, телефоном и адресом — 16 случайных символов
// (64 бита), не угадать. Старые 8-символьные номера продолжают открываться.
$order_id  = 'ORD-' . strtoupper(bin2hex(random_bytes(8)));
$timestamp = time();

// Позиции и цены — из каталога, а не из браузера (source_include/order_items.php)
$order_items = order_build_items($items);
if (!$order_items) {
	echo json_encode(['ok' => false, 'error' => 'Товаров из корзины сейчас нет в продаже. Обновите страницу и соберите корзину заново.']);
	exit;
}
$subtotal = array_sum(array_column($order_items, 'line_total'));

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
rl_hit('order_attempts', rl_ip(), ORDER_IP_WINDOW); // считаем только созданные заказы

// --- Telegram ---
// Письма покупателю нет. Магазину письмо уходит только при оплате (решение 05.12,
// payment/notify.php и check_order.php → source_include/mailer.php), не при создании.
// Email покупателя (если указан) сохраняется в заказе и попадает в письмо как контакт.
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
