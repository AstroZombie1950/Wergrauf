<?php
/* schema_store.php — Schema.org Store: пункт выдачи / магазин WERGRAUF в Москве.
   Подключается в <head> страниц «Контакты» и «Самовывоз».
   Адрес, телефон и часы — те же, что в тексте страниц и в cart/tariffs.php (PICKUP_ADDRESS). */

$schema_store = [
	'@context'           => 'https://schema.org',
	'@type'              => 'Store',
	'@id'                => 'https://wergrauf.ru/#store',
	'name'               => 'WERGRAUF — пункт выдачи заказов',
	'url'                => 'https://wergrauf.ru/',
	'image'              => 'https://wergrauf.ru/images/logo-512.png',
	'logo'               => 'https://wergrauf.ru/images/logo-512.png',
	'telephone'          => '+7 (977) 784-44-47',
	'email'              => 'wergraufru@yandex.ru',
	'priceRange'         => '₽₽',
	'currenciesAccepted' => 'RUB',
	'paymentAccepted'    => 'Наличные, банковская карта, СБП, безналичный расчёт',
	'address'            => [
		'@type'           => 'PostalAddress',
		'streetAddress'   => 'ул. Новгородская, д. 22',
		'addressLocality' => 'Москва',
		'addressRegion'   => 'Москва',
		'addressCountry'  => 'RU',
	],
	'openingHoursSpecification' => [[
		'@type'     => 'OpeningHoursSpecification',
		'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
		'opens'     => '10:00',
		'closes'    => '20:00',
	]],
	'parentOrganization' => ['@id' => 'https://wergrauf.ru/#organization'],
];
?>
	<script type="application/ld+json">
<?= json_encode($schema_store, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT) ?>

	</script>
