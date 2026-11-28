<?php
/* product_instructions.php — инструкции к товарам по категориям (страница /instructions/).
   Файлы загружают в админке (admin/product_instructions.php), хранятся в data/instructions/ —
   эту папку не трогает деплой (rsync её исключает) и не отдает Caddy напрямую;
   скачивание — через /instructions/file.php?c=<категория>.
   Список загруженного — data/instructions.json: { категория: {file, name, ext, size, uploaded} }. */

require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/config.php';

define('PI_DIR',  DATA_DIR . 'instructions/');
define('PI_JSON', DATA_DIR . 'instructions.json');
define('PI_MAX_SIZE', 20 * 1024 * 1024); // 20 МБ (на сервере upload_max_filesize = 20M)

/* Категории — карточки на странице «Инструкции», в этом порядке */
const PI_CATEGORIES = [
	'shower_system'   => ['title' => 'Душевые системы',     'text' => 'Инструкции по установке, подключению и эксплуатации душевых систем, включая скрытый и наружный монтаж.'],
	'kitchen_faucets' => ['title' => 'Кухонные смесители',  'text' => 'Руководства по монтажу кухонных смесителей, подключению к водопроводу и рекомендациям по уходу.'],
	'floor_faucets'   => ['title' => 'Напольные смесители', 'text' => 'Подробные инструкции по установке напольных смесителей для ванны с учётом особенностей скрытых коммуникаций.'],
	'bath_faucets'    => ['title' => 'Смесители для ванны', 'text' => 'Инструкции по установке настенных смесителей для ванны, подключению душевого шланга и настройке.'],
	'sink_faucets'    => ['title' => 'Смесители для раковины', 'text' => 'Руководства по монтажу смесителей для умывальника, подключению гибкой подводки и эксплуатации.'],
	'hygienic_shower' => ['title' => 'Гигиенические души',  'text' => 'Инструкции по установке гигиенических душей, подключению к смесителю и рекомендациям по безопасному использованию.'],
	'towel_warmers'   => ['title' => 'Полотенцесушители',   'text' => 'Руководства по установке полотенцесушителей, правила подключения и эксплуатации.'],
];

/* Разрешённые форматы: расширение => [MIME-типы, которые принимаем; тип для отдачи; открывать во вкладке] */
const PI_TYPES = [
	'pdf'  => ['mimes' => ['application/pdf'], 'type' => 'application/pdf', 'inline' => true],
	'docx' => ['mimes' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
	           'type'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'inline' => false],
	'doc'  => ['mimes' => ['application/msword', 'application/CDFV2', 'application/x-ole-storage', 'application/octet-stream'],
	           'type'  => 'application/msword', 'inline' => false],
];

function pi_load(): array {
	if (!is_file(PI_JSON)) return [];
	$data = json_decode((string)file_get_contents(PI_JSON), true);
	return is_array($data) ? $data : [];
}

function pi_save(array $data): bool {
	return file_put_contents(PI_JSON, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

/* Загруженная инструкция категории (только если файл на месте) или null */
function pi_get(string $key): ?array {
	$item = pi_load()[$key] ?? null;
	if (!$item || empty($item['file']) || !is_file(PI_DIR . $item['file'])) return null;
	return $item;
}

/* Человекочитаемый размер */
function pi_size(int $bytes): string {
	return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' МБ' : max(1, round($bytes / 1024)) . ' КБ';
}
