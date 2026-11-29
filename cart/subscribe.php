<?php
/* cart/subscribe.php — обработчик формы подписки */

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
	exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/cart/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/rate_limit.php';

// Не больше 5 новых адресов с одного IP за час (аудит 29.11, п. 7)
const SUBSCRIBE_IP_LIMIT  = 5;
const SUBSCRIBE_IP_WINDOW = 3600;

$email = trim($_POST['email'] ?? '');

/* Валидация */
if (!$email || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
	http_response_code(400);
	echo json_encode(['ok' => false, 'error' => 'Некорректный email']);
	exit;
}

if (rl_blocked('subscribe_attempts', rl_ip(), SUBSCRIBE_IP_LIMIT)) {
	http_response_code(429);
	echo json_encode(['ok' => false, 'error' => 'Слишком много подписок подряд. Попробуйте через час.']);
	exit;
}

$subscribers_file = $_SERVER['DOCUMENT_ROOT'] . '/data/subscribers.json';

/* Читаем и дописываем под блокировкой — одновременные подписки не затирают друг друга */
$fh = @fopen($subscribers_file, 'c+');
if (!$fh) {
	http_response_code(500);
	echo json_encode(['ok' => false, 'error' => 'Ошибка сервера']);
	exit;
}
flock($fh, LOCK_EX);
$subscribers = json_decode((string)stream_get_contents($fh), true);
if (!is_array($subscribers)) $subscribers = [];

/* Проверяем дубли */
foreach ($subscribers as $s) {
	if (isset($s['email']) && strtolower($s['email']) === strtolower($email)) {
		flock($fh, LOCK_UN);
		fclose($fh);
		echo json_encode(['ok' => true, 'message' => 'Вы уже подписаны']);
		exit;
	}
}

/* Добавляем */
$subscribers[] = [
	'email' => $email,
	'date'  => date('Y-m-d H:i:s'),
	'ip'    => $_SERVER['REMOTE_ADDR'] ?? '',
];

ftruncate($fh, 0);
rewind($fh);
$ok = fwrite($fh, json_encode($subscribers, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
fflush($fh);
flock($fh, LOCK_UN);
fclose($fh);

if (!$ok) {
	http_response_code(500);
	echo json_encode(['ok' => false, 'error' => 'Ошибка сервера']);
	exit;
}
rl_hit('subscribe_attempts', rl_ip(), SUBSCRIBE_IP_WINDOW);

/* Подписчики видны в админке («Подписчики»); писем нет (решение 28.11). */
echo json_encode(['ok' => true, 'message' => 'Спасибо за подписку!']);