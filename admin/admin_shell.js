/* admin_shell.js — общее поведение админки.
   Все <details> раскрываются и сворачиваются плавно — та же анимация,
   что на сайте (wgCollapse из /source_js/ui.js). */
(function () {
	'use strict';

	function animateDetails(details) {
		var summary = details.querySelector(':scope > summary');
		if (!summary || details._wgBound) return;
		details._wgBound = true;

		summary.addEventListener('click', function (e) {
			if (!window.wgCollapse) return; // без ui.js — обычное поведение браузера
			e.preventDefault();
			var open = !details.open;
			var min = summary.offsetHeight;
			window.wgCollapse.toggle(details, open, function (o) { details.open = o; }, { min: min });
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('details').forEach(animateDetails);
	});
})();
