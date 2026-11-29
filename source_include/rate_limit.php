<?php
/* source_include/rate_limit.php — счётчики попыток по IP (вход в админку, пароль /redirect, формы).

   Счётчик $name хранится в data/<name>.json: { sha256(IP): {"fails": N, "until": время} }.
   Окно считается от первой попытки; записи с истёкшим окном удаляются при каждом обращении.
   Файл читается и пишется под блокировкой — одновременные запросы не теряют попытки.
   Нет доступа к data/ — счётчик не работает, но и не ломает страницу. */

function rl_file(string $name): string {
	return dirname(__DIR__) . '/data/' . $name . '.json';
}

// Прочитать-изменить-записать счётчик. $fn(array $rows, int $now): [array $rows, mixed $result]
function rl_update(string $name, callable $fn) {
	$dir = dirname(rl_file($name));
	if (!is_dir($dir)) @mkdir($dir, 0755, true);
	$fh = @fopen(rl_file($name), 'c+');
	if (!$fh) return $fn([], time())[1];
	flock($fh, LOCK_EX);
	$now  = time();
	$rows = json_decode((string)stream_get_contents($fh), true);
	$rows = array_filter(is_array($rows) ? $rows : [], fn($r) => ($r['until'] ?? 0) > $now);
	[$rows, $result] = $fn($rows, $now);
	ftruncate($fh, 0);
	rewind($fh);
	fwrite($fh, json_encode($rows));
	fflush($fh);
	flock($fh, LOCK_UN);
	fclose($fh);
	return $result;
}

// Достигнут ли лимит $max попыток в текущем окне
function rl_blocked(string $name, string $ip, int $max): bool {
	$key = hash('sha256', $ip);
	return rl_update($name, fn($rows, $now) => [$rows, ($rows[$key]['fails'] ?? 0) >= $max]);
}

// Засчитать попытку; окно $window секунд открывается первой попыткой
function rl_hit(string $name, string $ip, int $window): void {
	$key = hash('sha256', $ip);
	rl_update($name, function ($rows, $now) use ($key, $window) {
		$rows[$key] = isset($rows[$key])
			? ['fails' => $rows[$key]['fails'] + 1, 'until' => $rows[$key]['until']]
			: ['fails' => 1, 'until' => $now + $window];
		return [$rows, null];
	});
}

// Сбросить счётчик IP (например, после успешного входа)
function rl_reset(string $name, string $ip): void {
	$key = hash('sha256', $ip);
	rl_update($name, function ($rows, $now) use ($key) {
		unset($rows[$key]);
		return [$rows, null];
	});
}

// IP клиента. PHP получает его от Caddy напрямую (php_fastcgi), подменить заголовком нельзя.
function rl_ip(): string {
	return (string)($_SERVER['REMOTE_ADDR'] ?? '');
}
