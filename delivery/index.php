<?php
/* Тарифы берём из cart/tariffs.php — правится там, меняется везде сразу */
require_once $_SERVER['DOCUMENT_ROOT'] . '/cart/tariffs.php';
$free    = tariff_price(DELIVERY_FREE_FROM);
$mkad    = tariff_price(DELIVERY_MKAD_COST);
$outside = tariff_price(DELIVERY_OUTSIDE_BASE);
$per_km  = DELIVERY_PER_KM;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Доставка по Москве и России — условия и стоимость | WERGRAUF</title>
    <meta name="description" content="Доставка WERGRAUF. Курьером по Москве: бесплатно от 19 900 ₽ внутри МКАД, иначе 1 000 ₽. За МКАД — 1 000 ₽ + 50 ₽/км. В регионы — транспортной компанией.">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Доставка | WERGRAUF">
    <meta property="og:description" content="Осуществляем курьерскую доставку по Москве. В регионы отправляем заказы транспортной компанией.">
    <meta property="og:url" content="https://wergrauf.ru/delivery/">
    <meta property="og:image" content="https://wergrauf.ru/images/og-wergrauf.jpg">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/source_include/head_meta.php'; ?>
    <link rel="canonical" href="https://wergrauf.ru/delivery/">
    <link rel="stylesheet" type="text/css" href="/source_css/wg.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/wg.css') ?>" media="all">
    <link rel="stylesheet" type="text/css" href="/source_css/second.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/second.css') ?>" media="all">
</head>

<body class="cms-index-index cms-home chrome undefined header-fixed carrotquest-message-noscroll">
        <div class="page-wrapper">
        	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/head.html'); ?>

                <main class="main-container">
                    <section class="hero">
                        <div class="container">
                            <div class="hero-grid">
                                <div class="delivery_page">
                                    <h1>Быстро и удобно доставим ваш заказ</h1>
                                    <p>
                                        Мы осуществляем курьерскую доставку по Москве в пределах МКАД.
                                        При заказе от <strong><?= $free ?></strong> доставка внутри МКАД — <strong>бесплатно</strong>.
                                        Если сумма заказа меньше, доставка внутри МКАД стоит <strong><?= $mkad ?></strong>.
                                    </p>
                                    <p>
                                        За пределы МКАД — <strong><?= $outside ?></strong> плюс <strong><?= $per_km ?> ₽ за каждый километр</strong> от МКАД.
                                    </p>
                                    <p>
                                        В регионы России отправляем заказы транспортной компанией.
                                        Стоимость и сроки доставки рассчитываются индивидуально.
                                    </p>
                                    <a href="https://wergrauf.ru/shower_system" class="cta btn">Перейти в каталог</a>
                                </div>
                                <div>
                                    <img src="/images/delivery-page.webp" alt="Курьер WERGRAUF передает заказ клиенту" width="900" height="1350" fetchpriority="high" decoding="async">
                                </div>
                            </div>
                        </div>
                    </section>
                    <section class="features">
                        <div class="container">
                            <div class="features-grid">
                                <div class="card">
                                    <strong>Бесплатно от <?= $free ?></strong>
                                    <p>При заказе на сумму от <?= $free ?> доставка внутри МКАД — бесплатно.</p>
                                </div>
                                <div class="card">
                                    <strong>Внутри МКАД — <?= $mkad ?></strong>
                                    <p>Курьер до двери в удобное время, если сумма заказа меньше <?= $free ?>.</p>
                                </div>
                                <div class="card">
                                    <strong>За МКАД — <?= $outside ?> + <?= $per_km ?> ₽/км</strong>
                                    <p>К стоимости доставки добавляется <?= $per_km ?> ₽ за каждый километр от МКАД.</p>
                                </div>
                                <div class="card">
                                    <strong>Регионы России</strong>
                                    <p>Отправляем заказы транспортной компанией по всей стране.</p>
                                </div>
                            </div>
                        </div>
                    </section>
                    <section class="details">
                        <div class="container">
                            <div class="details-grid">
                                <div class="delivery_page">
                                    <h2>Как проходит доставка</h2>
                                    <p>
                                        После оформления заказа с вами связывается менеджер для подтверждения
                                        деталей. Мы согласовываем дату, время и способ доставки.
                                    </p>
                                    <p>
                                        Все товары надежно упаковываются, чтобы сохранить их целостность
                                        при перевозке.
                                    </p>
                                </div>
                                <div class="delivery_page">
                                    <h2>Условия</h2>
                                    <ul>
                                        <li>Внутри МКАД, заказ от <?= $free ?> — бесплатно</li>
                                        <li>Внутри МКАД, заказ до <?= $free ?> — <?= $mkad ?></li>
                                        <li>За МКАД — <?= $outside ?> + <?= $per_km ?> ₽ за километр от МКАД</li>
                                        <li>Самовывоз (<?= htmlspecialchars(PICKUP_ADDRESS, ENT_QUOTES) ?>) — бесплатно</li>
                                        <li>Доставка в регионы транспортной компанией</li>
                                        <li>Предварительное согласование времени</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>
                
        	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/foot.html'); ?>
        </div>
</body>
</html>