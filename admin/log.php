<?php
/* admin/log.php — просмотр лога синхронизаций */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

admin_check_auth();

$log = read_sync_log();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Лог синхронизаций — WERGRAUF</title>
	<style>
		*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

		:root {
			--bg:       #f4f5f7;
			--surface:  #ffffff;
			--border:   #e2e4e9;
			--text:     #36393e;
			--muted:    #8a8f9a;
			--accent:   #4a4f59;
			--accent-h: #385081;
			--danger:   #c82a20;
			--success:  #2e7d32;
			--radius:   10px;
			--shadow:   0 1px 4px rgba(0,0,0,.08);
		}

		body { font-family: "Roboto", Arial, sans-serif; font-size: 14px; background: var(--bg); color: var(--text); }


		.page { max-width: 1000px; margin: 0 auto; padding: 24px; }

		.toolbar { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
		.toolbar__back { color: var(--accent); text-decoration: none; font-size: 13px; }
		.toolbar__back:hover { text-decoration: underline; }
		.toolbar__title { font-size: 20px; font-weight: 600; flex: 1; }
		.toolbar__sub { font-size: 13px; color: var(--muted); }

		.log-entry { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 16px; box-shadow: var(--shadow); overflow: hidden; }
		.log-entry__head { display: flex; align-items: center; gap: 12px; padding: 12px 16px; background: var(--bg); border-bottom: 1px solid var(--border); cursor: pointer; user-select: none; }
		.log-entry__head:hover { background: #eceef2; }
		.log-entry__date { font-weight: 600; font-size: 14px; }
		.log-entry__summary { font-size: 13px; color: var(--muted); flex: 1; }
		.log-entry__toggle { display: inline-flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: var(--accent); }
		.log-entry__toggle::after { content: ""; width: 6px; height: 6px; border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; transform: translateY(-2px) rotate(45deg); transition: transform .25s cubic-bezier(.2,.7,.3,1); }
		.log-entry__toggle.is-open::after { transform: translateY(1px) rotate(-135deg); }
		.log-entry__body { display: none; padding: 0; }
		.log-entry__body.is-open { display: block; }

		table { width: 100%; border-collapse: collapse; }
		td { padding: 9px 16px; font-size: 13px; border-bottom: 1px solid var(--border); }
		tr:last-child td { border-bottom: none; }
		.td-icon { width: 28px; text-align: center; }
		.td-name { font-weight: 500; }
		.td-count { color: var(--muted); }
		.td-error { color: var(--danger); }

		.empty { text-align: center; padding: 64px 24px; color: var(--muted); }
		.empty strong { font-size: 16px; display: block; margin-bottom: 8px; }

		.btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; border: none; font-family: inherit; font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none; transition: background .2s; }
		.btn--outline { background: transparent; color: var(--accent); border: 1px solid var(--border); }
		.btn--outline:hover { background: var(--bg); }
	</style>
	<link rel="stylesheet" href="/admin/admin.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/admin/admin.css') ?>">
</head>
<body>
<?php require_once __DIR__ . '/admin_header.php'; admin_header('log'); ?>


<div class="page">

	<div class="toolbar">
		<a class="toolbar__back" href="/admin/">← Дашборд</a>
		<div class="toolbar__title">Лог синхронизаций</div>
		<div class="toolbar__sub">Хранится 30 дней · <?= count($log) ?> записей</div>
	</div>

	<?php if (empty($log)): ?>
		<div class="empty">
			<strong>Лог пуст</strong>
			Записи появятся после первой синхронизации с Google Sheets
		</div>
	<?php else: ?>
		<?php foreach ($log as $i => $entry):
			$total_ok  = array_sum(array_column(array_filter($entry['results'], fn($r) => $r['success']), 'count'));
			$has_error = count(array_filter($entry['results'], fn($r) => !$r['success'])) > 0;
		?>
			<div class="log-entry">
				<div class="log-entry__head" onclick="toggleEntry(<?= $i ?>)">
					<span><?= $has_error ? '❌' : '✅' ?></span>
					<span class="log-entry__date"><?= h($entry['date']) ?></span>
					<span class="log-entry__summary">
						<?php if ($has_error): ?>
							Есть ошибки
						<?php else: ?>
							Загружено товаров: <?= $total_ok ?>
						<?php endif ?>
					</span>
					<span class="log-entry__toggle" id="toggle-<?= $i ?>">Подробнее</span>
				</div>
				<div class="log-entry__body" id="body-<?= $i ?>">
					<table>
						<?php foreach ($entry['results'] as $r): ?>
							<tr>
								<td class="td-icon"><?= $r['success'] ? '✅' : '❌' ?></td>
								<td class="td-name"><?= h($r['name']) ?></td>
								<?php if ($r['success']): ?>
									<td class="td-count">загружено: <strong><?= $r['count'] ?></strong>, пропущено: <?= $r['skipped'] ?></td>
									<td></td>
								<?php else: ?>
									<td></td>
									<td class="td-error"><?= h($r['error'] ?? 'Ошибка') ?></td>
								<?php endif ?>
							</tr>
						<?php endforeach ?>
					</table>
				</div>
			</div>
		<?php endforeach ?>
	<?php endif ?>

</div>

<script>
/* Запись лога раскрывается плавно — общая анимация wgCollapse (/source_js/ui.js) */
function toggleEntry(i) {
	const body   = document.getElementById('body-' + i);
	const toggle = document.getElementById('toggle-' + i);
	const open   = !body.classList.contains('is-open');
	const apply  = o => body.classList.toggle('is-open', o);
	toggle.textContent = open ? 'Свернуть' : 'Подробнее';
	toggle.classList.toggle('is-open', open);
	if (window.wgCollapse) window.wgCollapse.toggle(body, open, apply);
	else apply(open);
}
</script>

</body>
</html>