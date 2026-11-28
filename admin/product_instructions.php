<?php
/* admin/product_instructions.php — загрузка инструкций к товарам по категориям.
   Файлы показываются на странице /instructions/ (карточки категорий).
   Хранение — data/instructions/ + data/instructions.json (source_include/product_instructions.php).
   Не путать с admin/instructions.php — это руководство по самой админке. */

session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/source_include/product_instructions.php';

if (empty($_SESSION['admin_logged_in'])) {
	header('Location: /admin/');
	exit;
}

function pih(string $s): string {
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* После POST — редирект с кодом результата, чтобы F5 не загружал файл повторно */
function pi_back(string $msg, string $key = ''): void {
	header('Location: /admin/product_instructions.php?msg=' . urlencode($msg) . ($key !== '' ? '&c=' . urlencode($key) : ''));
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$key    = (string)($_POST['category'] ?? '');
	$action = (string)($_POST['action'] ?? '');
	if (!isset(PI_CATEGORIES[$key])) pi_back('bad_category');

	$all = pi_load();

	if ($action === 'delete') {
		if (!empty($all[$key]['file']) && is_file(PI_DIR . $all[$key]['file'])) {
			unlink(PI_DIR . $all[$key]['file']);
		}
		unset($all[$key]);
		pi_back(pi_save($all) ? 'deleted' : 'save_failed', $key);
	}

	if ($action === 'upload') {
		$f = $_FILES['file'] ?? null;
		if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) pi_back('no_file', $key);
		if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > PI_MAX_SIZE) pi_back('too_big', $key);
		if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) pi_back('upload_error', $key);

		$ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
		if (!isset(PI_TYPES[$ext])) pi_back('bad_type', $key);

		// Проверяем содержимое, а не только расширение
		$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
		$head = (string)file_get_contents($f['tmp_name'], false, null, 0, 8);
		$ok = in_array($mime, PI_TYPES[$ext]['mimes'], true)
			&& match ($ext) {
				'pdf'  => str_starts_with($head, '%PDF'),
				'docx' => str_starts_with($head, "PK\x03\x04"),
				'doc'  => str_starts_with($head, "\xD0\xCF\x11\xE0"),
			};
		if (!$ok) pi_back('bad_type', $key);

		if (!is_dir(PI_DIR) && !mkdir(PI_DIR, 0755, true)) pi_back('save_failed', $key);

		// Новое имя при каждой загрузке — старый файл удаляем
		$file = $key . '-' . date('Ymd-His') . '.' . $ext;
		if (!move_uploaded_file($f['tmp_name'], PI_DIR . $file)) pi_back('save_failed', $key);
		chmod(PI_DIR . $file, 0644);
		if (!empty($all[$key]['file']) && is_file(PI_DIR . $all[$key]['file'])) {
			unlink(PI_DIR . $all[$key]['file']);
		}

		$all[$key] = [
			'file'     => $file,
			'name'     => mb_substr(basename((string)$f['name']), 0, 150),
			'ext'      => $ext,
			'size'     => (int)$f['size'],
			'uploaded' => date('d.m.Y H:i'),
		];
		pi_back(pi_save($all) ? 'uploaded' : 'save_failed', $key);
	}

	pi_back('bad_action', $key);
}

$messages = [
	'uploaded'     => ['ok',  'Инструкция загружена — она уже на сайте.'],
	'deleted'      => ['ok',  'Инструкция удалена. На сайте у категории — «Скоро появится».'],
	'no_file'      => ['err', 'Выберите файл.'],
	'too_big'      => ['err', 'Файл больше ' . pi_size(PI_MAX_SIZE) . '. Сожмите PDF или разбейте на части.'],
	'bad_type'     => ['err', 'Подходят только PDF, DOC и DOCX.'],
	'upload_error' => ['err', 'Файл не загрузился, попробуйте еще раз.'],
	'save_failed'  => ['err', 'Не удалось сохранить файл. Проверьте права на папку /data/.'],
	'bad_category' => ['err', 'Неизвестная категория.'],
	'bad_action'   => ['err', 'Неизвестное действие.'],
];
$msg = $messages[$_GET['msg'] ?? ''] ?? null;
$msg_key = (string)($_GET['c'] ?? '');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Инструкции к товарам — WERGRAUF Admin</title>
	<style>
		body { font-family: 'Roboto', Arial, sans-serif; background: #f5f5f5; color: #232528; margin: 0; font-size: 14px; }
		.admin-wrap { max-width: 1100px; margin: 0 auto; padding: 24px; }
		h1 { font-size: 24px; font-weight: 600; margin: 0 0 8px; }
		h2 { font-size: 16px; font-weight: 600; margin: 0 0 4px; }
		.muted { color: #8a8f9a; font-size: 13px; }
		.msg-ok  { background: #d1fae5; color: #065f46; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
		.msg-err { background: #fee2e2; color: #b91c1c; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
		.pi-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; }
		.pi-card { background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.07); display: flex; flex-direction: column; gap: 14px; }
		.pi-card--hl { box-shadow: 0 0 0 2px #385081; }
		.pi-status { font-size: 13px; padding: 10px 12px; border-radius: 10px; background: #f7f8fa; line-height: 1.5; word-break: break-word; }
		.pi-status--empty { color: #8a8f9a; }
		.pi-status a { color: #385081; }
		.pi-badge { display: inline-block; font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 6px; background: #e8edf7; color: #385081; margin-right: 6px; }
		.pi-upload { display: flex; flex-direction: column; gap: 10px; }
		.pi-upload input[type=file] { font-size: 13px; font-family: inherit; }
		.pi-actions { display: flex; gap: 8px; flex-wrap: wrap; }
		.btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; border-radius: 10px; border: none; font-size: 14px; font-weight: 500; font-family: inherit; cursor: pointer; transition: background .2s; }
		.btn-primary { background: #232528; color: #fff; }
		.btn-primary:hover { background: #36393e; }
		.btn-danger { background: #f3f4f6; color: #b91c1c; }
		.btn-danger:hover { background: #fee2e2; }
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
	<a class="admin-nav__item" href="/admin/collections.php">⭐ Подборки</a>
	<a class="admin-nav__item" href="/admin/log.php">📋 Лог синхронизаций</a>
	<a class="admin-nav__item admin-nav__item--active" href="/admin/product_instructions.php">📄 Инструкции к товарам</a>
	<a class="admin-nav__item" href="/admin/instructions.php">📖 Инструкция</a>
</nav>
<div class="admin-wrap">
	<h1>Инструкции к товарам</h1>
	<p class="muted" style="margin-top:0">
		Загрузите инструкцию для категории — она появится на странице
		<a href="/instructions/" target="_blank" rel="noopener">«Инструкции»</a> на сайте.
		Подходят PDF (откроется в новой вкладке), DOC и DOCX (скачается), до <?= pi_size(PI_MAX_SIZE) ?>.
		Новый файл заменяет старый.
	</p>

	<?php if ($msg): ?><div class="msg-<?= $msg[0] ?>"><?= pih($msg[1]) ?><?= $msg_key && isset(PI_CATEGORIES[$msg_key]) ? ' (' . pih(PI_CATEGORIES[$msg_key]['title']) . ')' : '' ?></div><?php endif ?>

	<div class="pi-grid">
		<?php foreach (PI_CATEGORIES as $key => $cat): $item = pi_get($key); ?>
		<div class="pi-card<?= $key === $msg_key ? ' pi-card--hl' : '' ?>" id="<?= pih($key) ?>">
			<h2><?= pih($cat['title']) ?></h2>

			<?php if ($item): ?>
			<div class="pi-status">
				<span class="pi-badge"><?= pih(strtoupper($item['ext'])) ?></span><?= pih($item['name']) ?><br>
				<span class="muted"><?= pi_size((int)$item['size']) ?> · загружен <?= pih($item['uploaded']) ?></span> ·
				<a href="/instructions/file.php?c=<?= pih($key) ?>" target="_blank" rel="noopener">открыть</a>
			</div>
			<?php else: ?>
			<div class="pi-status pi-status--empty">Файл не загружен — на сайте «Скоро появится».</div>
			<?php endif ?>

			<form class="pi-upload" method="POST" enctype="multipart/form-data">
				<input type="hidden" name="category" value="<?= pih($key) ?>">
				<input type="hidden" name="action" value="upload">
				<input type="file" name="file" accept=".pdf,.doc,.docx,application/pdf" required>
				<div class="pi-actions">
					<button class="btn btn-primary" type="submit"><?= $item ? 'Заменить' : 'Загрузить' ?></button>
				</div>
			</form>
			<?php if ($item): ?>
			<form method="POST" onsubmit="return confirm('Удалить инструкцию «<?= pih($cat['title']) ?>»?')">
				<input type="hidden" name="category" value="<?= pih($key) ?>">
				<input type="hidden" name="action" value="delete">
				<button class="btn btn-danger" type="submit">Удалить</button>
			</form>
			<?php endif ?>
		</div>
		<?php endforeach ?>
	</div>
</div>
</body>
</html>
