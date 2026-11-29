<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Самовывоз в Москве — ул. Новгородская, 22 | WERGRAUF</title>
    <meta name="description" content="Самовывоз заказов WERGRAUF в Москве. Адрес пункта выдачи: ул. Новгородская, д. 22. Режим работы: ежедневно с 10:00 до 20:00.">
	<meta name="robots" content="index, follow">
	<meta property="og:type" content="website">
	<meta property="og:title" content="Самовывоз заказов в Москве | WERGRAUF">
	<meta property="og:description" content="Адрес пункта выдачи: ул. Новгородская, д. 22. Режим работы: ежедневно с 10:00 до 20:00.">
	<meta property="og:url" content="https://wergrauf.ru/pickup/">
	<meta property="og:image" content="https://wergrauf.ru/images/og-wergrauf.jpg">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
	<?php include $_SERVER['DOCUMENT_ROOT'] . '/source_include/head_meta.php'; ?>
	<link rel="canonical" href="https://wergrauf.ru/pickup/">
	<?php include $_SERVER['DOCUMENT_ROOT'] . '/source_include/schema_store.php'; ?>
    <link rel="stylesheet" type="text/css" href="/source_css/wg.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/wg.css') ?>" media="all">
    <link rel="stylesheet" type="text/css" href="/source_css/second.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/second.css') ?>" media="all">
</head>

<body class="cms-index-index cms-home chrome undefined header-fixed carrotquest-message-noscroll">
    <div class="page-wrapper">
    	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/head.html'); ?>

        <main class="container pickup-page">

            <section class="page-title">
                <h1>Самовывоз</h1>
                <p class="subtitle">
                    Вы можете самостоятельно забрать заказ в пункте самовывоза в Москве в удобное для вас время.
                </p>
                <!-- Яндекс-карта: грузится, только когда блок подходит к экрану; место под неё
                     зарезервировано (400px), поэтому страница не прыгает -->
                <div class="image-map" id="ymap-lazy" data-ymap="https://yandex.ru/map-widget/v1/?um=constructor%3Afc2e623f23fd011579b421fde8a1b71561730592f9ebab57f7fd429163a3bc4f&amp;source=constructor&amp;lang=ru_RU&amp;scroll=true"></div>
                <script>
                (function () {
                    var box = document.getElementById('ymap-lazy');
                    if (!box) return;
                    function loadMap() {
                        if (box.dataset.loaded) return;
                        box.dataset.loaded = '1';
                        var f = document.createElement('iframe');
                        f.src = box.dataset.ymap;
                        f.title = 'Карта проезда к пункту самовывоза WERGRAUF в Москве';
                        f.width = '100%';
                        f.height = '400';
                        f.loading = 'lazy';
                        f.frameBorder = '0';
                        f.setAttribute('allowfullscreen', 'true');
                        f.style.display = 'block';
                        box.appendChild(f);
                    }
                    if (!('IntersectionObserver' in window)) { loadMap(); return; }
                    var io = new IntersectionObserver(function (entries) {
                        if (entries[0].isIntersecting) { loadMap(); io.disconnect(); }
                    }, { rootMargin: '300px' });
                    io.observe(box);
                })();
                </script>
            </section>

            <section class="content-section">
                <h2>Условия самовывоза</h2>
                <p>
                    Самовывоз — это удобный способ получения заказа без ожидания доставки.
                    После подтверждения готовности заказа вы можете приехать в пункт выдачи
                    и забрать товар самостоятельно.
                </p>
                <p>
                    Перед визитом рекомендуем убедиться, что заказ полностью собран и готов к выдаче.
                    Это позволит избежать ожидания на месте.
                </p>
            </section>

            <section class="content-section">
                <h2>Адрес и режим работы</h2>

                <div class="pickup-info">
                    <p><strong>Адрес пункта самовывоза:</strong><br>
                        г. Москва, ул. Новгородская, д. 22
                    </p>
                    <a class="map-button" href="https://yandex.ru/maps/?um=constructor%3Afc2e623f23fd011579b421fde8a1b71561730592f9ebab57f7fd429163a3bc4f&amp;source=constructorStati" target="_blank" rel="noopener noreferrer">Посмотреть на Яндекс.Картах</a>
                    
                    <p><strong>Режим работы:</strong><br>
                        Ежедневно, с 10:00 до 20:00
                    </p>
                    <a class="map-button" href="https://wergrauf.ru/contacts" target="_blank" rel="noopener noreferrer">Наши контакты</a>
                </div>
            </section>


            <section class="content-section">
                <h2>Как проходит получение заказа</h2>
                <h3>Подготовка заказа</h3>
                <p>
                    После оформления заказа наши сотрудники подготавливают товар к выдаче,
                    проверяют комплектность и внешний вид продукции.
                </p>

                <h3>Получение на складе</h3>
                <p>
                    При посещении пункта самовывоза достаточно назвать номер заказа.
                    Товар выдается после проверки и подтверждения данных.
                </p>
            </section>

            <section class="content-section">
                <h2>Важная информация</h2>
                <p>
                    Пожалуйста, учитывайте режим работы пункта самовывоза при планировании визита.
                    Заказы выдаются ежедневно с 10:00 до 20:00.
                </p>
                <p>
                    Если у вас есть вопросы по получению заказа или условиям самовывоза,
                    вы всегда можете уточнить информацию у наших специалистов заранее.
                </p>
            </section>

        </main>

    	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/foot.html'); ?>
    </div>
</body>
</html>