<?php
/* admin/index.php — авторизация и дашборд */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/sync.php';
require_once __DIR__ . '/../source_include/redirect_password.php';

session_start();

// --- Выход ---
if (isset($_GET['logout'])) {
	$_SESSION = [];
	session_destroy();
	header('Location: /admin/');
	exit;
}

// --- Авторизация ---
$auth_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
	$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
	if (admin_login_blocked($ip)) {
		$auth_error = 'Слишком много неудачных попыток. Попробуйте через 15 минут.';
	} elseif (check_credentials((string)$_POST['login'], (string)($_POST['password'] ?? ''))) {
		admin_login_reset($ip);
		session_regenerate_id(true);
		$_SESSION['admin_logged_in'] = true;
		header('Location: /admin/');
		exit;
	} else {
		admin_login_failed($ip);
		$auth_error = 'Неверный логин или пароль';
	}
}

$is_logged_in = !empty($_SESSION['admin_logged_in']);

// --- Смена логина и/или пароля ---
$pw_success = '';
$pw_error   = '';
if ($is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
	$creds     = load_credentials();
	$cur       = (string)($_POST['current_password'] ?? '');
	$new_login = trim((string)($_POST['new_login'] ?? ''));
	$new       = (string)($_POST['new_password']     ?? '');
	$confirm   = (string)($_POST['confirm_password'] ?? '');
	$old_login = (string)($creds['login'] ?? '');

	if (!verify_admin_password($creds, $cur)) {
		$pw_error = 'Текущий пароль неверный';
	} elseif (!preg_match('/^[A-Za-z0-9._@-]{3,64}$/', $new_login)) {
		$pw_error = 'Логин: 3–64 символа — латинские буквы, цифры и . _ - @';
	} elseif ($new !== '' && mb_strlen($new, 'UTF-8') < 6) {
		$pw_error = 'Новый пароль должен быть не короче 6 символов';
	} elseif ($new !== $confirm) {
		$pw_error = 'Пароли не совпадают';
	} elseif ($new === '' && $new_login === $old_login) {
		$pw_error = 'Ничего не изменено: укажите новый логин или новый пароль';
	} else {
		// Пароль не меняется — сохраняем прежний хеш (или хешируем текущий, если был старый открытый формат)
		$hash = $new !== '' ? password_hash($new, PASSWORD_DEFAULT)
			: ($creds['password_hash'] ?? password_hash($cur, PASSWORD_DEFAULT));
		if (save_credentials_hash($new_login, $hash)) {
			session_regenerate_id(true);
			$parts = [];
			if ($new_login !== $old_login) $parts[] = 'логин изменён на «' . $new_login . '»';
			if ($new !== '')               $parts[] = 'пароль изменён';
			$pw_success = 'Сохранено: ' . implode(', ', $parts);
		} else {
			$pw_error = 'Не удалось сохранить. Проверьте права на запись в /data/';
		}
	}
}
$current_login = (string)(load_credentials()['login'] ?? '');

// --- Пароль страниц /redirect/wayN/edit/ ---
$rp_success = '';
$rp_error   = '';
if ($is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_redirect_password'])) {
	$new     = (string)($_POST['redirect_new_password']     ?? '');
	$confirm = (string)($_POST['redirect_confirm_password'] ?? '');
	if (!verify_admin_password(load_credentials(), (string)($_POST['redirect_admin_password'] ?? ''))) {
		$rp_error = 'Пароль админки неверный';
	} elseif (mb_strlen($new, 'UTF-8') < 6) {
		$rp_error = 'Пароль для /redirect должен быть не короче 6 символов';
	} elseif ($new !== $confirm) {
		$rp_error = 'Пароли не совпадают';
	} elseif (redirect_password_save($new)) {
		$rp_success = 'Пароль страниц /redirect изменён';
	} else {
		$rp_error = 'Не удалось сохранить. Проверьте права на запись в /data/';
	}
}

// --- Синхронизация ---
$sync_results = null;
if ($is_logged_in && SHEETS_SYNC_ENABLED && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['sync_all'])) {
		$sync_results = sync_all();
	} elseif (isset($_POST['sync_section'], $_POST['section'])) {
		$section    = $_POST['section'];
		$sheet_name = array_search($section, SHEET_MAP);
		if ($sheet_name !== false) {
			$r = sync_sheet($sheet_name, $section);
			write_sync_log([$section => $r]);
			$sync_results = [$section => $r];
		}
	}
}

// --- Статистика ---
$stats = [];
if ($is_logged_in) {
	foreach (SHEET_MAP as $section) {
		$stats[$section] = section_stats($section);
	}
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Админка — WERGRAUF</title>
	<style>
		*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

		:root {
			--bg:        #f4f5f7;
			--surface:   #ffffff;
			--border:    #e2e4e9;
			--text:      #36393e;
			--muted:     #8a8f9a;
			--accent:    #4a4f59;
			--accent-h:  #385081;
			--danger:    #c82a20;
			--success:   #2e7d32;
			--warning-bg:#fff8e1;
			--warning-bd:#f0c030;
			--radius:    10px;
			--shadow:    0 1px 4px rgba(0,0,0,.08);
		}

		body { font-family: "Roboto", Arial, sans-serif; font-size: 14px; background: var(--bg); color: var(--text); min-height: 100vh; }

		/* --- Логин --- */
		.login-wrap { display: flex; align-items: center; justify-content: center; min-height: 100vh; }
		.login-box { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 40px; width: 100%; max-width: 360px; box-shadow: var(--shadow); }
		.login-logo { font-size: 18px; font-weight: 700; letter-spacing: .04em; color: var(--accent); margin-bottom: 24px; text-align: center; }
		.login-logo span { color: var(--muted); font-weight: 400; font-size: 12px; display: block; margin-top: 2px; }

		/* --- Топбар --- */
		.topbar { background: var(--accent); color: #fff; padding: 0 24px; height: 52px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
		.topbar__brand { font-weight: 700; font-size: 15px; letter-spacing: .04em; }
		.topbar__brand span { font-weight: 400; opacity: .6; font-size: 12px; margin-left: 8px; }
		.topbar__right { display: flex; align-items: center; gap: 16px; }
		.topbar__link { color: rgba(255,255,255,.7); text-decoration: none; font-size: 13px; }
		.topbar__link:hover { color: #fff; }

		/* --- Навигация --- */
		.admin-nav { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 24px; display: flex; gap: 4px; position: sticky; top: 52px; z-index: 99; }
		.admin-nav__item { display: inline-flex; align-items: center; gap: 6px; padding: 10px 14px; font-size: 13px; font-weight: 500; color: var(--muted); text-decoration: none; border-bottom: 2px solid transparent; transition: color .2s, border-color .2s; white-space: nowrap; }
		.admin-nav__item:hover { color: var(--text); }
		.admin-nav__item--active { color: var(--accent-h); border-bottom-color: var(--accent-h); }

		/* --- Контент --- */
		.page { max-width: 1100px; margin: 0 auto; padding: 28px 24px; }
		.page-title { font-size: 20px; font-weight: 600; margin-bottom: 24px; }

		/* --- Грид разделов --- */
		.sections-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; margin-bottom: 32px; }

		.section-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 20px; box-shadow: var(--shadow); }
		.section-card__head { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px; }
		.section-card__name { font-weight: 600; font-size: 15px; line-height: 1.3; }
		.section-card__sync-time { font-size: 11px; color: var(--muted); text-align: right; flex-shrink: 0; margin-left: 8px; }
		.section-card__counts { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
		.count-chip { font-size: 12px; padding: 3px 8px; border-radius: 6px; background: var(--bg); color: var(--text); }
		.count-chip--overrides { background: #fff3e0; color: #e65100; }
		.count-chip--hidden { background: #fce4ec; color: #c62828; }
		.section-card__actions { display: flex; gap: 8px; flex-wrap: wrap; }

		/* --- Кнопки --- */
		.btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; border: none; font-family: inherit; font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none; transition: background .2s, color .2s; white-space: nowrap; }
		.btn--primary { background: var(--accent); color: #fff; }
		.btn--primary:hover { background: var(--accent-h); }
		.btn--outline { background: transparent; color: var(--accent); border: 1px solid var(--border); }
		.btn--outline:hover { background: var(--bg); }
		.btn--danger { background: var(--danger); color: #fff; }
		.btn--danger:hover { background: #a32219; }
		.btn--sm { padding: 5px 10px; font-size: 12px; }
		.btn--full { width: 100%; justify-content: center; }

		/* --- Sync bar --- */
		.sync-all-bar { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 28px; box-shadow: var(--shadow); }
		.sync-all-bar__text strong { font-size: 15px; }
		.sync-all-bar__text p { color: var(--muted); font-size: 13px; margin-top: 3px; }

		/* --- Смена пароля --- */
		.pw-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow); margin-bottom: 32px; max-width: 420px; }
		.pw-card__title { font-size: 15px; font-weight: 600; margin-bottom: 16px; }

		/* --- Notices --- */
		.notice { border-radius: var(--radius); padding: 12px 16px; font-size: 13px; margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-start; }
		.notice--warning { background: var(--warning-bg); border: 1px solid var(--warning-bd); color: #5a4000; }
		.notice--success { background: #e8f5e9; border: 1px solid #a5d6a7; color: var(--success); }
		.notice--error { background: #fde0df; border: 1px solid #ef9a9a; color: var(--danger); }
		.notice__icon { flex-shrink: 0; font-size: 16px; line-height: 1; margin-top: 1px; }

		/* --- Результаты синхронизации --- */
		.sync-results { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 28px; }
		.sync-results__title { padding: 12px 18px; background: var(--bg); border-bottom: 1px solid var(--border); font-weight: 600; font-size: 13px; }
		.sync-results__list { padding: 8px 0; }
		.sync-result-row { display: flex; align-items: center; gap: 10px; padding: 7px 18px; font-size: 13px; }
		.sync-result-row:not(:last-child) { border-bottom: 1px solid var(--border); }
		.sync-result-row__icon { font-size: 15px; flex-shrink: 0; }
		.sync-result-row__name { flex: 1; font-weight: 500; }
		.sync-result-row__meta { color: var(--muted); font-size: 12px; }
		.sync-result-row__error { color: var(--danger); font-size: 12px; }

		/* --- Формы --- */
		.form-group { margin-bottom: 14px; }
		.form-label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px; }
		.form-input { width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; color: var(--text); background: var(--surface); transition: border-color .2s; }
		.form-input:focus { outline: none; border-color: var(--accent); }
		.form-error { background: #fde0df; border: 1px solid #ef9a9a; color: var(--danger); padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
	</style>
</head>
<body>

<?php if (!$is_logged_in): ?>

<!-- ФОРМА ВХОДА -->
<div class="login-wrap">
	<div class="login-box">
		<div class="login-logo">
			WERGRAUF
			<span>Панель управления</span>
		</div>

		<?php if ($auth_error): ?>
			<div class="form-error"><?= h($auth_error) ?></div>
		<?php endif ?>

		<form method="POST">
			<div class="form-group">
				<label class="form-label" for="login">Логин</label>
				<input class="form-input" type="text" id="login" name="login" autocomplete="username" autofocus required>
			</div>
			<div class="form-group">
				<label class="form-label" for="password">Пароль</label>
				<input class="form-input" type="password" id="password" name="password" autocomplete="current-password" required>
			</div>
			<button class="btn btn--primary btn--full" type="submit">Войти</button>
		</form>
	</div>
</div>

<?php else: ?>

<!-- ДАШБОРД -->
<div class="topbar">
	<div class="topbar__brand">
		WERGRAUF <span>Панель управления</span>
	</div>
	<div class="topbar__right">
		<a class="topbar__link" href="?logout">Выйти</a>
	</div>
</div>

<!-- Навигация -->
<nav class="admin-nav">
	<a class="admin-nav__item admin-nav__item--active" href="/admin/">🗂 Дашборд</a>
	<a class="admin-nav__item" href="/admin/home_edit.php">🏠 Главная страница</a>
	<a class="admin-nav__item" href="/admin/collections.php">⭐ Подборки</a>
	<a class="admin-nav__item" href="/admin/log.php">📋 Лог синхронизаций</a>
	<a class="admin-nav__item" href="/admin/reviews.php">💬 Отзывы<?php
		$_rv_file = DATA_DIR . 'reviews.json';
		if (file_exists($_rv_file)) {
			$_rv_data = json_decode(file_get_contents($_rv_file), true) ?? [];
			$_rv_n = 0;
			foreach ($_rv_data as $_rv_list) foreach ($_rv_list as $_rv_r) if (empty($_rv_r['published'])) $_rv_n++;
			if ($_rv_n > 0) echo ' <span style="background:#e53935;color:#fff;border-radius:99px;font-size:11px;font-weight:700;padding:1px 6px;vertical-align:middle">' . $_rv_n . '</span>';
		}
	?></a>
	<a class="admin-nav__item" href="/admin/subscribers.php">✉️ Подписчики</a>
	<a class="admin-nav__item" href="/admin/product_instructions.php">📄 Инструкции к товарам</a>
	<a class="admin-nav__item" href="/admin/instructions.php">📖 Инструкция</a>
</nav>

<div class="page">
	<div class="page-title">Дашборд</div>

	<div class="notice notice--warning">
		<span class="notice__icon">⚠️</span>
		<div>
			<strong>Локальные правки имеют приоритет.</strong>
			При синхронизации данные из Google Sheets не перезапишут поля, отредактированные вручную в админке.
			Чтобы вернуть данные из таблицы — сбросьте правки на странице товара.
		</div>
	</div>

	<!-- Результаты синхронизации -->
	<?php if ($sync_results !== null): ?>
		<div class="sync-results">
			<div class="sync-results__title">
				Результат синхронизации — <?= date('d.m.Y H:i:s') ?>
			</div>
			<div class="sync-results__list">
				<?php foreach ($sync_results as $section => $result): ?>
					<div class="sync-result-row">
						<span class="sync-result-row__icon"><?= $result['success'] ? '✅' : '❌' ?></span>
						<span class="sync-result-row__name"><?= h(SECTION_NAMES[$section] ?? $section) ?></span>
						<?php if ($result['success']): ?>
							<span class="sync-result-row__meta">загружено: <?= $result['count'] ?>, пропущено: <?= $result['skipped'] ?><?php if (!empty($result['images'])): ?> · фото: +<?= $result['images']['downloaded'] ?>, из кэша <?= $result['images']['skipped'] ?><?php if ($result['images']['failed']): ?>, ошибок <?= $result['images']['failed'] ?><?php endif; ?><?php endif; ?></span>
						<?php else: ?>
							<span class="sync-result-row__error"><?= h($result['error']) ?></span>
						<?php endif ?>
					</div>
				<?php endforeach ?>
			</div>
		</div>
	<?php endif ?>

	<!-- Синхронизация всех (выключается флагом SHEETS_SYNC_ENABLED в config.php) -->
	<div class="sync-all-bar">
		<?php if (SHEETS_SYNC_ENABLED): ?>
		<div class="sync-all-bar__text">
			<strong>Синхронизация с Google Sheets</strong>
			<p>Загрузит все разделы из таблицы. Товары без slug или с ценой 0 — пропускаются.</p>
		</div>
		<form method="POST">
			<button class="btn btn--primary" type="submit" name="sync_all" value="1">
				🔄 Синхронизировать все
			</button>
		</form>
		<?php else: ?>
		<div class="sync-all-bar__text">
			<strong>Синхронизация с Google Sheets отключена</strong>
			<p>Каталог ведется здесь, в админке: товары, цены и фото правятся в карточках разделов. Остатки приходят со склада (Stock Hub) автоматически.</p>
		</div>
		<?php endif ?>
	</div>

	<!-- Остатки со склада (Stock Hub) — пишет cron/stock_sync.php каждые 5 минут -->
	<?php $hub_status = load_hub_sync_status(); if ($hub_status): ?>
		<?php
			$hub_ok   = !empty($hub_status['ok']);
			$hub_when = fn($iso) => $iso ? date('d.m.Y H:i', strtotime($iso)) : '—';
			$hub_miss = $hub_status['unmatched'] ?? [];
		?>
		<div class="notice <?= $hub_ok ? 'notice--success' : 'notice--error' ?>">
			<span class="notice__icon"><?= $hub_ok ? '📦' : '❌' ?></span>
			<div>
				<strong>Остатки со склада (Stock Hub)</strong> ·
				<?php if ($hub_ok): ?>
					обновлено <?= h($hub_when($hub_status['last_ok'] ?? null)) ?>:
					совпало товаров <?= (int)($hub_status['matched'] ?? 0) ?>,
					на сайте нет в хабе <?= count($hub_miss) ?>,
					в хабе без пары на сайте <?= (int)($hub_status['hub_only'] ?? 0) ?>.
				<?php else: ?>
					ошибка в <?= h($hub_when($hub_status['last_run'] ?? null)) ?>: <?= h((string)($hub_status['error'] ?? '')) ?>.
					Остатки на сайте — с прошлого успешного обновления (<?= h($hub_when($hub_status['last_ok'] ?? null)) ?>).
				<?php endif ?>
				Для совпавших товаров остаток берётся со склада — колонка «Остаток» в таблице и правка в админке на них не влияют.
				<?php if ($hub_ok && $hub_miss): ?>
					<details style="margin-top:6px"><summary>Модели сайта, которых нет в хабе (остаток — из таблицы)</summary><?= h(implode(', ', $hub_miss)) ?></details>
				<?php endif ?>
			</div>
		</div>
	<?php endif ?>

	<!-- Разделы -->
	<div class="page-title">Разделы каталога</div>
	<div class="sections-grid">
		<?php foreach (SECTION_NAMES as $section => $name):
			$s      = $stats[$section];
			$synced = $s['synced_at'] ? time_ago($s['synced_at']) : 'нет данных';
		?>
		<div class="section-card">
			<div class="section-card__head">
				<div class="section-card__name"><?= h($name) ?></div>
				<div class="section-card__sync-time">Синхр.:<br><?= h($synced) ?></div>
			</div>

			<div class="section-card__counts">
				<span class="count-chip">Товаров: <?= $s['total'] ?></span>
				<span class="count-chip">В наличии: <?= $s['in_stock'] ?></span>
				<?php if ($s['hidden'] > 0): ?>
					<span class="count-chip count-chip--hidden">Скрыто: <?= $s['hidden'] ?></span>
				<?php endif ?>
				<?php if ($s['overrides'] > 0): ?>
					<span class="count-chip count-chip--overrides">Правок: <?= $s['overrides'] ?></span>
				<?php endif ?>
			</div>

			<div class="section-card__actions">
				<?php if ($s['total'] > 0): ?>
					<a class="btn btn--outline btn--sm" href="/admin/catalog.php?section=<?= h($section) ?>">📋 Товары</a>
					<a class="btn btn--outline btn--sm" href="/admin/product_new.php?section=<?= h($section) ?>">＋ Добавить</a>
				<?php else: ?>
					<a class="btn btn--outline btn--sm" href="/admin/product_new.php?section=<?= h($section) ?>">＋ Добавить</a>
				<?php endif ?>

				<?php if (SHEETS_SYNC_ENABLED): ?>
				<form method="POST" style="margin:0">
					<input type="hidden" name="section" value="<?= h($section) ?>">
					<button class="btn btn--outline btn--sm" type="submit" name="sync_section" value="1">🔄 Синхр.</button>
				</form>
				<?php endif ?>

				<?php if ($s['total'] > 0): ?>
					<a class="btn btn--outline btn--sm" href="<?= h(SECTION_URLS[$section]) ?>" target="_blank">🔗</a>
				<?php endif ?>
			</div>
		</div>
		<?php endforeach ?>
	</div>

	<!-- Смена пароля -->
	<div class="page-title">Безопасность</div>
	<div class="pw-card">
		<div class="pw-card__title">Логин и пароль</div>

		<?php if ($pw_success): ?>
			<div class="notice notice--success"><span class="notice__icon">✅</span> <?= h($pw_success) ?></div>
		<?php elseif ($pw_error): ?>
			<div class="notice notice--error"><span class="notice__icon">❌</span> <?= h($pw_error) ?></div>
		<?php endif ?>

		<form method="POST">
			<div class="form-group">
				<label class="form-label">Логин</label>
				<input class="form-input" type="text" name="new_login" value="<?= h($current_login) ?>" autocomplete="username" pattern="[A-Za-z0-9._@\-]{3,64}" required>
			</div>
			<div class="form-group">
				<label class="form-label">Новый пароль <span style="font-weight:400;color:var(--muted)">(пусто — оставить прежний)</span></label>
				<input class="form-input" type="password" name="new_password" minlength="6" autocomplete="new-password">
			</div>
			<div class="form-group">
				<label class="form-label">Повторите новый пароль</label>
				<input class="form-input" type="password" name="confirm_password" autocomplete="new-password">
			</div>
			<div class="form-group">
				<label class="form-label">Текущий пароль <span style="font-weight:400;color:var(--muted)">(для подтверждения)</span></label>
				<input class="form-input" type="password" name="current_password" autocomplete="current-password" required>
			</div>
			<button class="btn btn--primary" type="submit" name="change_password" value="1">Сохранить</button>
		</form>
	</div>

	<div class="pw-card" style="margin-top:16px">
		<div class="pw-card__title">Пароль страниц смены ссылок (/redirect/…/edit/)</div>

		<?php if ($rp_success): ?>
			<div class="notice notice--success"><span class="notice__icon">✅</span> <?= h($rp_success) ?></div>
		<?php elseif ($rp_error): ?>
			<div class="notice notice--error"><span class="notice__icon">❌</span> <?= h($rp_error) ?></div>
		<?php endif ?>

		<form method="POST">
			<div class="form-group">
				<label class="form-label">Новый пароль для /redirect</label>
				<input class="form-input" type="password" name="redirect_new_password" minlength="6" autocomplete="new-password" required>
			</div>
			<div class="form-group">
				<label class="form-label">Повторите пароль</label>
				<input class="form-input" type="password" name="redirect_confirm_password" autocomplete="new-password" required>
			</div>
			<div class="form-group">
				<label class="form-label">Пароль админки <span style="font-weight:400;color:var(--muted)">(для подтверждения)</span></label>
				<input class="form-input" type="password" name="redirect_admin_password" autocomplete="current-password" required>
			</div>
			<button class="btn btn--primary" type="submit" name="change_redirect_password" value="1">Сменить пароль /redirect</button>
		</form>
	</div>
</div>

<?php endif ?>

</body>
</html>