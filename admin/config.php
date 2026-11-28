<?php

// Секреты — в .env (вне веб-корня), см. source_include/env.php и .env.example
require_once __DIR__ . '/../source_include/env.php';

// --- Авторизация ---
// Рабочие логин и пароль (хеш) — в data/admin_credentials.json, меняются в админке.
// Эти значения — только запасной вход, если JSON-файла нет.
define('ADMIN_LOGIN',    env('ADMIN_LOGIN'));
define('ADMIN_PASSWORD', env('ADMIN_PASSWORD'));

// --- Google Sheets API ---
define('SHEETS_API_KEY',   env('SHEETS_API_KEY'));
define('SPREADSHEET_ID',   env('SPREADSHEET_ID'));
// Синхронизация каталога с Google-таблицей отключена (2026-11-28): таблицей не пользуются,
// каталог ведется в админке, а синхронизация могла бы затереть данные. Код sync.php сохранен —
// чтобы вернуть, поставьте true (кнопки на дашборде появятся сами).
const SHEETS_SYNC_ENABLED = false;

// --- Пути ---
define('DATA_DIR',      $_SERVER['DOCUMENT_ROOT'] . '/data/');
define('OVERRIDE_DIR',  $_SERVER['DOCUMENT_ROOT'] . '/data/overrides/');
define('API_BASE',      'https://sheets.googleapis.com/v4/spreadsheets/');

// --- Маппинг листов ---
const SHEET_MAP = [
	'Душевые'    => 'shower_system',
	'Смес. кухонный'     => 'kitchen_faucets',
	'Смес. напольный'    => 'floor_faucets',
	'Смес. для ванной'   => 'bath_faucets',
	'Смес. для раковины' => 'sink_faucets',
	'Смес. гиг'          => 'hygienic_shower',
	'Аксессуары'         => 'accessories',
	'Полотенцесушители'  => 'towel_warmers',
	'Комплектующие'      => 'components',
];

// --- Названия разделов для UI ---
const SECTION_NAMES = [
	'shower_system'   => 'Душевые системы',
	'kitchen_faucets' => 'Кухонные смесители',
	'floor_faucets'   => 'Напольные смесители',
	'bath_faucets'    => 'Смесители для ванны',
	'sink_faucets'    => 'Смесители для раковины',
	'hygienic_shower' => 'Гигиенические души',
	'accessories'     => 'Аксессуары',
	'towel_warmers'   => 'Полотенцесушители',
	'components'      => 'Комплектующие',
];

// --- URL разделов на сайте ---
const SECTION_URLS = [
	'shower_system'   => '/shower_system/',
	'kitchen_faucets' => '/kitchen_faucets/',
	'floor_faucets'   => '/floor_faucets/',
	'bath_faucets'    => '/bath_faucets/',
	'sink_faucets'    => '/sink_faucets/',
	'hygienic_shower' => '/hygienic_shower/',
	'accessories'     => '/accessories/',
	'towel_warmers'   => '/towel_warmers/',
	'components'      => '/components/',
];