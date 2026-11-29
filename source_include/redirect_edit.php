<?php
/* source_include/redirect_edit.php — страница смены ссылки /redirect/wayN/edit/

   Одна на все wayN: подключается из redirect/wayN/edit/index.php, который
   задаёт $redirect_dir — папку wayN. Там лежат:
     qr.png    — QR-код, ведущий на /redirect/wayN/
     link.html — текущая ссылка; её читает /redirect/wayN/ и переписывает эта страница.
   Пароль на замену ссылки меняется в админке (/admin/ → «Безопасность»), хеш —
   в data/redirect_password.json; пока его нет — REDIRECT_EDIT_PASSWORD_HASH из .env
   (см. source_include/redirect_password.php). Без хеша замена не работает. */

if (!isset($redirect_dir)) {
	http_response_code(404);
	exit;
}

require_once __DIR__ . '/redirect_password.php';
require_once __DIR__ . '/rate_limit.php';

// Подбор пароля: после 10 неверных паролей с одного IP замена закрыта на 15 минут
// (счётчик data/redirect_login_attempts.json, как у входа в админку)
const REDIRECT_MAX_FAILS = 10;
const REDIRECT_WINDOW    = 900;

$link_file = $redirect_dir . '/link.html';
$message   = '';

// Ссылка хранится в link.html как есть (не экранированной), поэтому принимаем
// только http(s)-адрес без пробелов и управляющих символов. Экранируем при выводе.
function redirect_link_valid(string $link): bool {
	if ($link === '' || strlen($link) > 2000 || preg_match('/[\s\x00-\x1F\x7F<>"]/', $link)) return false;
	if (filter_var($link, FILTER_VALIDATE_URL) === false) return false;
	return in_array(strtolower((string)parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true);
}

// «Тест» — перейти по текущей ссылке
if (isset($_POST['test_button'])) {
	header('Refresh: 0; URL=' . trim((string)@file_get_contents($link_file)));
}

// «Заменить» — записать новую ссылку, если пароль верный
if (isset($_POST['rewrite_link'])) {
	$hash     = redirect_password_hash();
	$password = (string)($_POST['password_field'] ?? '');
	$new_link = trim((string)($_POST['new_link'] ?? ''));
	$ip       = rl_ip();
	if (rl_blocked('redirect_login_attempts', $ip, REDIRECT_MAX_FAILS)) {
		$message = 'Слишком много неверных паролей. Попробуйте через 15 минут.';
	} elseif ($hash === '' || !password_verify($password, $hash)) {
		rl_hit('redirect_login_attempts', $ip, REDIRECT_WINDOW);
		$message = 'Неверный пароль — ссылка не изменена.';
	} elseif (!redirect_link_valid($new_link)) {
		$message = 'Ссылка должна начинаться с https:// (или http://) и не содержать пробелов — не изменена.';
	} elseif (file_put_contents($link_file, $new_link, LOCK_EX) === false) {
		$message = 'Не удалось сохранить ссылку.';
	} else {
		$message = 'Ссылка сохранена.';
	}
}

$current_link = trim((string)@file_get_contents($link_file));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <meta name="HandheldFriendly" content="True">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wergrauf</title>
    <meta name="description" content="Интернет-магазин Верграуф.">
    <link rel="icon" href="https://wergrauf.ru/favicon.ico" type="image/svg+xml">
    <link rel="canonical" href="https://wergrauf.ru/">
    <style>
        .form_field{
            margin: 5px;
            font-family: "Open Sans Light",sans-serif;
        }
    </style>
</head>
<body style="margin: 0;">
	<div id="wrapper" style="margin: 5px;">
        <p>QR: </p>
        <img src="../qr.png" width="20%">
        <?php if ($message !== ''): ?><p><b><?= htmlspecialchars($message) ?></b></p><?php endif; ?>
        <p>Актуальная ссылка: <?= htmlspecialchars($current_link) ?></p>
		<form style="margin-right: 5px;" method="post">
            <input type="submit" name="test_button" value="Тест"/>
		</form>
		<form style="margin-right: 5px;" method="post">
            <div class="form_field"><input name="new_link" placeholder="Новая ссылка"></div>
            <div class="form_field"><input type="password" name="password_field" placeholder="Пароль" autocomplete="current-password"></div>
			<input type="submit" name="rewrite_link" value="Заменить"/>
		</form>
	</div>
</body>
</html>
