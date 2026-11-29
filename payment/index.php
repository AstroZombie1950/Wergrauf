<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Оплата заказа — картой, СБП, по счёту или при получении | WERGRAUF</title>
    <meta name="description" content="Способы оплаты в интернет-магазине WERGRAUF: банковской картой онлайн, через СБП, безналичным расчётом по счёту для юрлиц или наличными при получении.">
	<meta name="robots" content="index, follow">
	<meta property="og:type" content="website">
	<meta property="og:title" content="Способы оплаты | WERGRAUF">
	<meta property="og:description" content="Способы оплаты в интернет-магазине сантехники WERGRAUF.">
	<meta property="og:url" content="https://wergrauf.ru/payment/">
	<meta property="og:image" content="https://wergrauf.ru/images/og-wergrauf.jpg">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
	<?php include $_SERVER['DOCUMENT_ROOT'] . '/source_include/head_meta.php'; ?>
	<link rel="canonical" href="https://wergrauf.ru/payment/">
    <link rel="stylesheet" type="text/css" href="/source_css/wg.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/wg.css') ?>" media="all">
    <link rel="stylesheet" type="text/css" href="/source_css/second.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/second.css') ?>" media="all">
</head>

<body class="cms-index-index cms-home chrome undefined header-fixed carrotquest-message-noscroll">
    <div class="page-wrapper">
    	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/head.html'); ?>

        <main class="container container_payment">
            <section class="page-title">
                <h1>Оплата</h1>
                <p>
                    Мы предлагаем несколько удобных и безопасных способов оплаты
                    для физических и юридических лиц.
                </p>
            </section>
            <section class="payment-grid">
                <article class="payment-card">
                    <svg class="payment-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                      <rect x="2" y="4" width="20" height="16" rx="3"/>
                      <rect x="2" y="8" width="20" height="2" fill="#ffffff"/>
                      <rect x="6" y="14" width="6" height="2"/>
                    </svg>
                    <h2>Банковской картой онлайн</h2>
                    <p>
                        Оплата картами Visa, Mastercard, Мир через защищённый платёжный шлюз.
                        Данные карты передаются в зашифрованном виде.
                    </p>
                </article>
                <article class="payment-card">
                    <svg class="payment-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                      <rect x="3" y="3" width="6" height="6"/>
                      <rect x="15" y="3" width="6" height="6"/>
                      <rect x="3" y="15" width="6" height="6"/>
                      <rect x="13" y="13" width="3" height="3"/>
                      <rect x="17" y="17" width="4" height="4"/>
                    </svg>
                    <h2>Система быстрых платежей (СБП)</h2>
                    <p>
                        Мгновенная оплата через мобильное приложение вашего банка
                        по QR-коду или ссылке.
                    </p>
                </article>
                <article class="payment-card">
                    <svg class="payment-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                      <path d="M6 2h9l5 5v15a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/>
                      <rect x="8" y="12" width="8" height="2"/>
                      <rect x="8" y="16" width="6" height="2"/>
                    </svg>
                    <h2>Безналичный расчёт</h2>
                    <p>
                        Оплата по счёту для юридических лиц и ИП.
                        После оформления заказа мы выставим счёт на оплату.
                    </p>
                </article>
                <article class="payment-card">
                    <svg class="payment-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                      <rect x="2" y="6" width="20" height="12" rx="2"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <h2>Наличными при получении</h2>
                    <p>
                        Оплата наличными курьеру или в пункте самовывоза
                        при получении товара.
                    </p>
                </article>
            </section>
            <section class="payment-info">
                <h2>Важная информация</h2>
                <ul>
                    <li>Оплата производится только в рублях РФ.</li>
                    <li>После подтверждения оплаты заказ передаётся в обработку.</li>
                    <li>При безналичном расчёте отгрузка осуществляется после поступления средств.</li>
                    <li>Все онлайн-платежи защищены современными протоколами безопасности.</li>
                </ul>
            </section>
        </main>

    	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/foot.html'); ?>
    </div>
</body>
</html>