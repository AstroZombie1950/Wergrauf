<?php
/* source_include/env.php — секреты и настройки окружения из файла .env

   Файл .env лежит на уровень выше корня сайта (вне веба и вне git):
     сервер:   /var/www/wergrauf/.env   (корень сайта — /var/www/wergrauf/public_html)
   Образец со списком ключей — .env.example в корне репозитория.

   Формат: KEY=VALUE, по одной на строку. Пустые строки и строки с # пропускаются.
   Значение можно взять в одинарные или двойные кавычки — они снимаются.
   Подстановок ($VAR) нет: значение берётся как есть. */

function env(string $key, string $default = ''): string {
	static $vars = null;

	if ($vars === null) {
		$vars = [];
		$file = dirname(__DIR__, 2) . '/.env';
		if (is_readable($file)) {
			foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
				$line = trim($line);
				if ($line === '' || $line[0] === '#') continue;
				$pos = strpos($line, '=');
				if ($pos === false) continue;
				$k = trim(substr($line, 0, $pos));
				$v = trim(substr($line, $pos + 1));
				$len = strlen($v);
				if ($len >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[$len - 1] === $v[0]) {
					$v = substr($v, 1, -1);
				}
				$vars[$k] = $v;
			}
		}
	}

	return (isset($vars[$key]) && $vars[$key] !== '') ? $vars[$key] : $default;
}
