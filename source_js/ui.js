/* ui.js — общие элементы интерфейса WERGRAUF.
 *
 * wgCollapse.toggle(panel, open, apply)
 *   Плавно раскрывает или сворачивает блок по высоте — одна анимация на весь сайт
 *   (фильтры, описание товара, меню футера и т. д.).
 *   panel — блок, который раскрывается;
 *   open  — true раскрыть, false свернуть;
 *   apply — функция(open), которая включает/выключает видимость блока
 *           (ставит класс, hidden, aria-expanded). При раскрытии она вызывается
 *           сразу, при сворачивании — после окончания анимации.
 *   opts.min — до какой высоты (px) сворачивать: 0 — полностью (по умолчанию),
 *           больше 0 — блок остаётся видимым частично (например, описание товара).
 */
(function (w) {
	'use strict';

	var DURATION = 250;
	var EASING = 'cubic-bezier(0.2, 0.7, 0.3, 1)'; /* = --ease в wg.css */

	function reducedMotion() {
		return !!(w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function toggle(panel, open, apply, opts) {
		var min = (opts && opts.min) || 0;
		if (!panel) return;

		/* Текущая высота на экране — с неё и продолжаем, даже если
		   прошлая анимация ещё идёт (повторный клик посреди движения) */
		var from = panel.getBoundingClientRect().height;
		if (panel._wgAnim) {
			panel._wgAnim.cancel();
			panel._wgAnim = null;
		}

		if (open) apply(true);
		var to = open ? panel.scrollHeight : min;

		if (reducedMotion() || typeof panel.animate !== 'function' || from === to) {
			if (!open) apply(false);
			return;
		}

		panel.style.overflow = 'hidden';
		var anim = panel.animate(
			[
				min
					? { height: from + 'px' }
					: { height: from + 'px', opacity: open ? 0 : 1 },
				min
					? { height: to + 'px' }
					: { height: to + 'px', opacity: open ? 1 : 0 }
			],
			{ duration: DURATION, easing: EASING }
		);
		panel._wgAnim = anim;

		anim.onfinish = function () {
			panel._wgAnim = null;
			panel.style.overflow = '';
			if (!open) apply(false);
		};
		anim.oncancel = function () {
			panel.style.overflow = '';
		};
	}

	w.wgCollapse = { toggle: toggle };
})(window);
