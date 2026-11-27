<?php
/* source_include/telegram.php — отправка уведомлений в Telegram

   Адрес API берётся из TG_API_URL (cart/config.php ← .env): с VPS в РФ
   api.telegram.org недоступен, запросы идут через прокси (Cloudflare Worker).
   Таймауты короткие: заказ не должен висеть, если Telegram не отвечает.
   Ошибки пишутся в data/tg_debug.log. */

// Экранирование данных покупателя для parse_mode=HTML: символы < > & в имени,
// телефоне или названии иначе ломают разметку, и Telegram отклоняет сообщение.
function tg_esc($value): string {
	return htmlspecialchars((string)$value, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tg_send(string $text): void {
	if (!defined('TG_BOT_TOKEN') || TG_BOT_TOKEN === '' || TG_CHAT_ID === '') return;

	$url  = rtrim(TG_API_URL, '/') . '/bot' . TG_BOT_TOKEN . '/sendMessage';
	$post = http_build_query([
		'chat_id'    => TG_CHAT_ID,
		'text'       => $text,
		'parse_mode' => 'HTML',
	]);

	$ch = curl_init($url);
	curl_setopt_array($ch, [
		CURLOPT_POST           => true,
		CURLOPT_POSTFIELDS     => $post,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => 3,
		CURLOPT_TIMEOUT        => 5,
	]);
	$result = curl_exec($ch);
	$err    = curl_error($ch);
	$code   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($result === false || $code !== 200) {
		file_put_contents(
			$_SERVER['DOCUMENT_ROOT'] . '/data/tg_debug.log',
			date('Y-m-d H:i:s') . " HTTP {$code}\nresult: " . $result . "\nerror: " . $err . "\n\n",
			FILE_APPEND
		);
	}
}
