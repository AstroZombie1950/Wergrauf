<?php
/* cart/config.php — настройки корзины, уведомлений, оплаты
   Секреты — в .env (вне веб-корня), см. source_include/env.php и .env.example */

require_once __DIR__ . '/../source_include/env.php';

// --- Telegram ---
// TG_API_URL — адрес API или прокси к нему (с VPS в РФ api.telegram.org недоступен)
define('TG_BOT_TOKEN', env('TG_BOT_TOKEN'));
define('TG_CHAT_ID',   env('TG_CHAT_ID'));
define('TG_API_URL',   env('TG_API_URL', 'https://api.telegram.org'));

// --- Email уведомления ---
define('MAIL_FROM',    'noreply@wergrauf.ru');
define('MAIL_TO',      'wergraufru@yandex.ru');
define('MAIL_CHARSET', 'UTF-8');

// --- Заказы ---
define('ORDERS_DIR', $_SERVER['DOCUMENT_ROOT'] . '/data/orders/');

// --- Тарифы доставки ---
// Вынесены в отдельный файл, чтобы не раздувать конфиг.
require_once __DIR__ . '/tariffs.php';

// --- Ozon Acquiring ---
define('OZON_ACCESS_KEY',            env('OZON_ACCESS_KEY'));          // идентификатор токена из ЛК
define('OZON_SECRET_KEY',            env('OZON_SECRET_KEY'));          // секретный ключ
define('OZON_NOTIFICATION_SECRET',   env('OZON_NOTIFICATION_SECRET')); // ключ для верификации уведомлений
define('OZON_API_URL',               'https://payapi.ozon.ru');
define('OZON_NOTIFY_URL',            'https://wergrauf.ru/payment/notify.php');
define('OZON_REDIRECT_URL',          'https://wergrauf.ru/order/');  // редирект после оплаты
define('OZON_FISCALIZATION',         false);   // true — включить фискализацию (54-ФЗ)
define('OZON_PAYMENT_TTL',           600);     // время жизни платёжной ссылки, секунды

// --- Режим оплаты ---
// 'ozon_sbp' — Ozon Acquiring СБП
// 'pending'  — без эквайринга, менеджер связывается вручную
define('PAYMENT_MODE', 'ozon_sbp');

// --- Прочее ---
define('SITE_URL',  'https://wergrauf.ru');
define('SITE_NAME', 'WERGRAUF');