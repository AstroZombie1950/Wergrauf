<?php
/* source_include/mailer.php — письма магазину об оплаченных заказах

   Отправка — PHP mail() → msmtp на сервере (sendmail_path в conf.d PHP), msmtp шлёт
   через Gmail отправителя; пароль приложения лежит только в /etc/msmtprc.
   Отправитель и получатели — MAIL_FROM и MAIL_TO в .env (репозиторий публичный, адресов
   в коде нет). MAIL_FROM должен совпадать с ящиком в /etc/msmtprc, иначе Gmail не отправит.
   Не настроено (нет MAIL_TO) — писем нет, без ошибок. Ошибки — в data/mail_debug.log:
   заказ и оплата от сбоя письма не страдают. */

require_once __DIR__ . '/env.php';

function mail_recipients(): array {
	return array_values(array_filter(array_map('trim', explode(',', env('MAIL_TO')))));
}

function mail_header_encode(string $s): string {
	return '=?UTF-8?B?' . base64_encode($s) . '?=';
}

function mail_log(string $msg): void {
	file_put_contents(
		$_SERVER['DOCUMENT_ROOT'] . '/data/mail_debug.log',
		date('Y-m-d H:i:s') . ' ' . $msg . "\n",
		FILE_APPEND
	);
}

// Письмо всем получателям из MAIL_TO. Текст — обычный, ссылки почта сделает кликабельными.
function mail_send(string $subject, string $body): bool {
	$to   = mail_recipients();
	$from = env('MAIL_FROM');
	if (!$to || $from === '') return false;

	$headers = implode("\r\n", [
		'From: ' . mail_header_encode(SITE_NAME) . ' <' . $from . '>',
		'MIME-Version: 1.0',
		'Content-Type: text/plain; charset=UTF-8',
		'Content-Transfer-Encoding: base64',
	]);

	$ok = @mail(implode(', ', $to), mail_header_encode($subject), chunk_split(base64_encode($body)), $headers);
	if (!$ok) {
		$err = error_get_last();
		mail_log('FAIL "' . $subject . '"' . ($err ? ' — ' . $err['message'] : ''));
	}
	return $ok;
}

function mail_price(int $p): string {
	return number_format($p, 0, '.', ' ') . ' ₽';
}

/**
 * Письмо «Заказ оплачен». Вызывается и из payment/notify.php (уведомление Ozon),
 * и из payment/check_order.php (опрос статуса со страницы заказа) — кто первым отметит
 * оплату. Метка ORD-….mailed создаётся атомарно: если оба сработают одновременно,
 * письмо всё равно уйдёт одно.
 */
function mail_order_paid(array $order): void {
	if (!mail_recipients()) return;

	$mark = ORDERS_DIR . $order['id'] . '.mailed';
	$fh   = @fopen($mark, 'x');
	if (!$fh) return; // письмо по этому заказу уже отправлялось
	fclose($fh);

	$c = $order['customer'];
	$d = $order['delivery'] ?? [];

	$lines = '';
	foreach ($order['items'] ?? [] as $item) {
		$disc   = !empty($item['promo_applied']) ? " (−{$item['discount_percent']}%)" : '';
		$lines .= "• {$item['name']} × {$item['qty']}{$disc} = " . mail_price((int)$item['line_total']) . "\n";
	}

	$pending = !empty($d['pending']);
	$body = "Заказ {$order['id']} оплачен.\n\n"
		. 'Сумма: ' . mail_price((int)$order['total']) . "\n"
		. 'Оплата: ' . ($order['payment_method'] ?? 'СБП') . ', ' . ($order['paid_date'] ?? date('d.m.Y H:i')) . "\n"
		. 'Заказ оформлен: ' . ($order['date'] ?? '') . "\n\n"
		. "Покупатель: {$c['name']}\n"
		. "Телефон: {$c['phone']}\n"
		. (!empty($c['email']) ? "Email: {$c['email']}\n" : '')
		. "\nПолучение: " . ($d['label'] ?? '—') . "\n"
		. (($d['method'] ?? '') === 'delivery' && ($d['address'] ?? '') !== '' ? "Адрес: {$d['address']}\n" : '')
		. ($pending ? "Внимание: стоимость доставки нужно уточнить у покупателя и добавить вручную.\n" : '')
		. "\nСостав:\n{$lines}"
		. "\nСтраница заказа:\n" . SITE_URL . "/order/?id={$order['id']}\n";

	if (!mail_send("Заказ {$order['id']} оплачен — " . mail_price((int)$order['total']), $body)) {
		@unlink($mark); // не ушло — метки нет, причина в data/mail_debug.log
	}
}
