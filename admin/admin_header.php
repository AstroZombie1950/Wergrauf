<?php
/* admin_header.php — единая шапка админки: бренд, крошки, состояние склада,
   «Открыть сайт», «Выйти» и меню со всеми разделами.
   Подключается на каждой странице админки:
     require_once __DIR__ . '/admin_header.php';
     admin_header('home');                         // ключ активного пункта меню
     admin_header('dashboard', [['Душевые системы', '/admin/catalog.php?section=…'], ['Товар']]);
   Стили — admin.css, плавное раскрытие блоков — admin_shell.js. */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

function admin_header(string $active, array $crumbs = []): void {
	$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

	/* Неопубликованные отзывы — счётчик в меню */
	$pending = 0;
	$rv_file = DATA_DIR . 'reviews.json';
	if (is_file($rv_file)) {
		$rv = json_decode((string)file_get_contents($rv_file), true) ?: [];
		foreach ($rv as $list) {
			foreach ((array)$list as $r) {
				if (empty($r['published'])) $pending++;
			}
		}
	}

	$items = [
		'dashboard'    => ['🗂', 'Дашборд',             '/admin/'],
		'home'         => ['🏠', 'Главная страница',    '/admin/home_edit.php'],
		'collections'  => ['⭐', 'Подборки',            '/admin/collections.php'],
		'reviews'      => ['💬', 'Отзывы',              '/admin/reviews.php'],
		'subscribers'  => ['✉️', 'Подписчики',          '/admin/subscribers.php'],
		'pinstr'       => ['📄', 'Инструкции к товарам', '/admin/product_instructions.php'],
		'log'          => ['📋', 'Лог синхронизаций',   '/admin/log.php'],
		'instructions' => ['📖', 'Инструкция',          '/admin/instructions.php'],
	];

	/* Остатки со склада (cron/stock_sync.php) — коротко в шапке */
	$hub = load_hub_sync_status();
	$sync_html = '';
	if ($hub) {
		$ok   = !empty($hub['ok']);
		$when = $ok ? ($hub['last_ok'] ?? null) : ($hub['last_run'] ?? null);
		$when = $when ? date('d.m H:i', strtotime($when)) : '—';
		$text = $ok ? 'Склад: обновлено ' . $when : 'Склад: ошибка ' . $when;
		$title = $ok
			? 'Остатки со склада (Stock Hub) обновлены ' . $when
			: 'Ошибка обновления остатков: ' . (string)($hub['error'] ?? '');
		$sync_html = '<a class="adm-sync adm-sync--' . ($ok ? 'ok' : 'err') . '" href="/admin/" title="' . $e($title) . '">'
			. '<span class="adm-sync__dot"></span>' . $e($text) . '</a>';
	}
	?>
<header class="adm-top">
	<div class="adm-top__inner">
		<a class="adm-top__brand" href="/admin/">WERGRAUF <span>Панель управления</span></a>
		<?php if ($crumbs): ?>
		<nav class="adm-top__crumbs" aria-label="Где вы">
			<?php foreach ($crumbs as $i => $c): ?>
				<span>/</span>
				<?php if (!empty($c[1]) && $i < count($crumbs) - 1): ?>
					<a href="<?= $e($c[1]) ?>"><?= $e($c[0]) ?></a>
				<?php else: ?>
					<span><?= $e($c[0]) ?></span>
				<?php endif ?>
			<?php endforeach ?>
		</nav>
		<?php endif ?>
		<div class="adm-top__right">
			<?= $sync_html ?>
			<a class="adm-top__link" href="/" target="_blank" rel="noopener">Открыть сайт ↗</a>
			<a class="adm-top__link" href="/admin/?logout">Выйти</a>
		</div>
	</div>
</header>
<nav class="adm-nav">
	<div class="adm-nav__inner">
		<?php foreach ($items as $key => [$icon, $label, $href]): ?>
		<a class="adm-nav__item<?= $key === $active ? ' adm-nav__item--active' : '' ?>" href="<?= $href ?>">
			<?= $icon ?> <?= $e($label) ?>
			<?php if ($key === 'reviews' && $pending > 0): ?><span class="adm-nav__badge"><?= $pending ?></span><?php endif ?>
		</a>
		<?php endforeach ?>
	</div>
</nav>
<script src="/source_js/ui.js?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_js/ui.js') ?>" defer></script>
<script src="/admin/admin_shell.js?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/admin/admin_shell.js') ?>" defer></script>
<?php
}
