<?php
/* cron/stock_sync.php — остатки со склада (Stock Hub) → сайт

   Запуск только из консоли (таймер wergrauf-stock-sync, каждые 5 минут, пользователь www-data):
     php cron/stock_sync.php              — забрать остатки и обновить сайт
     php cron/stock_sync.php --dry-run    — только показать, что изменится
     php cron/stock_sync.php --feed=f.json — взять ответ хаба из файла (для проверки)
     php cron/stock_sync.php --force      — записать, даже если сработала защита от массового обнуления

   Как работает:
   - GET /api/stock хаба (Bearer-ключ wgs_… из .env) — по каждому SKU общее количество
     по всем складам хаба, кроме «Брака» (так считает сам хаб), плюс старые названия модели (aliases).
   - Товар сайта сопоставляется по полю model (без учёта регистра и лишних пробелов) с sku,
     sourceSku или aliases хаба. Совпал — его остаток на сайте = количество в хабе.
     Не совпал — не трогаем (остаток из Google Таблицы / админки, как раньше).
   - Результат — data/stock_hub.json (слой поверх таблицы и правок админки, см. load_products()),
     пишется целиком через временный файл и переименование. Статус — data/stock_sync_status.json
     (виден в админке), журнал изменений и ошибок — data/stock_sync.log.
   - Хаб недоступен, ошибка, пустой ответ — ничего не меняем. Если больше половины совпавших
     товаров (и больше 3) разом обнулились бы — ничего не меняем (защита; --force — записать).
   - Выключить интеграцию: остановить таймер и удалить data/stock_hub.json.

   Настройки (.env): STOCK_API_KEY (обязательно), STOCK_API_URL (по умолчанию
   https://stock.wergrauf.ru/api/stock), STOCK_API_HOST (заголовок Host, когда STOCK_API_URL
   смотрит на 127.0.0.1:3000 — хаб пускает только свой домен). */

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

$root = dirname(__DIR__);
$_SERVER['DOCUMENT_ROOT'] = $root; // admin/config.php строит пути от DOCUMENT_ROOT
require $root . '/admin/config.php';
require $root . '/admin/helpers.php';

const STOCK_SYNC_LOG_MAX = 1048576; // 1 МБ — дальше оставляем вторую половину

$opts    = getopt('', ['dry-run', 'feed:', 'force']);
$dry_run = isset($opts['dry-run']);
$force   = isset($opts['force']);

function out(string $msg): void { fwrite(STDOUT, $msg . "\n"); }

function sync_log(string $msg): void {
	$file = DATA_DIR . 'stock_sync.log';
	if (file_exists($file) && filesize($file) > STOCK_SYNC_LOG_MAX) {
		$tail = substr((string)file_get_contents($file), -intdiv(STOCK_SYNC_LOG_MAX, 2));
		file_put_contents($file, substr($tail, (int)strpos($tail, "\n") + 1), LOCK_EX);
	}
	file_put_contents($file, date('Y-m-d H:i:s') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

// Записать JSON целиком: временный файл + rename (читатели не увидят половину файла)
function write_json_atomic(string $file, array $data): bool {
	$tmp = $file . '.tmp' . getmypid();
	if (file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) === false) return false;
	@chmod($tmp, 0664);
	return rename($tmp, $file);
}

function status(array $fields): void {
	global $dry_run;
	if ($dry_run) return;
	$status = array_merge(load_hub_sync_status(), ['last_run' => date('c')], $fields);
	write_json_atomic(DATA_DIR . 'stock_sync_status.json', $status);
}

function fail(string $msg, int $code = 1): void {
	out('ОШИБКА: ' . $msg . ' — остатки на сайте не изменены.');
	sync_log('ОШИБКА: ' . $msg);
	status(['ok' => false, 'error' => $msg]);
	exit($code);
}

function norm_model(string $s): string {
	return mb_strtoupper(preg_replace('/\s+/u', ' ', trim($s)), 'UTF-8');
}

// --- 1. Ответ хаба ---
if (isset($opts['feed'])) {
	$raw = @file_get_contents((string)$opts['feed']);
	if ($raw === false) fail('не прочитать файл ' . $opts['feed']);
} else {
	$key = env('STOCK_API_KEY');
	if (!preg_match('/^wgs_[a-f0-9]{64}$/i', $key)) {
		out('STOCK_API_KEY не задан — интеграция выключена.');
		exit(0);
	}
	$url     = env('STOCK_API_URL', 'https://stock.wergrauf.ru/api/stock');
	$headers = ['Authorization: Bearer ' . $key, 'Accept: application/json'];
	if (env('STOCK_API_HOST') !== '') $headers[] = 'Host: ' . env('STOCK_API_HOST');
	$ch = curl_init($url);
	curl_setopt_array($ch, [
		CURLOPT_HTTPHEADER     => $headers,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT        => 20,
	]);
	$raw  = curl_exec($ch);
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$err  = curl_error($ch);
	curl_close($ch);
	if ($raw === false) fail('хаб недоступен: ' . $err);
	if ($code !== 200) fail('хаб ответил HTTP ' . $code . ': ' . mb_substr(trim((string)$raw), 0, 200));
}

$feed = json_decode((string)$raw, true);
if (!is_array($feed) || ($feed['version'] ?? null) !== 1 || !is_array($feed['items'] ?? null)) {
	fail('неожиданный формат ответа хаба');
}
if (!$feed['items']) fail('хаб вернул пустой список товаров');

// --- 2. Карта «модель → количество» из хаба ---
$hub       = [];   // нормализованное имя → ['qty' => int, 'sku' => string]
$ambiguous = [];
foreach ($feed['items'] as $item) {
	$sku = (string)($item['sku'] ?? '');
	$qty = $item['quantity'] ?? null;
	if ($sku === '' || !is_int($qty)) continue;
	$names = array_merge([$sku, (string)($item['sourceSku'] ?? '')], array_map('strval', (array)($item['aliases'] ?? [])));
	foreach (array_unique(array_filter(array_map('norm_model', $names))) as $name) {
		if (isset($hub[$name]) && $hub[$name]['sku'] !== $sku) { $ambiguous[$name] = true; continue; }
		$hub[$name] = ['qty' => max(0, $qty), 'sku' => $sku];
	}
}
foreach (array_keys($ambiguous) as $name) unset($hub[$name]);

// --- 3. Сопоставление с товарами сайта ---
$old_layer = load_hub_stock();
$layer     = [];
$matched   = 0;
$no_model  = 0;
$unmatched = [];            // модели сайта, которых нет в хабе
$used_skus = [];
$changes   = [];
$zeroed    = 0;             // было > 0, станет 0
foreach (array_unique(array_values(SHEET_MAP)) as $section) {
	foreach (load_products($section) as $p) {
		$article = (string)($p['article'] ?? '');
		$model   = norm_model((string)($p['model'] ?? ''));
		if ($article === '') continue;
		if ($model === '') { $no_model++; continue; }
		if (!isset($hub[$model])) { $unmatched[$model] = true; continue; }
		$qty = $hub[$model]['qty'];
		$layer[$section][$article] = $qty;
		$used_skus[$hub[$model]['sku']] = true;
		$matched++;
		$before = (int)($p['stock'] ?? 0); // что сейчас видит покупатель
		if ($before !== $qty) {
			$changes[] = sprintf('%s/%s %s: %d → %d', $section, $article, $p['model'], $before, $qty);
			if ($before > 0 && $qty === 0) $zeroed++;
		}
	}
}
$hub_only = count(array_diff_key(array_flip(array_map(fn($i) => (string)($i['sku'] ?? ''), $feed['items'])), $used_skus));

$summary = sprintf('хаб: %d SKU (ревизия %s); сайт: совпало %d, нет в хабе %d, без модели %d; в хабе без пары на сайте %d; изменений %d',
	count($feed['items']), $feed['revision'] ?? '?', $matched, count($unmatched), $no_model, $hub_only, count($changes));
out($summary);
foreach ($changes as $c) out('  ' . $c);
if ($ambiguous) out('  неоднозначные названия в хабе (пропущены): ' . implode(', ', array_keys($ambiguous)));

if ($matched === 0) fail('ни один товар сайта не совпал с хабом по модели');
if (!$force && $zeroed > 3 && $zeroed * 2 > $matched) {
	fail(sprintf('обнулились бы %d из %d совпавших товаров — похоже на ошибку в хабе (запустите с --force, если это правда)', $zeroed, $matched));
}

if ($dry_run) {
	out('--dry-run: ничего не записано.');
	exit(0);
}

// --- 4. Запись ---
if ($layer !== $old_layer || !file_exists(hub_stock_file())) {
	$ok = write_json_atomic(hub_stock_file(), [
		'updated_at' => date('c'),
		'revision'   => $feed['revision'] ?? null,
		'stock'      => $layer,
	]);
	if (!$ok) fail('не удалось записать ' . hub_stock_file());
}
if ($changes) sync_log('ОК: ' . $summary . "\n  " . implode("\n  ", $changes));
status([
	'ok'          => true,
	'error'       => null,
	'last_ok'     => date('c'),
	'revision'    => $feed['revision'] ?? null,
	'hub_items'   => count($feed['items']),
	'matched'     => $matched,
	'unmatched'   => array_slice(array_keys($unmatched), 0, 100),
	'no_model'    => $no_model,
	'hub_only'    => $hub_only,
	'changed'     => count($changes),
]);
out('Готово.');
