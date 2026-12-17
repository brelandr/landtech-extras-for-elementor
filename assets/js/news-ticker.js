/**
 * News ticker — pause button + reduced-motion.
 */
(function () {
	'use strict';

	function prefersReduced() {
		return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	function setPaused(el, btn, paused) {
		el.classList.toggle('is-paused', paused);
		if (!btn) {
			return;
		}
		btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
		btn.textContent = paused ? (btn.getAttribute('data-play') || 'Play') : (btn.getAttribute('data-pause') || 'Pause');
	}

	function bindPause(el) {
		var btn = el.querySelector('.ltxe-nt__pause');
		if (!btn || btn.getAttribute('data-ltxe-nt-bound')) {
			return;
		}
		btn.setAttribute('data-ltxe-nt-bound', '1');
		btn.addEventListener('click', function () {
			var paused = btn.getAttribute('aria-pressed') === 'true';
			setPaused(el, btn, !paused);
		});
	}

	function init(scope) {
		var root = scope && scope.querySelectorAll ? scope : document;
		root.querySelectorAll('[data-ltxe-nt]').forEach(function (el) {
			if (prefersReduced()) {
				el.classList.add('ltxe-nt--reduced');
				el.querySelectorAll('.ltxe-nt__track').forEach(function (track) {
					track.style.animation = 'none';
				});
			}
			bindPause(el);
		});
	}

	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && elementorFrontend.hooks) {
				elementorFrontend.hooks.addAction('frontend/element_ready/ltxe-news-ticker.default', function ($scope) {
					init($scope[0]);
				});
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			init(document);
		});
	} else {
		init(document);
	}
})();
