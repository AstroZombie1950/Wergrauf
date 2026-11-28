<?php
/* admin/collections.php — наполнение подборок «Готовые решения» и «Распродажа».
   Товары не заводятся заново: выбираются из существующих категорий по артикулу. */

session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/collections.php';

if (empty($_SESSION['admin_logged_in'])) {
	header('Location: /admin/');
	exit;
}

$collections = load_collections();
$success = '';
$error   = '';

/* ===== Сохранение ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$key = $_POST['collection'] ?? '';

	if (!isset($collections[$key])) {
		$error = 'Неизвестная подборка.';
	} else {
		$collections[$key]['heading']     = trim($_POST['heading']     ?? '');
		$collections[$key]['intro']       = trim($_POST['intro']       ?? '');
		$collections[$key]['description'] = trim($_POST['description'] ?? '');

		/* Дубли убираем: один товар в подборке — одна карточка */
		$articles = array_map('trim', (array)($_POST['articles'] ?? []));
		$articles = array_values(array_unique(array_filter($articles, fn($a) => $a !== '')));
		$collections[$key]['articles'] = $articles;

		/* Цены по акции. Пустое поле = цена из каталога, поэтому не сохраняем. */
		$prices = [];
		foreach ((array)($_POST['prices'] ?? []) as $article => $price) {
			$price   = (int)preg_replace('/\D/', '', (string)$price);
			$article = trim((string)$article);
			if ($price > 0 && in_array($article, $articles, true)) {
				$prices[$article] = $price;
			}
		}
		$collections[$key]['prices'] = $prices;

		if ($collections[$key]['heading'] === '') {
			$error = 'Заголовок не может быть пустым.';
		} elseif (save_collections($collections)) {
			$success = 'Подборка «' . $collections[$key]['title'] . '» сохранена: ' . count($articles) . ' товаров.';
		} else {
			$error = 'Не удалось записать data/collections.json. Проверьте права на папку /data/.';
		}
	}
}

/* ===== Все товары для выбора, сгруппированные по категориям ===== */
$catalog = [];   // section => [ [article, name, price, in_stock], ... ]
$by_article = []; // article => данные, чтобы показать уже выбранные
foreach (SECTION_URLS as $section => $url) {
	foreach (load_products($section) as $p) {
		$article = (string)($p['article'] ?? '');
		if ($article === '') continue;
		$row = [
			'article'   => $article,
			'name'      => (string)($p['name'] ?? ''),
			'price'     => (int)($p['price'] ?? 0),
			/* База для расчёта скидки — первоначальная цена товара */
			'base'      => max((int)($p['old_price'] ?? 0), (int)($p['price'] ?? 0)),
			'section'   => $section,
			'in_stock'  => (int)($p['stock'] ?? 0) > 0 && empty($p['hidden']),
		];
		$catalog[$section][] = $row;
		$by_article[$article] ??= $row;
	}
}

function ah(string $s): string {
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Подборки — WERGRAUF Admin</title>
	<style>
		body { font-family: 'Roboto', Arial, sans-serif; background: #f5f5f5; color: #232528; margin: 0; font-size: 14px; }
		.admin-wrap { max-width: 1100px; margin: 0 auto; padding: 24px; }
		h1 { font-size: 24px; font-weight: 600; margin: 0 0 8px; }
		h2 { font-size: 17px; font-weight: 600; margin: 0 0 4px; }
		.admin-card { background: #fff; border-radius: 16px; padding: 24px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
		.card-head { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding-bottom: 12px; border-bottom: 1px solid #e5e5e5; margin-bottom: 20px; }
		.card-head a { color: #385081; font-size: 13px; text-decoration: none; }
		.card-head a:hover { text-decoration: underline; }
		.muted { color: #8a8f9a; font-size: 13px; }

		label { display: block; font-size: 13px; font-weight: 500; color: #555; margin-bottom: 6px; }
		input[type=text], textarea, select {
			width: 100%; padding: 10px 14px; font-size: 14px; font-family: inherit;
			border: 1px solid #d1d5db; border-radius: 10px; outline: none;
			background: #fafafa; box-sizing: border-box; transition: border-color .2s;
		}
		input[type=text]:focus, textarea:focus, select:focus { border-color: #385081; background: #fff; }
		textarea { resize: vertical; min-height: 70px; line-height: 1.5; }
		.field-row { margin-bottom: 16px; }

		.btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 20px; border-radius: 10px; border: none; font-size: 14px; font-weight: 500; font-family: inherit; cursor: pointer; transition: background .2s; }
		.btn-primary { background: #232528; color: #fff; }
		.btn-primary:hover { background: #36393e; }
		.btn-secondary { background: #f3f4f6; color: #232528; }
		.btn-secondary:hover { background: #e5e7eb; }
		.btn-icon { background: #f3f4f6; border: none; border-radius: 8px; width: 30px; height: 30px; cursor: pointer; font-size: 14px; line-height: 1; color: #4a4f59; }
		.btn-icon:hover { background: #e5e7eb; }
		.btn-icon-danger:hover { background: #fee2e2; color: #b91c1c; }

		.msg-ok  { background: #d1fae5; color: #065f46; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
		.msg-err { background: #fee2e2; color: #b91c1c; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }

		/* Двухколоночный выбор: слева каталог, справа состав подборки */
		/* minmax(0,…) обязателен: иначе поля цены в правой колонке распирают её
		   и сплющивают каталог слева */
		.picker { display: grid; grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr); gap: 20px; align-items: start; }
		@media (max-width: 1000px) { .picker { grid-template-columns: minmax(0, 1fr); } }
		.picker__col { border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; }
		.picker__title { font-size: 13px; font-weight: 600; color: #6b7280; margin-bottom: 10px; }

		.picker__list { max-height: 340px; overflow-y: auto; border: 1px solid #eceef1; border-radius: 10px; }
		.picker__empty { padding: 20px 14px; color: #8a8f9a; text-align: center; }

		.item { display: flex; align-items: center; gap: 8px; padding: 9px 10px; border-bottom: 1px solid #f2f3f5; }
		.item:last-child { border-bottom: none; }
		.item__body { flex: 1; min-width: 0; }
		.item__name { font-size: 13px; line-height: 1.35; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.item__meta { font-size: 11.5px; color: #8a8f9a; margin-top: 2px; }
		.item__actions { display: flex; gap: 4px; flex-shrink: 0; }
		.item--picked { background: #f7fbf8; }
		.item--oos .item__name { color: #b91c1c; }

		/* Цена по акции */
		.item__price { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
		.item__price input {
			width: 84px; padding: 6px 8px; font-size: 13px; text-align: right;
			border: 1px solid #d1d5db; border-radius: 8px; background: #fff; box-sizing: border-box;
		}
		.item__price input:focus { border-color: #385081; outline: none; }
		.item__disc { font-size: 11.5px; font-weight: 600; min-width: 42px; }
		.item__disc--on  { color: #065f46; }
		.item__disc--off { color: #c2c6cc; }
		.item__disc--bad { color: #b91c1c; }
		@media (max-width: 560px) { .item { flex-wrap: wrap; } .item__price { width: 100%; justify-content: flex-end; } }

		.badge-oos { display: inline-block; background: #fee2e2; color: #b91c1c; border-radius: 5px; padding: 1px 6px; font-size: 10.5px; margin-left: 4px; }

		.admin-topbar { background: #4a4f59; color: #fff; padding: 0 24px; height: 52px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
		.admin-topbar__brand { font-weight: 700; font-size: 15px; letter-spacing: .04em; }
		.admin-topbar__brand span { font-weight: 400; opacity: .6; font-size: 12px; margin-left: 8px; }
		.admin-topbar__right a { color: rgba(255,255,255,.7); text-decoration: none; font-size: 13px; }
		.admin-topbar__right a:hover { color: #fff; }
		.admin-nav { background: #fff; border-bottom: 1px solid #e2e4e9; padding: 0 24px; display: flex; gap: 4px; position: sticky; top: 52px; z-index: 99; overflow-x: auto; }
		.admin-nav__item { display: inline-flex; align-items: center; gap: 6px; padding: 10px 14px; font-size: 13px; font-weight: 500; color: #8a8f9a; text-decoration: none; border-bottom: 2px solid transparent; white-space: nowrap; }
		.admin-nav__item:hover { color: #36393e; }
		.admin-nav__item--active { color: #385081; border-bottom-color: #385081; }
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
	<a class="admin-nav__item admin-nav__item--active" href="/admin/collections.php">⭐ Подборки</a>
	<a class="admin-nav__item" href="/admin/log.php">📋 Лог синхронизаций</a>
	<a class="admin-nav__item" href="/admin/product_instructions.php">📄 Инструкции к товарам</a>
	<a class="admin-nav__item" href="/admin/instructions.php">📖 Инструкция</a>
</nav>

<div class="admin-wrap">
	<h1>Подборки товаров</h1>
	<p class="muted" style="margin-top:0">
		Выбирайте карточки из существующих категорий — цена, наличие и фото подтягиваются автоматически
		при синхронизации. Товары не в наличии добавлять можно: на сайте они показываются
		с пометкой «Нет в наличии» и без кнопки покупки.
	</p>

	<?php if ($success): ?><div class="msg-ok"><?= ah($success) ?></div><?php endif ?>
	<?php if ($error):   ?><div class="msg-err"><?= ah($error) ?></div><?php endif ?>

	<?php foreach ($collections as $key => $c): ?>
	<div class="admin-card">
		<form method="POST" data-collection="<?= ah($key) ?>">
			<input type="hidden" name="collection" value="<?= ah($key) ?>">

			<div class="card-head">
				<div>
					<h2><?= ah($c['title']) ?></h2>
					<span class="muted">Товаров в подборке: <strong id="count-<?= ah($key) ?>"><?= count($c['articles']) ?></strong></span>
				</div>
				<a href="<?= ah($c['url']) ?>" target="_blank" rel="noopener">Открыть страницу <?= ah($c['url']) ?> ↗</a>
			</div>

			<div class="field-row">
				<label>Заголовок на странице</label>
				<input type="text" name="heading" value="<?= ah($c['heading']) ?>" required>
			</div>
			<div class="field-row">
				<label>Короткое описание под заголовком</label>
				<textarea name="intro"><?= ah($c['intro']) ?></textarea>
			</div>
			<div class="field-row">
				<label>Описание для поисковиков (meta description)</label>
				<textarea name="description"><?= ah($c['description']) ?></textarea>
			</div>

			<div class="picker">
				<div class="picker__col">
					<div class="picker__title">Каталог — выберите категорию</div>
					<div class="field-row">
						<select class="js-category">
							<option value="">— категория —</option>
							<?php foreach (SECTION_NAMES as $section => $name): ?>
								<option value="<?= ah($section) ?>"><?= ah($name) ?> (<?= count($catalog[$section] ?? []) ?>)</option>
							<?php endforeach ?>
						</select>
					</div>
					<div class="field-row">
						<input type="text" class="js-search" placeholder="Поиск по названию или артикулу">
					</div>
					<div class="picker__list js-catalog-list">
						<div class="picker__empty">Выберите категорию слева</div>
					</div>
				</div>

				<div class="picker__col">
					<div class="picker__title">
						В подборке — порядок как на странице.
						Цена по акции необязательна: пустое поле = цена из каталога.
					</div>
					<div class="picker__list js-picked-list">
						<?php if (!$c['articles']): ?>
							<div class="picker__empty">Пока пусто</div>
						<?php endif ?>
					</div>
				</div>
			</div>

			<div style="margin-top:20px">
				<button type="submit" class="btn btn-primary">Сохранить подборку</button>
			</div>
		</form>
	</div>
	<?php endforeach ?>
</div>

<script>
/* Весь каталог и текущий состав подборок — чтобы выбирать без перезагрузки страницы */
const CATALOG      = <?= json_encode($catalog, JSON_UNESCAPED_UNICODE) ?>;
const BY_ARTICLE   = <?= json_encode($by_article, JSON_UNESCAPED_UNICODE) ?>;
const SECTION_NAME = <?= json_encode(SECTION_NAMES, JSON_UNESCAPED_UNICODE) ?>;
const PICKED       = <?= json_encode(array_map(fn($c) => $c['articles'], $collections), JSON_UNESCAPED_UNICODE) ?>;
const PRICES       = <?= json_encode(array_map(fn($c) => (object)$c['prices'], $collections), JSON_UNESCAPED_UNICODE) ?>;

function esc(s) {
	return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function fmt(n) {
	return Number(n).toLocaleString('ru-RU') + ' ₽';
}

document.querySelectorAll('form[data-collection]').forEach(function (form) {
	const key        = form.dataset.collection;
	const catalogEl  = form.querySelector('.js-catalog-list');
	const pickedEl   = form.querySelector('.js-picked-list');
	const categoryEl = form.querySelector('.js-category');
	const searchEl   = form.querySelector('.js-search');
	const countEl    = document.getElementById('count-' + key);

	let picked = PICKED[key].slice();
	let prices = Object.assign({}, PRICES[key]);

	/* Скидка считается от первоначальной цены товара (base = old_price каталога) */
	function discountLabel(p, salePrice) {
		if (!p) return '<span class="item__disc"></span>';
		if (!salePrice) {
			const own = p.base > p.price ? Math.round((1 - p.price / p.base) * 100) : 0;
			return '<span class="item__disc item__disc--off" title="Скидка из каталога">'
				+ (own ? '−' + own + '%' : '—') + '</span>';
		}
		if (salePrice >= p.base) {
			return '<span class="item__disc item__disc--bad" title="Цена не ниже первоначальной ' + p.base + ' ₽ — скидка не применится">выше</span>';
		}
		return '<span class="item__disc item__disc--on" title="От первоначальной цены ' + p.base + ' ₽">'
			+ '−' + Math.round((1 - salePrice / p.base) * 100) + '%</span>';
	}

	/* --- Состав подборки --- */
	function renderPicked() {
		countEl.textContent = picked.length;

		if (!picked.length) {
			pickedEl.innerHTML = '<div class="picker__empty">Пока пусто</div>';
			return;
		}

		pickedEl.innerHTML = picked.map(function (article, i) {
			const p = BY_ARTICLE[article];
			/* Артикул мог исчезнуть из таблицы — показываем, чтобы можно было убрать */
			const name = p ? p.name : 'Товар не найден в каталоге';
			const meta = p
				? esc(SECTION_NAME[p.section] || p.section) + ' · арт. ' + esc(article) + ' · ' + fmt(p.base)
					+ (p.in_stock ? '' : '<span class="badge-oos">нет в наличии</span>')
				: 'арт. ' + esc(article) + ' — проверьте синхронизацию';
			const sale = prices[article] || '';

			return '<div class="item item--picked' + (p && !p.in_stock ? ' item--oos' : '') + '">'
				+ '<div class="item__body">'
					+ '<div class="item__name">' + esc(name) + '</div>'
					+ '<div class="item__meta">' + meta + '</div>'
				+ '</div>'
				+ '<div class="item__price">'
					+ discountLabel(p, Number(sale))
					+ '<input type="text" inputmode="numeric" name="prices[' + esc(article) + ']"'
						+ ' value="' + esc(sale) + '" data-price="' + esc(article) + '"'
						+ ' placeholder="' + (p ? p.price : '') + ' ₽" title="Цена по акции">'
				+ '</div>'
				+ '<div class="item__actions">'
					+ '<button type="button" class="btn-icon" data-move="' + i + '" data-dir="-1" title="Выше"' + (i === 0 ? ' disabled' : '') + '>↑</button>'
					+ '<button type="button" class="btn-icon" data-move="' + i + '" data-dir="1" title="Ниже"' + (i === picked.length - 1 ? ' disabled' : '') + '>↓</button>'
					+ '<button type="button" class="btn-icon btn-icon-danger" data-remove="' + esc(article) + '" title="Убрать">✕</button>'
				+ '</div>'
			+ '</div>';
		}).join('')
		/* Отправляем на сервер именно в этом порядке */
		+ picked.map(a => '<input type="hidden" name="articles[]" value="' + esc(a) + '">').join('');
	}

	/* --- Каталог --- */
	function renderCatalog() {
		const section = categoryEl.value;
		if (!section) {
			catalogEl.innerHTML = '<div class="picker__empty">Выберите категорию слева</div>';
			return;
		}

		const q = searchEl.value.trim().toLowerCase();
		const list = (CATALOG[section] || []).filter(function (p) {
			return !q || p.name.toLowerCase().includes(q) || p.article.toLowerCase().includes(q);
		});

		if (!list.length) {
			catalogEl.innerHTML = '<div class="picker__empty">Ничего не найдено</div>';
			return;
		}

		catalogEl.innerHTML = list.map(function (p) {
			const already = picked.includes(p.article);
			return '<div class="item' + (p.in_stock ? '' : ' item--oos') + '">'
				+ '<div class="item__body">'
					+ '<div class="item__name">' + esc(p.name) + (p.in_stock ? '' : '<span class="badge-oos">нет в наличии</span>') + '</div>'
					+ '<div class="item__meta">арт. ' + esc(p.article) + ' · ' + fmt(p.price) + '</div>'
				+ '</div>'
				+ '<div class="item__actions">'
					+ '<button type="button" class="btn-icon" data-add="' + esc(p.article) + '"'
						+ (already ? ' disabled title="Уже в подборке"' : ' title="Добавить"') + '>'
						+ (already ? '✓' : '+') + '</button>'
				+ '</div>'
			+ '</div>';
		}).join('');
	}

	form.addEventListener('click', function (e) {
		const add    = e.target.closest('[data-add]');
		const remove = e.target.closest('[data-remove]');
		const move   = e.target.closest('[data-move]');

		if (add) {
			const a = add.dataset.add;
			if (!picked.includes(a)) picked.push(a);
			renderPicked();
			renderCatalog();
		} else if (remove) {
			const a = remove.dataset.remove;
			picked = picked.filter(x => x !== a);
			delete prices[a];   // цена без товара не нужна
			renderPicked();
			renderCatalog();
		} else if (move) {
			const i = Number(move.dataset.move);
			const j = i + Number(move.dataset.dir);
			if (j >= 0 && j < picked.length) {
				[picked[i], picked[j]] = [picked[j], picked[i]];
				renderPicked();
			}
		}
	});

	categoryEl.addEventListener('change', renderCatalog);
	searchEl.addEventListener('input', renderCatalog);

	/* Цена: пересчитываем процент на месте, полный ререндер сбросил бы курсор */
	pickedEl.addEventListener('input', function (e) {
		const input = e.target.closest('[data-price]');
		if (!input) return;

		const digits = input.value.replace(/\D/g, '');
		if (digits !== input.value) input.value = digits;

		const article = input.dataset.price;
		if (digits) {
			prices[article] = Number(digits);
		} else {
			delete prices[article];
		}

		const label = input.parentNode.querySelector('.item__disc');
		if (label) {
			label.outerHTML = discountLabel(BY_ARTICLE[article], Number(digits));
		}
	});

	renderPicked();
});
</script>
</body>
</html>
