<?php
/* instructions/file.php?c=<категория> — отдает инструкцию, загруженную в админке.
   PDF открывается во вкладке браузера, DOC/DOCX скачиваются.
   Файлы лежат в data/instructions/ (закрыта от прямого доступа). */

require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/product_instructions.php';

$key  = (string)($_GET['c'] ?? '');
$item = isset(PI_CATEGORIES[$key]) ? pi_get($key) : null;
$type = $item ? (PI_TYPES[$item['ext']] ?? null) : null;

if (!$item || !$type) {
	http_response_code(404);
	include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
	exit;
}

$path = PI_DIR . $item['file'];
// Имя для сохранения: «WERGRAUF — инструкция — Душевые системы.pdf»
$name = 'WERGRAUF — инструкция — ' . PI_CATEGORIES[$key]['title'] . '.' . $item['ext'];
$ascii = 'wergrauf-instruction-' . $key . '.' . $item['ext'];

header('Content-Type: ' . $type['type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($type['inline'] ? 'inline' : 'attachment')
	. '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
// Файл могут заменить в админке под тем же адресом — кэшируем ненадолго
header('Cache-Control: public, max-age=3600');
readfile($path);
