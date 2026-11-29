<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Инструкции по установке смесителей и душевых систем | WERGRAUF</title>
    <meta name="description" content="Инструкции по установке, эксплуатации и уходу за сантехникой WERGRAUF. Смесители, душевые системы, комплектующие.">
	<meta name="robots" content="index, follow">
	<meta property="og:type" content="website">
	<meta property="og:title" content="Инструкции по установке и эксплуатации | WERGRAUF">
	<meta property="og:description" content="Инструкции по установке, эксплуатации и уходу за сантехникой WERGRAUF.">
	<meta property="og:url" content="https://wergrauf.ru/instructions/">
	<meta property="og:image" content="https://wergrauf.ru/images/og-wergrauf.jpg">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
	<?php include $_SERVER['DOCUMENT_ROOT'] . '/source_include/head_meta.php'; ?>
	<link rel="canonical" href="https://wergrauf.ru/instructions/">
    <link rel="stylesheet" type="text/css" href="/source_css/wg.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/wg.css') ?>" media="all">
    <link rel="stylesheet" type="text/css" href="/source_css/second.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/second.css') ?>" media="all">
</head>

<body class="cms-index-index cms-home chrome undefined header-fixed carrotquest-message-noscroll">
    <div class="page-wrapper">
    	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/head.html'); ?>

        <main class="container container_instructions">
            <section class="page-title">
                <h1>Инструкции</h1>
                <p>
                    Подробные инструкции по установке, эксплуатации и уходу за сантехнической продукцией.
                    Здесь вы найдёте документы для смесителей, душевых систем и комплектующих.
                </p>
            </section>
            <?php
            /* Карточки категорий; файл инструкции загружают в админке («Инструкции к товарам») */
            require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/product_instructions.php';
            ?>
            <section class="instructions-grid">
                <?php foreach (PI_CATEGORIES as $pi_key => $pi_cat):
                    $pi_file = pi_get($pi_key);
                    $pi_inline = $pi_file && !empty(PI_TYPES[$pi_file['ext']]['inline']); ?>
                <article class="instruction-card">
                    <div>
                        <h2><?= htmlspecialchars($pi_cat['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars($pi_cat['text'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="instruction-meta">
                        <?php if ($pi_file): ?>
                        <span class="instruction-type"><?= strtoupper($pi_file['ext']) ?> · <?= pi_size((int)$pi_file['size']) ?></span>
                        <a href="/instructions/file.php?c=<?= $pi_key ?>" class="instruction-link"<?= $pi_inline ? ' target="_blank" rel="noopener"' : ' download' ?>><?= $pi_inline ? 'Открыть' : 'Скачать' ?></a>
                        <?php else: ?>
                        <span class="instruction-type">PDF</span>
                        <span class="instruction-soon">Скоро появится</span>
                        <?php endif ?>
                    </div>
                </article>
                <?php endforeach ?>
            </section>
            <section class="seo-text">
                <h2>Инструкции по сантехнике WERGRAUF</h2>
                <p>
                    В этом разделе собраны официальные инструкции для сантехнической продукции WERGRAUF.
                    Документы помогут правильно установить изделия, избежать ошибок при монтаже
                    и продлить срок службы оборудования.
                </p>
                <p>
                    Рекомендуем строго соблюдать указания производителя и использовать инструкции
                    при первичной установке и техническом обслуживании.
                </p>
            </section>
        </main>

    	<?php include($_SERVER['DOCUMENT_ROOT'].'/source_include/foot.html'); ?>
    </div>
</body>
</html>