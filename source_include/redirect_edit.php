<?php
/* source_include/redirect_edit.php — страница смены ссылки /redirect/wayN/edit/

   Одна на все wayN: подключается из redirect/wayN/edit/index.php, который
   задаёт $redirect_dir — папку wayN. Там лежат:
     qr.png    — QR-код, ведущий на /redirect/wayN/
     link.html — текущая ссылка; её читает /redirect/wayN/ и переписывает эта страница.
   Пароль на замену ссылки — хеш в .env: REDIRECT_EDIT_PASSWORD_HASH
   (как получить хеш — см. .env.example). Без хеша замена не работает. */

if (!isset($redirect_dir)) {
	http_response_code(404);
	exit;
}

require_once __DIR__ . '/env.php';

$link_file = $redirect_dir . '/link.html';

// «Тест» — перейти по текущей ссылке
if (isset($_POST['test_button'])) {
	header('Refresh: 0; URL=' . file_get_contents($link_file));
}

// «Заменить» — записать новую ссылку, если пароль верный
if (isset($_POST['rewrite_link'])) {
	$hash     = env('REDIRECT_EDIT_PASSWORD_HASH');
	$password = (string)($_POST['password_field'] ?? '');
	if ($hash !== '' && password_verify($password, $hash)) {
		$new_link = htmlspecialchars((string)($_POST['new_link'] ?? ''));
		file_put_contents($link_file, $new_link, LOCK_EX);
		header('Refresh: 0');
	}
}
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
        <p>Актуальная ссылка: <?php readfile($link_file); ?></p>
		<form style="margin-right: 5px;" method="post">
            <input type="submit" name="test_button" value="Тест"/>
		</form>
		<form style="margin-right: 5px;" method="post">
            <div class="form_field"><input name="new_link" placeholder="Новая ссылка"></div>
            <div class="form_field"><input name="password_field" placeholder="Пароль"></div>
			<input type="submit" name="rewrite_link" value="Заменить"/>
		</form>
	</div>
</body>
</html>
