<?php
/* source_include/redirect_password.php — пароль страниц /redirect/wayN/edit/

   Хеш пароля хранится в data/redirect_password.json ({"password_hash": "..."}) —
   его меняет админка (/admin/ → «Безопасность»). data/ закрыта от веба и не трогается деплоем.
   Пока файла нет — действует хеш из .env (REDIRECT_EDIT_PASSWORD_HASH), как раньше. */

require_once __DIR__ . '/env.php';

function redirect_password_file(): string {
	return dirname(__DIR__) . '/data/redirect_password.json';
}

function redirect_password_hash(): string {
	$file = redirect_password_file();
	if (is_readable($file)) {
		$data = json_decode((string)file_get_contents($file), true);
		if (is_array($data) && !empty($data['password_hash'])) return (string)$data['password_hash'];
	}
	return env('REDIRECT_EDIT_PASSWORD_HASH');
}

function redirect_password_save(string $password): bool {
	return file_put_contents(
		redirect_password_file(),
		json_encode(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'changed_at' => date('c')], JSON_PRETTY_PRINT),
		LOCK_EX
	) !== false;
}
