<?php
/* admin/instructions.php — руководство по работе с панелью управления.
   Печать в PDF — средствами браузера, чтобы не тянуть в проект PDF-библиотеку. */

session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

if (empty($_SESSION['admin_logged_in'])) {
	header('Location: /admin/');
	exit;
}

/* Тарифы доставки показываем актуальные, чтобы инструкция не расходилась с сайтом */
require_once $_SERVER['DOCUMENT_ROOT'] . '/cart/tariffs.php';

function ih(string $s): string {
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Инструкция — WERGRAUF Admin</title>
	<style>
		body { font-family: 'Roboto', Arial, sans-serif; background: #f5f5f5; color: #232528; margin: 0; font-size: 14px; line-height: 1.65; }
		.admin-wrap { max-width: 900px; margin: 0 auto; padding: 24px; }

		h1 { font-size: 26px; font-weight: 600; margin: 0 0 6px; }
		h2 { font-size: 19px; font-weight: 600; margin: 0 0 14px; padding-bottom: 10px; border-bottom: 1px solid #e5e5e5; }
		h3 { font-size: 15px; font-weight: 600; margin: 20px 0 8px; }
		p  { margin: 0 0 12px; }
		ul, ol { margin: 0 0 12px; padding-left: 22px; }
		li { margin-bottom: 6px; }
		code { background: #f0f1f4; border-radius: 5px; padding: 1px 6px; font-size: 13px; font-family: ui-monospace, Menlo, Consolas, monospace; }

		.doc-card { background: #fff; border-radius: 16px; padding: 26px 28px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
		.muted { color: #8a8f9a; }
		.lead { font-size: 15px; color: #5c6067; margin-bottom: 22px; }

		/* Содержание */
		.toc { columns: 2; column-gap: 28px; }
		.toc a { color: #385081; text-decoration: none; display: block; padding: 3px 0; break-inside: avoid; }
		.toc a:hover { text-decoration: underline; }
		@media (max-width: 640px) { .toc { columns: 1; } }

		/* Выноски */
		.note { border-left: 3px solid #385081; background: #f5f8fd; border-radius: 0 10px 10px 0; padding: 12px 16px; margin: 0 0 14px; }
		.warn { border-left: 3px solid #e0a800; background: #fffaf0; border-radius: 0 10px 10px 0; padding: 12px 16px; margin: 0 0 14px; }
		.note strong, .warn strong { display: block; margin-bottom: 3px; }

		/* Шаги */
		.steps { counter-reset: step; list-style: none; padding-left: 0; }
		.steps li { counter-increment: step; position: relative; padding-left: 32px; margin-bottom: 9px; }
		.steps li::before {
			content: counter(step); position: absolute; left: 0; top: 1px;
			width: 21px; height: 21px; border-radius: 50%; background: #385081; color: #fff;
			font-size: 12px; font-weight: 600; display: flex; align-items: center; justify-content: center;
		}

		table.doc { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 13.5px; }
		table.doc th, table.doc td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #eceef1; vertical-align: top; }
		table.doc th { color: #6b7280; font-weight: 600; background: #fafbfc; }

		.btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 18px; border-radius: 10px; border: none; font-size: 14px; font-weight: 500; font-family: inherit; cursor: pointer; background: #232528; color: #fff; }
		.btn:hover { background: #36393e; }

		.doc-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; flex-wrap: wrap; margin-bottom: 20px; }

		/* Топбар и навигация — как на остальных страницах админки */
		.admin-topbar { background: #4a4f59; color: #fff; padding: 0 24px; height: 52px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
		.admin-topbar__brand { font-weight: 700; font-size: 15px; letter-spacing: .04em; }
		.admin-topbar__brand span { font-weight: 400; opacity: .6; font-size: 12px; margin-left: 8px; }
		.admin-topbar__right a { color: rgba(255,255,255,.7); text-decoration: none; font-size: 13px; }
		.admin-topbar__right a:hover { color: #fff; }
		.admin-nav { background: #fff; border-bottom: 1px solid #e2e4e9; padding: 0 24px; display: flex; gap: 4px; position: sticky; top: 52px; z-index: 99; overflow-x: auto; }
		.admin-nav__item { display: inline-flex; align-items: center; gap: 6px; padding: 10px 14px; font-size: 13px; font-weight: 500; color: #8a8f9a; text-decoration: none; border-bottom: 2px solid transparent; white-space: nowrap; }
		.admin-nav__item:hover { color: #36393e; }
		.admin-nav__item--active { color: #385081; border-bottom-color: #385081; }

		/* --- Печать / сохранение в PDF --- */
		@media print {
			@page { margin: 14mm 12mm; }
			body { background: #fff; font-size: 11pt; line-height: 1.5; }
			.admin-topbar, .admin-nav, .no-print { display: none !important; }
			.admin-wrap { max-width: none; padding: 0; }
			/* Разделы не запрещаем разрывать: иначе внизу страниц остаются
			   большие пустые поля. Бережём только заголовки и цельные блоки. */
			.doc-card { box-shadow: none; border: none; border-radius: 0; padding: 0; margin: 0 0 16px; }
			h2, h3 { break-after: avoid; break-inside: avoid; }
			p, li { orphans: 2; widows: 2; }
			.note, .warn, .steps, table.doc { break-inside: avoid; }
			a { color: #000; text-decoration: none; }
			.print-only { display: block !important; }
		}
		.print-only { display: none; }
	</style>
</head>
<body>
<div class="admin-topbar">
	<div class="admin-topbar__brand">WERGRAUF <span>Панель управления</span></div>
	<div class="admin-topbar__right"><a href="/admin/?logout">Выйти</a></div>
</div>

<nav class="admin-nav">
	<a class="admin-nav__item" href="/admin/">🗂 Дашборд</a>
	<a class="admin-nav__item" href="/admin/home_edit.php">🏠 Главная страница</a>
	<a class="admin-nav__item" href="/admin/collections.php">⭐ Подборки</a>
	<a class="admin-nav__item" href="/admin/log.php">📋 Лог синхронизаций</a>
	<a class="admin-nav__item" href="/admin/reviews.php">💬 Отзывы</a>
	<a class="admin-nav__item" href="/admin/subscribers.php">✉️ Подписчики</a>
	<a class="admin-nav__item" href="/admin/product_instructions.php">📄 Инструкции к товарам</a>
	<a class="admin-nav__item admin-nav__item--active" href="/admin/instructions.php">📖 Инструкция</a>
</nav>

<div class="admin-wrap">

	<div class="doc-card">
		<div class="doc-head">
			<div>
				<h1>Инструкция по работе с панелью управления</h1>
				<p class="muted" style="margin:0">Интернет-магазин WERGRAUF · обновлено <?= date('d.m.Y') ?></p>
			</div>
			<button class="btn no-print" type="button" onclick="window.print()">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true">
					<path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					<path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
				</svg>
				Скачать PDF
			</button>
		</div>
		<p class="lead" style="margin-bottom:0">
			Здесь описано всё, что можно менять на сайте самостоятельно: товары, главная страница,
			подборки «Готовые решения» и «Распродажа», отзывы и подписчики.
		</p>
		<p class="muted no-print" style="margin:14px 0 0; font-size:13px">
			Кнопка «Скачать PDF» открывает окно печати браузера — в списке принтеров выберите
			<strong>«Сохранить как PDF»</strong> и нажмите «Сохранить».
		</p>
	</div>

	<div class="doc-card">
		<h2>Содержание</h2>
		<div class="toc">
			<a href="#login">1. Вход и смена пароля</a>
			<a href="#sync">2. Синхронизация с Google Таблицами</a>
			<a href="#catalog">3. Каталог: список товаров</a>
			<a href="#product">4. Карточка товара</a>
			<a href="#newproduct">5. Товар вручную, без таблицы</a>
			<a href="#home">6. Главная страница</a>
			<a href="#collections">7. Подборки: решения и распродажа</a>
			<a href="#reviews">8. Отзывы покупателей</a>
			<a href="#subscribers">9. Подписчики</a>
			<a href="#log">10. Лог синхронизаций</a>
			<a href="#delivery">11. Условия доставки</a>
			<a href="#product-instructions">12. Инструкции к товарам</a>
			<a href="#faq">13. Частые вопросы</a>
		</div>
	</div>

	<div class="doc-card" id="login">
		<h2>1. Вход и смена пароля</h2>
		<p>Панель управления открывается по адресу <code>wergrauf.ru/admin/</code>. Логин и пароль выдаются отдельно.</p>
		<h3>Сменить пароль</h3>
		<ol class="steps">
			<li>Откройте <strong>Дашборд</strong> и найдите блок «Безопасность».</li>
			<li>Введите текущий пароль, затем дважды новый.</li>
			<li>Нажмите «Сохранить пароль».</li>
		</ol>
		<div class="note">
			<strong>Требования к паролю</strong>
			Не короче 6 символов. Новый пароль и подтверждение должны совпадать, иначе смена не пройдёт.
		</div>
		<p>Кнопка «Выйти» — в правом верхнем углу. Сессия завершается и при закрытии браузера.</p>
	</div>

	<div class="doc-card" id="sync">
		<h2>2. Синхронизация с Google Таблицами</h2>
		<div class="warn">
			<strong>Сейчас синхронизация отключена</strong>
			Каталог ведётся прямо в админке: товары, цены, фото и характеристики правятся в карточках
			(разделы 3–5), остатки приходят со склада Stock Hub автоматически. Кнопок синхронизации
			на дашборде нет. Если таблицу понадобится вернуть — попросите разработчика включить её
			(одна настройка). Ниже — как это работало.
		</div>
		<p>
			Ассортимент ведётся в Google Таблице: отдельный лист на каждую категорию. Сайт не читает
			таблицу напрямую — данные переносятся по кнопке. <strong>Пока синхронизация не запущена,
			правки в таблице на сайте не видны.</strong>
		</p>
		<h3>Как обновить товары</h3>
		<ol class="steps">
			<li>Внесите правки в Google Таблицу и дождитесь автосохранения.</li>
			<li>Откройте <strong>Дашборд</strong>.</li>
			<li>Нажмите «Синхронизировать все» — или кнопку у конкретной категории, если меняли только её.</li>
			<li>Дождитесь отчёта: сколько товаров добавлено, обновлено, пропущено.</li>
		</ol>
		<p>При синхронизации фотографии товаров скачиваются на сервер, сжимаются и конвертируются в WebP. Поэтому первая синхронизация новой категории идёт дольше обычной.</p>
		<div class="warn">
			<strong>Не удаляйте столбцы и не переименовывайте листы</strong>
			Скрипт ищет данные по названиям листов и колонок. Если лист переименовать, его товары
			перестанут загружаться. Строки добавлять и удалять можно свободно.
		</div>
	</div>

	<div class="doc-card" id="catalog">
		<h2>3. Каталог: список товаров</h2>
		<p>С Дашборда по названию категории открывается список её товаров. Здесь можно найти товар, скрыть его с сайта, изменить порядок или удалить.</p>
		<table class="doc">
			<tr><th>Действие</th><th>Что происходит</th></tr>
			<tr><td>Поиск</td><td>Фильтрует список по названию или артикулу.</td></tr>
			<tr><td>Скрыть / Показать</td><td>Скрытый товар пропадает из каталога и поиска, но остаётся в данных. Его можно вернуть в любой момент.</td></tr>
			<tr><td>Порядок</td><td>Задаёт, в каком порядке товары идут в категории. После перетаскивания нажмите «Сохранить порядок».</td></tr>
			<tr><td>Удалить</td><td>Убирает товар из данных сайта. Если товар есть в таблице, ближайшая синхронизация вернёт его обратно.</td></tr>
			<tr><td>Массовые действия</td><td>Отметьте несколько товаров галочками и примените «скрыть», «показать» или «удалить» сразу ко всем.</td></tr>
		</table>
		<div class="note">
			<strong>Чтобы убрать товар навсегда</strong>
			Удалите строку из Google Таблицы и запустите синхронизацию. Удаление только в админке —
			временная мера: товар вернётся при следующем обновлении из таблицы.
		</div>
	</div>

	<div class="doc-card" id="product">
		<h2>4. Карточка товара</h2>
		<p>Открывается из списка категории. Здесь правятся название, цены, описание, фотографии и данные для поисковиков.</p>
		<table class="doc">
			<tr><th>Поле</th><th>Зачем</th></tr>
			<tr><td>Название</td><td>Заголовок карточки и подпись в каталоге.</td></tr>
			<tr><td>Цена</td><td>Цена, по которой товар продаётся.</td></tr>
			<tr><td>Старая цена</td><td>Зачёркнутая цена рядом. Если она больше текущей, на фото автоматически появляется процент скидки.</td></tr>
			<tr><td>Описание</td><td>Текст на странице товара.</td></tr>
			<tr><td>Фото и галерея</td><td>Главное изображение и дополнительные снимки.</td></tr>
			<tr><td>Промокод и скидка</td><td>Код, который покупатель вводит в корзине, и процент скидки по нему.</td></tr>
			<tr><td>Title и Description</td><td>Заголовок и описание для Яндекса и Google. Если не заполнять, подставляются автоматические.</td></tr>
			<tr><td>Адрес страницы (slug)</td><td>Часть ссылки на товар.</td></tr>
		</table>
		<div class="warn">
			<strong>Осторожно с адресом страницы</strong>
			Если поменять slug у товара, который уже проиндексирован, старая ссылка перестанет работать —
			покупатели из поиска и рекламы попадут на страницу «не найдено». Меняйте только у новых товаров.
		</div>
		<h3>Правки и синхронизация</h3>
		<p>
			Всё, что вы меняете в карточке, сохраняется поверх данных из таблицы и <strong>переживает
			синхронизацию</strong>: обновление из Google Таблицы не затрёт ваши правки. Чтобы вернуть
			товар к тому, что в таблице, нажмите «Сбросить правки» в карточке.
		</p>
	</div>

	<div class="doc-card" id="newproduct">
		<h2>5. Товар вручную, без таблицы</h2>
		<p>Если товара нет в Google Таблице, его можно завести прямо в админке — кнопка добавления в списке категории.</p>
		<p>Обязательно заполните артикул, название, цену и остаток. Артикул должен быть уникальным: по нему товар связывается с корзиной, заказами и подборками.</p>
		<div class="note">
			<strong>Когда это нужно</strong>
			Для разовых позиций и товаров под заказ. Постоянный ассортимент удобнее вести в таблице —
			тогда цены и остатки обновляются сами.
		</div>
	</div>

	<div class="doc-card" id="home">
		<h2>6. Главная страница</h2>
		<p>Раздел <strong>«Главная страница»</strong> управляет тремя блоками главной.</p>

		<h3>Лидер продаж</h3>
		<p>Крупный блок с фотографией и текстом. Меняются заголовок, текст и изображение. Абзацы разделяйте пустой строкой — на сайте они станут отдельными абзацами.</p>
		<div class="note">
			<strong>Фотография готовится автоматически</strong>
			Загружайте одно изображение в любом качестве — система сама сделает три версии
			(для компьютера, планшета и телефона) и переведёт их в WebP. Ничего обрезать и сжимать заранее не нужно.
		</div>

		<h3>Популярные товары</h3>
		<p>Карусель под первым экраном. Товары выбираются из выпадающего списка по артикулу, максимум 10. Порядок в списке — порядок в карусели.</p>

		<h3>Акции</h3>
		<p>Четыре плитки внизу главной. У каждой меняются заголовок, текст и ссылка. Картинки плиток заменяются загрузкой файлов по FTP в папку <code>/images/offers/</code>.</p>
	</div>

	<div class="doc-card" id="collections">
		<h2>7. Подборки: «Готовые решения» и «Распродажа»</h2>
		<p>
			Раздел <strong>«Подборки»</strong> наполняет две отдельные страницы сайта:
			<code>/solutions/</code> и <code>/sale/</code>. Они устроены как обычные категории,
			но товары в них вы выбираете вручную.
		</p>
		<p>
			Товары не создаются заново — вы отмечаете уже существующие карточки. Цена, наличие и фото
			продолжают подтягиваться из Google Таблицы, а сам товар остаётся в своей категории.
		</p>

		<h3>Как собрать подборку</h3>
		<ol class="steps">
			<li>Слева выберите категорию — появится список её товаров. Есть поиск по названию и артикулу.</li>
			<li>Нажмите «+» у нужного товара — он переедет в правый столбец.</li>
			<li>Стрелками ↑ ↓ расставьте товары в том порядке, в каком они должны идти на странице.</li>
			<li>Кнопка «✕» убирает товар из подборки.</li>
			<li>Нажмите «Сохранить подборку».</li>
		</ol>
		<p>Заголовок, короткое описание под ним и описание для поисковиков задаются тут же, над списком.</p>

		<h3>Цена по акции</h3>
		<p>
			У каждого товара в подборке есть поле цены. Оставите пустым — действует цена из каталога.
			Впишете число — товар в подборке продаётся по ней.
		</p>
		<p>
			Рядом с полем показывается процент скидки. Он считается <strong>от первоначальной цены товара</strong>
			(той, что зачёркнута в каталоге), а не от текущей — так скидка на распродаже выглядит честно
			и не оказывается меньше, чем в обычной категории.
		</p>
		<table class="doc">
			<tr><th>Что видно рядом с полем</th><th>Что это значит</th></tr>
			<tr><td>Серый процент</td><td>Поле пустое, действует обычная скидка из каталога.</td></tr>
			<tr><td>Зелёный процент</td><td>Акционная цена принята, на сайте будет этот процент.</td></tr>
			<tr><td>Красное «выше»</td><td>Введённая цена не ниже первоначальной. На сайте она игнорируется — проверьте, нет ли опечатки.</td></tr>
		</table>

		<h3>Товары не в наличии</h3>
		<p>
			В подборку можно добавить товар, которого сейчас нет на складе. На сайте он показывается
			с пометкой «Нет в наличии», приглушённым фото и без кнопки «Купить» — заказать его нельзя.
			Как только остаток появится в таблице и пройдёт синхронизация, кнопка включится сама.
		</p>
		<div class="note">
			<strong>Скрытые товары в подборки не попадают</strong>
			Если товар скрыт через каталог, он не покажется и в подборке, даже если добавлен в неё.
			Сначала верните его кнопкой «Показать».
		</div>
	</div>

	<div class="doc-card" id="reviews">
		<h2>8. Отзывы покупателей</h2>
		<p>Отзывы с сайта не публикуются сразу — они ждут проверки в разделе <strong>«Отзывы»</strong>. Число на вкладке показывает, сколько отзывов ждёт модерации.</p>
		<table class="doc">
			<tr><th>Действие</th><th>Что происходит</th></tr>
			<tr><td>Опубликовать</td><td>Отзыв появляется на сайте.</td></tr>
			<tr><td>Снять с публикации</td><td>Отзыв убирается с сайта, но остаётся в админке.</td></tr>
			<tr><td>Редактировать</td><td>Можно поправить имя, оценку, дату и текст — например, убрать опечатку или лишние контакты.</td></tr>
			<tr><td>Удалить фото</td><td>Убирает отдельный снимок из отзыва, сам отзыв остаётся.</td></tr>
			<tr><td>Удалить</td><td>Удаляет отзыв полностью. Отменить нельзя.</td></tr>
		</table>
	</div>

	<div class="doc-card" id="subscribers">
		<h2>9. Подписчики</h2>
		<p>Адреса из формы «Получайте новинки первыми» в подвале сайта собираются в разделе <strong>«Подписчики»</strong>: почта и дата подписки. Список можно скопировать в рассылочный сервис.</p>
	</div>

	<div class="doc-card" id="log">
		<h2>10. Лог синхронизаций</h2>
		<p>
			Раздел <strong>«Лог синхронизаций»</strong> хранит историю обновлений из таблицы: когда запускались,
			по каким категориям и с каким результатом. Сюда стоит заглянуть, если товар не появился на сайте
			или цена осталась старой — в логе будет видно, дошла ли синхронизация до этой категории.
		</p>
	</div>

	<div class="doc-card" id="delivery">
		<h2>11. Условия доставки</h2>
		<p>Действующие условия, которые сайт показывает в корзине, и при оформлении заказа:</p>
		<table class="doc">
			<tr><th>Способ</th><th>Стоимость</th></tr>
			<tr><td>Внутри МКАД, заказ от <?= number_format(DELIVERY_FREE_FROM, 0, '.', ' ') ?> ₽</td><td>Бесплатно</td></tr>
			<tr><td>Внутри МКАД, заказ меньше</td><td><?= number_format(DELIVERY_MKAD_COST, 0, '.', ' ') ?> ₽</td></tr>
			<tr><td>За МКАД</td><td><?= number_format(DELIVERY_OUTSIDE_BASE, 0, '.', ' ') ?> ₽ + <?= (int)DELIVERY_PER_KM ?> ₽ за километр от МКАД</td></tr>
			<tr><td>Самовывоз, <?= ih(PICKUP_ADDRESS) ?></td><td>Бесплатно (<?= ih(PICKUP_HOURS) ?>)</td></tr>
		</table>
		<p>
			При оформлении покупатель выбирает доставку или самовывоз и указывает адрес. Адрес приходит
			в Telegram и виден на странице заказа.
		</p>
		<div class="warn">
			<strong>Эти цифры меняются не в админке</strong>
			Они заданы в файле <code>/cart/tariffs.php</code> на сервере. Правка там автоматически меняет
			суммы на странице доставки, в корзине и при оформлении. Обратитесь к разработчику —
			это правка одной строки.
		</div>
		<p class="muted">
			За МКАД точная сумма заранее не считается: километраж зависит от адреса. Покупатель видит
			«от <?= number_format(DELIVERY_OUTSIDE_BASE, 0, '.', ' ') ?> ₽» и предупреждение, что менеджер
			назовёт итог при подтверждении заказа. В Telegram такой заказ приходит с пометкой,
			что доставку нужно досчитать вручную.
		</p>
	</div>

	<div class="doc-card" id="product-instructions">
		<h2>12. Инструкции к товарам</h2>
		<p>
			На странице <a href="/instructions/" target="_blank" rel="noopener">«Инструкции»</a> у каждой категории своя карточка.
			Файлы для них загружаются в разделе <strong>«Инструкции к товарам»</strong>: выберите файл в карточке категории
			и нажмите «Загрузить». Пока файла нет, на сайте у категории написано «Скоро появится».
		</p>
		<ul>
			<li>Подходят <strong>PDF</strong> (на сайте откроется в новой вкладке), <strong>DOC</strong> и <strong>DOCX</strong> (скачается). Размер — до 20 МБ.</li>
			<li>«Заменить» — загружает новый файл вместо старого, старый удаляется.</li>
			<li>«Удалить» — убирает инструкцию, на сайте снова будет «Скоро появится».</li>
		</ul>
		<p>Лучше всего — PDF: он одинаково открывается на телефоне и компьютере.</p>
	</div>

	<div class="doc-card" id="faq">
		<h2>13. Частые вопросы</h2>

		<h3>Поменял цену в таблице, а на сайте старая</h3>
		<p>Не запущена синхронизация. Откройте Дашборд и нажмите «Синхронизировать все».</p>

		<h3>Синхронизация прошла, но правки в карточке пропали</h3>
		<p>Наоборот: правки из админки синхронизация не затирает. Если нужно вернуть данные из таблицы — нажмите «Сбросить правки» в карточке товара.</p>

		<h3>Товар есть в таблице, но не виден на сайте</h3>
		<p>Три причины по частоте: нулевой остаток, товар скрыт в каталоге, синхронизация не запускалась. Проверьте в таком порядке.</p>

		<h3>Товар из подборки пропал со страницы</h3>
		<p>Скорее всего, его скрыли в каталоге — скрытые товары в подборках не показываются. Товары с нулевым остатком, наоборот, остаются с пометкой «Нет в наличии».</p>

		<h3>Ввёл цену по акции, а на сайте она не применилась</h3>
		<p>Цена не ниже первоначальной — в админке рядом с полем горит красное «выше». Введите сумму меньше зачёркнутой цены товара.</p>

		<h3>Нужно временно убрать товар с сайта</h3>
		<p>В списке категории нажмите «Скрыть». Товар исчезнет из каталога и поиска, данные сохранятся. Кнопка «Показать» вернёт его обратно.</p>

		<h3>Как поменять телефон, адрес или график работы</h3>
		<p>Это не редактируется через админку — обратитесь к разработчику. Контакты выводятся сразу в нескольких местах сайта и правятся вместе.</p>
	</div>

	<div class="doc-card print-only">
		<p class="muted" style="margin:0">
			Инструкция по панели управления WERGRAUF · wergrauf.ru/admin/ · <?= date('d.m.Y') ?>
		</p>
	</div>

</div>
</body>
</html>
