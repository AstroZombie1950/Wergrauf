<?php
/* head_meta.php — общие теги <head> для всех публичных страниц.
   Подключается в <head> после страничных og:*. Здесь только то,
   что одинаково везде: название сайта, язык, тип карточки для соцсетей, иконки.

   Иконки (2026-11-28): favicon.svg — основная (Яндекс просит SVG или 120×120),
   favicon.ico 16/32/48 — для старых браузеров, apple-touch-icon — iPhone, манифест — Android.
   Caddy кэширует картинки на год (immutable): чтобы сменить иконку, кладите файл
   под НОВЫМ именем и меняйте ссылку здесь, иначе браузеры долго будут показывать старую. */
?>
<meta property="og:site_name" content="WERGRAUF">
	<meta property="og:locale" content="ru_RU">
	<meta name="twitter:card" content="summary_large_image">
	<link rel="icon" href="/favicon.ico" sizes="48x48">
	<link rel="icon" href="/favicon.svg" type="image/svg+xml">
	<link rel="icon" href="/favicon-120.png" type="image/png" sizes="120x120">
	<link rel="apple-touch-icon" href="/apple-touch-icon.png">
	<link rel="manifest" href="/site.webmanifest">
	<meta name="theme-color" content="#ffffff">
