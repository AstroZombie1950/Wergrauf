<?php
/* collection_page.php — страница подборки. Ожидает $collection_key.
   Товары собираем сами и отдаём в общий шаблон каталога. */

require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/collections.php';

$collections = load_collections();
$collection  = $collections[$collection_key] ?? null;

if (!$collection) {
	http_response_code(404);
	include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
	exit;
}

$catalog_products = collection_products($collection['articles'], $collection['prices']);

/* Шаблон каталога ждёт эти переменные */
$section          = $collection_key;
$section_name     = $collection['heading'];
$section_url      = $collection['url'];
$page_description = $collection['description'];
$page_intro       = $collection['intro'];
/* Товары из разных категорий — фильтры по модели/цвету тут не имеют смысла */
$filters          = [];

include $_SERVER['DOCUMENT_ROOT'] . '/source_include/catalog_template.php';
