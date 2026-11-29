<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>WERGRAUF | Оформление заказа</title>
	<meta name="robots" content="noindex">
	<link rel="icon" href="https://wergrauf.ru/favicon.ico" type="image/x-icon">
	<link rel="stylesheet" href="/source_css/wg.css?v=<?= @filemtime($_SERVER['DOCUMENT_ROOT'] . '/source_css/wg.css') ?>" media="all">
	<style>
	*, *::before, *::after { box-sizing: border-box; }

	/* Ширина и поля — общий .container, отступы — переменные wg.css */
	.checkout-page { padding-top: var(--page-top); padding-bottom: var(--section-gap); }
	.checkout-page__title { font-size: 32px; font-weight: 600; line-height: 1.2; margin: 0 0 var(--title-gap); color: #36393e; }

	.checkout-layout { display: grid; grid-template-columns: 1fr 360px; gap: var(--space-5); align-items: start; }
	@media(max-width:800px){ .checkout-layout { grid-template-columns: 1fr; } }

	/* Форма */
	.checkout-form { background: #fff; border-radius: var(--radius-lg); padding: 28px; border: 1px solid #eceef1; }
	.form-section-title { font-size: 15px; font-weight: 700; margin: 0 0 20px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }

	.form-group { margin-bottom: 18px; }
	.form-label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 7px; }
	.form-label .req { color: #c82a20; margin-left: 2px; }
	.form-hint { font-size: 12px; color: #6b7280; margin-top: 4px; }

	.form-input {
		width: 100%; padding: 11px 14px; border: 1.5px solid #e2e4e9;
		border-radius: var(--radius-sm); font-family: inherit; font-size: 15px;
		color: #36393e; transition: border-color .2s; background: #fff;
	}
	.form-input:focus { outline: none; border-color: #4a4f59; }
	.form-input.is-error { border-color: #c82a20; background: #fff8f8; }
	.form-input.is-ok { border-color: #2e7d32; }

	.field-error { font-size: 12px; color: #c82a20; margin-top: 5px; display: none; }

	/* Кнопка */
	.submit-btn {
		width: 100%; height: 54px; background: #36393e; color: #fff;
		border: none; border-radius: var(--radius-sm); font-family: inherit;
		font-size: 16px; font-weight: 700; cursor: pointer;
		transition: background .2s; margin-top: 8px;
	}
	.submit-btn:hover { background: #1f2226; }
	.submit-btn:disabled { opacity: .5; cursor: not-allowed; }

	.submit-notice { font-size: 12px; color: #6b7280; text-align: center; margin-top: 12px; line-height: 1.5; }

	/* Итог */
	.checkout-summary { background: #fff; border-radius: var(--radius-lg); padding: 24px; border: 1px solid #eceef1; position: sticky; top: calc(var(--header-height-full, 132px) + var(--space-4)); }
	.checkout-summary__title { font-size: 15px; font-weight: 700; margin-bottom: 16px; }

	.order-item { display: flex; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f4f5f7; align-items: center; }
	.order-item:last-child { border-bottom: none; }
	.order-item__img { width: 48px; height: 48px; border-radius: 7px; object-fit: cover; border: 1px solid #f0f0f0; flex-shrink: 0; }
	.order-item__img-ph { width: 48px; height: 48px; border-radius: 7px; background: #f4f5f7; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
	.order-item__name { font-size: 13px; flex: 1; line-height: 1.3; }
	.order-item__qty { font-size: 12px; color: #6b7280; }
	.order-item__price { font-size: 14px; font-weight: 600; white-space: nowrap; }

	.summary-divider { border: none; border-top: 1px solid #f0f0f0; margin: 14px 0; }
	.summary-line { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px; color: #6b6b6b; }
	.summary-line--total { font-size: 18px; font-weight: 700; color: #36393e; margin-top: 4px; }

	.back-link { display: inline-flex; align-items: center; gap: 6px; color: #6b6b6b; text-decoration: none; font-size: 13px; margin-bottom: 20px; }
	.back-link:hover { color: #36393e; }

	/* Уведомление об ошибке */
	.form-global-error { background: #fde0df; border: 1px solid #ef9a9a; color: #c82a20; padding: 14px 16px; border-radius: var(--radius-sm); font-size: 14px; margin-bottom: 20px; display: none; }

	/* Доставка: выбор способа */
	.delivery-options { display: flex; flex-direction: column; gap: 10px; margin-bottom: 18px; }
	.delivery-option {
		display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px;
		border: 1.5px solid #e2e4e9; border-radius: 11px; cursor: pointer;
		transition: border-color .15s, background .15s;
	}
	.delivery-option:hover { border-color: #c9cdd4; }
	.delivery-option:has(input:checked) { border-color: #36393e; background: #fafbfc; }
	.delivery-option input { margin: 2px 0 0; width: 18px; height: 18px; accent-color: #36393e; flex-shrink: 0; }
	.delivery-option__body { display: flex; flex-direction: column; gap: 3px; }
	.delivery-option__name { font-size: 15px; font-weight: 600; }
	.delivery-option__desc { font-size: 12.5px; color: #6b7280; line-height: 1.4; }

	/* Зона доставки */
	.delivery-zones { display: flex; gap: 10px; flex-wrap: wrap; }
	.delivery-zone {
		flex: 1 1 140px; display: flex; align-items: center; gap: 9px;
		padding: 11px 14px; border: 1.5px solid #e2e4e9; border-radius: var(--radius-sm);
		cursor: pointer; font-size: 14px; transition: border-color .15s, background .15s;
	}
	.delivery-zone:has(input:checked) { border-color: #36393e; background: #fafbfc; }
	.delivery-zone input { width: 17px; height: 17px; accent-color: #36393e; flex-shrink: 0; }

	/* Пояснение по стоимости доставки */
	.delivery-note {
		background: #f7f8fa; border-radius: var(--radius-sm); padding: 13px 15px;
		font-size: 13px; color: #5c6067; line-height: 1.55; margin-bottom: 18px;
	}
	.delivery-note strong { color: #36393e; }
	.delivery-note__tariffs { margin: 8px 0 0; padding-left: 18px; color: #6b7280; font-size: 12.5px; }
	.delivery-note__tariffs li { margin-bottom: 3px; }

	.summary-line--pending span:last-child { color: #6b7280; font-weight: 500; }

	/* Редирект на пустую корзину */
	.empty-redirect { text-align: center; padding: 60px 20px; }
	</style>
</head>
<body>
<?php include($_SERVER['DOCUMENT_ROOT'] . '/source_include/head.html'); ?>

<div class="checkout-page container">
	<nav class="breadcrumbs" aria-label="Навигация">
		<a href="/">Главная</a>
		<span>—</span>
		<a href="/cart/">Корзина</a>
		<span>—</span>
		<span>Оформление заказа</span>
	</nav>
	<h1 class="checkout-page__title">Оформление заказа</h1>

	<div id="empty-redirect" class="empty-redirect" style="display:none">
		<div style="font-size:40px;margin-bottom:12px">🛒</div>
		<div style="font-size:18px;font-weight:600;margin-bottom:8px">Корзина пуста</div>
		<a href="/shower_system/" class="btn" style="margin-top:8px">В каталог</a>
	</div>

	<div class="checkout-layout" id="checkout-layout" style="display:none">

		<!-- Форма -->
		<div>
			<div class="checkout-form">
				<div class="form-section-title">Контактные данные</div>

				<div class="form-global-error" id="global-error"></div>

				<div class="form-group">
					<label class="form-label" for="co-name">Ваше имя <span class="req">*</span></label>
					<input class="form-input" type="text" id="co-name" placeholder="Иван Иванов" autocomplete="name">
					<div class="field-error" id="co-name-err"></div>
				</div>

				<div class="form-group">
					<label class="form-label" for="co-phone">Телефон <span class="req">*</span></label>
					<input class="form-input" type="tel" id="co-phone" placeholder="+7 (___) ___-__-__" autocomplete="tel">
					<div class="field-error" id="co-phone-err"></div>
				</div>

				<div class="form-group">
					<label class="form-label" for="co-email">Email <span style="color:#6b7280;font-weight:400">(необязательно)</span></label>
					<input class="form-input" type="email" id="co-email" placeholder="ivan@example.com" autocomplete="email">
					<div class="field-error" id="co-email-err"></div>
					<div class="form-hint">Необязательно — для связи по заказу</div>
				</div>

				<div class="form-section-title" style="margin-top:28px">Способ получения</div>

				<div class="delivery-options">
					<label class="delivery-option">
						<input type="radio" name="delivery-method" value="delivery" checked onchange="onDeliveryChange()">
						<span class="delivery-option__body">
							<span class="delivery-option__name">Доставка курьером</span>
							<span class="delivery-option__desc">По Москве и Московской области, время согласуем заранее</span>
						</span>
					</label>
					<label class="delivery-option">
						<input type="radio" name="delivery-method" value="pickup" onchange="onDeliveryChange()">
						<span class="delivery-option__body">
							<span class="delivery-option__name">Самовывоз — бесплатно</span>
							<span class="delivery-option__desc"><?= htmlspecialchars(PICKUP_ADDRESS, ENT_QUOTES) ?> · <?= htmlspecialchars(PICKUP_HOURS, ENT_QUOTES) ?></span>
						</span>
					</label>
				</div>

				<div id="delivery-fields">
					<div class="form-group">
						<label class="form-label">Куда доставить</label>
						<div class="delivery-zones">
							<label class="delivery-zone">
								<input type="radio" name="delivery-zone" value="mkad" checked onchange="onDeliveryChange()">
								<span>В пределах МКАД</span>
							</label>
							<label class="delivery-zone">
								<input type="radio" name="delivery-zone" value="outside" onchange="onDeliveryChange()">
								<span>За МКАД</span>
							</label>
						</div>
					</div>

					<div class="form-group">
						<label class="form-label" for="co-address">Адрес доставки <span class="req">*</span></label>
						<input class="form-input" type="text" id="co-address" placeholder="Улица, дом, корпус, квартира" autocomplete="street-address">
						<div class="field-error" id="co-address-err"></div>
					</div>
				</div>

				<div class="delivery-note" id="delivery-note"></div>

				<button class="submit-btn" id="submit-btn" onclick="submitOrder()">
					Оформить заказ →
				</button>
				<div class="submit-notice">
					Нажимая кнопку, вы соглашаетесь с <a href="/privacy_policy/" style="color:#385081">политикой конфиденциальности</a>
				</div>
			</div>
		</div>

		<!-- Итог -->
		<div class="checkout-summary">
			<div class="checkout-summary__title">Ваш заказ</div>
			<div id="co-items-list"></div>
			<hr class="summary-divider">
			<div class="summary-line"><span>Товаров</span><span id="co-count"></span></div>
			<div class="summary-line"><span>Скидки</span><span id="co-discount" style="color:#2e7d32"></span></div>
			<div class="summary-line" id="co-delivery-line"><span>Доставка</span><span id="co-delivery"></span></div>
			<div class="summary-line summary-line--total"><span>К оплате</span><span id="co-total"></span></div>
		</div>
	</div>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/source_include/foot.html'); ?>
<script>
function fmtPrice(n) {
	return n.toLocaleString('ru-RU') + ' ₽';
}

function _e(s) {
	return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* Тарифы доставки — из cart/config.php, чтобы цифра была в одном месте */
const DELIVERY = {
	freeFrom:    <?= (int)DELIVERY_FREE_FROM ?>,
	mkadCost:    <?= (int)DELIVERY_MKAD_COST ?>,
	outsideBase: <?= (int)DELIVERY_OUTSIDE_BASE ?>,
	perKm:       <?= (int)DELIVERY_PER_KM ?>,
	pickupPlace: <?= json_encode(PICKUP_ADDRESS, JSON_UNESCAPED_UNICODE) ?>,
	pickupHours: <?= json_encode(PICKUP_HOURS, JSON_UNESCAPED_UNICODE) ?>,
};

/* Список тарифов — показываем всегда, чтобы было видно, откуда берутся цифры */
const TARIFFS_HTML = '<ul class="delivery-note__tariffs">'
	+ '<li>Внутри МКАД, заказ от ' + fmtPrice(DELIVERY.freeFrom) + ' — бесплатно</li>'
	+ '<li>Внутри МКАД, заказ меньше ' + fmtPrice(DELIVERY.freeFrom) + ' — ' + fmtPrice(DELIVERY.mkadCost) + '</li>'
	+ '<li>За МКАД — ' + fmtPrice(DELIVERY.outsideBase) + ' + ' + DELIVERY.perKm + ' ₽ за каждый км от МКАД</li>'
	+ '<li>Самовывоз — бесплатно</li>'
	+ '</ul>';

function getDeliveryMethod() {
	const el = document.querySelector('input[name="delivery-method"]:checked');
	return el ? el.value : 'delivery';
}

function getDeliveryZone() {
	const el = document.querySelector('input[name="delivery-zone"]:checked');
	return el ? el.value : 'mkad';
}

/**
 * Считает доставку от суммы товаров.
 * pending = точную сумму назовёт менеджер (за МКАД километраж заранее неизвестен).
 */
function calcDelivery(goodsTotal) {
	if (getDeliveryMethod() === 'pickup') {
		return {
			method: 'pickup', zone: '', cost: 0, pending: false,
			label: 'Бесплатно',
			note:  'Забрать заказ можно по адресу <strong>' + _e(DELIVERY.pickupPlace) + '</strong>, '
				 + DELIVERY.pickupHours + '. Мы сообщим, когда заказ будет готов к выдаче.',
		};
	}

	const zone = getDeliveryZone();

	if (zone === 'outside') {
		return {
			method: 'delivery', zone: 'outside', cost: DELIVERY.outsideBase, pending: true,
			label: 'от ' + fmtPrice(DELIVERY.outsideBase),
			note:  'Доставка за МКАД — <strong>' + fmtPrice(DELIVERY.outsideBase) + ' плюс ' + DELIVERY.perKm
				 + ' ₽ за каждый километр от МКАД</strong>. Точную сумму менеджер рассчитает по вашему адресу '
				 + 'и назовёт при подтверждении заказа.',
		};
	}

	if (goodsTotal >= DELIVERY.freeFrom) {
		return {
			method: 'delivery', zone: 'mkad', cost: 0, pending: false,
			label: 'Бесплатно',
			note:  'Заказ от <strong>' + fmtPrice(DELIVERY.freeFrom) + '</strong> — доставка внутри МКАД бесплатная.',
		};
	}

	const left = DELIVERY.freeFrom - goodsTotal;
	return {
		method: 'delivery', zone: 'mkad', cost: DELIVERY.mkadCost, pending: false,
		label: fmtPrice(DELIVERY.mkadCost),
		note:  'Доставка внутри МКАД — <strong>' + fmtPrice(DELIVERY.mkadCost) + '</strong>. '
			 + 'Добавьте товаров ещё на ' + fmtPrice(left) + ', и доставка станет бесплатной.',
	};
}

/* Переключение способа получения: прячем поля адреса и пересчитываем итог */
function onDeliveryChange() {
	const isPickup = getDeliveryMethod() === 'pickup';
	document.getElementById('delivery-fields').style.display = isPickup ? 'none' : 'block';
	if (isPickup) resetField('co-address', 'co-address-err');
	renderSummary(cartLoad());
}

function initPage() {
	const items = cartLoad();

	if (!items.length) {
		document.getElementById('empty-redirect').style.display = 'block';
		return;
	}

	document.getElementById('checkout-layout').style.display = 'grid';
	onDeliveryChange(); // сам вызывает renderSummary

	// Маски
	applyPhoneMask(document.getElementById('co-phone'));
	applyNameMask(document.getElementById('co-name'));

	// Валидация на лету
	document.getElementById('co-name').addEventListener('blur', () => validateField('name'));
	document.getElementById('co-phone').addEventListener('blur', () => validateField('phone'));
	document.getElementById('co-email').addEventListener('blur', () => validateField('email'));
	document.getElementById('co-address').addEventListener('blur', () => validateField('address'));
}

function renderSummary(items) {
	const list = document.getElementById('co-items-list');
	let original = 0, total = 0, discount = 0;

	list.innerHTML = items.map(item => {
		const eff = itemEffectivePrice(item);
		original += item.price * item.qty;
		total    += eff * item.qty;
		discount += (item.price - eff) * item.qty;
		const img = item.image
			? `<img class="order-item__img" src="${_e(item.image)}" alt="">`
			: `<div class="order-item__img-ph">📦</div>`;
		return `<div class="order-item">
			${img}
			<div class="order-item__name">${_e(item.name)}<div class="order-item__qty">× ${item.qty}</div></div>
			<div class="order-item__price">${fmtPrice(eff * item.qty)}</div>
		</div>`;
	}).join('');

	const count = items.reduce((s, i) => s + i.qty, 0);
	document.getElementById('co-count').textContent   = count + ' шт.';
	document.getElementById('co-discount').textContent = discount > 0 ? '−' + fmtPrice(discount) : '—';

	/* Доставка */
	const d = calcDelivery(total);
	document.getElementById('co-delivery').textContent = d.label;
	document.getElementById('co-delivery-line').classList.toggle('summary-line--pending', d.pending);
	document.getElementById('delivery-note').innerHTML = d.note + TARIFFS_HTML;

	/* За МКАД километраж заранее неизвестен — показываем «от» */
	const grand = total + d.cost;
	document.getElementById('co-total').textContent = (d.pending ? 'от ' : '') + fmtPrice(grand);
}

function validateField(field) {
	const nameEl  = document.getElementById('co-name');
	const phoneEl = document.getElementById('co-phone');
	const emailEl = document.getElementById('co-email');

	if (field === 'name') {
		if (!validateName(nameEl.value)) {
			setError('co-name', 'co-name-err', 'Только буквы и пробел, минимум 2 символа');
			return false;
		}
		clearError('co-name', 'co-name-err');
	}
	if (field === 'phone') {
		if (!validatePhone(phoneEl.value)) {
			setError('co-phone', 'co-phone-err', 'Введите корректный российский номер');
			return false;
		}
		clearError('co-phone', 'co-phone-err');
	}
	if (field === 'email') {
		const v = emailEl.value.trim();
		if (v !== '' && !validateEmail(v)) {
			setError('co-email', 'co-email-err', 'Некорректный email');
			return false;
		}
		clearError('co-email', 'co-email-err');
	}
	if (field === 'address') {
		/* При самовывозе адрес не нужен */
		if (getDeliveryMethod() === 'pickup') {
			resetField('co-address', 'co-address-err');
			return true;
		}
		if (document.getElementById('co-address').value.trim().length < 5) {
			setError('co-address', 'co-address-err', 'Укажите адрес: улицу, дом и квартиру');
			return false;
		}
		clearError('co-address', 'co-address-err');
	}
	return true;
}

function setError(inputId, errId, msg) {
	document.getElementById(inputId).classList.add('is-error');
	document.getElementById(inputId).classList.remove('is-ok');
	const el = document.getElementById(errId);
	el.textContent = msg;
	el.style.display = 'block';
}

function clearError(inputId, errId) {
	document.getElementById(inputId).classList.remove('is-error');
	document.getElementById(inputId).classList.add('is-ok');
	document.getElementById(errId).style.display = 'none';
}

/* Полный сброс поля — когда оно перестало быть обязательным */
function resetField(inputId, errId) {
	document.getElementById(inputId).classList.remove('is-error', 'is-ok');
	document.getElementById(errId).style.display = 'none';
}

function submitOrder() {
	// Валидируем все поля
	const vName    = validateField('name');
	const vPhone   = validateField('phone');
	const vEmail   = validateField('email');
	const vAddress = validateField('address');

	// Хотя бы телефон или email
	const phone = document.getElementById('co-phone').value.trim();
	const email = document.getElementById('co-email').value.trim();
	if (!phone && !email) {
		setError('co-phone', 'co-phone-err', 'Укажите телефон или email');
		return;
	}

	if (!vName || !vPhone || !vEmail || !vAddress) return;

	const btn = document.getElementById('submit-btn');
	btn.disabled = true;
	btn.textContent = 'Оформляем заказ…';

	document.getElementById('global-error').style.display = 'none';

	fetch('/cart/order_create.php', {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify({
			name:   document.getElementById('co-name').value.trim(),
			phone:  phone,
			email:  email,
			items:  cartLoad(),
			source: 'cart',
			delivery: {
				method:  getDeliveryMethod(),
				zone:    getDeliveryMethod() === 'pickup' ? '' : getDeliveryZone(),
				address: getDeliveryMethod() === 'pickup' ? '' : document.getElementById('co-address').value.trim(),
			},
		}),
	})
	.then(r => r.json())
	.then(data => {
		if (data.ok) {
			cartClear();
			window.location.href = '/order/?id=' + data.order_id;
		} else {
			btn.disabled = false;
			btn.textContent = 'Оформить заказ →';
			const err = document.getElementById('global-error');
			err.textContent = data.error || 'Произошла ошибка. Попробуйте ещё раз.';
			err.style.display = 'block';
		}
	})
	.catch(() => {
		btn.disabled = false;
		btn.textContent = 'Оформить заказ →';
		const err = document.getElementById('global-error');
		err.textContent = 'Ошибка соединения. Проверьте интернет и попробуйте ещё раз.';
		err.style.display = 'block';
	});
}

document.addEventListener('DOMContentLoaded', initPage);
</script>
</body>
</html>