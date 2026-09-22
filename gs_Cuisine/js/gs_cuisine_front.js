/**
 * gs_Cuisine — Frontend JS
 * Handles: tab switching, GLightbox initialisation
 */

(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') { fn(); }
		else { document.addEventListener('DOMContentLoaded', fn); }
	}

	ready(function () {

		// ── Tab switching ─────────────────────────────────────────────────────

		document.querySelectorAll('.cuisine-menu--tabs').forEach(function (menu) {
			var tabs   = menu.querySelectorAll('.cuisine-tab');
			var panels = menu.querySelectorAll('.cuisine-tab-panel');

			// Enforce initial state via class — belt-and-braces over CSS
			panels.forEach(function (p, i) {
				p.removeAttribute('hidden');
				if (i === 0) {
					p.classList.remove('cuisine-panel-hidden');
				} else {
					p.classList.add('cuisine-panel-hidden');
				}
			});

			tabs.forEach(function (tab) {
				tab.addEventListener('click', function () {
					var targetId = this.dataset.target;

					// Deactivate all tabs and hide all panels
					tabs.forEach(function (t) {
						t.classList.remove('active');
						t.setAttribute('aria-selected', 'false');
					});
					panels.forEach(function (p) {
						p.classList.add('cuisine-panel-hidden');
					});

					// Activate clicked tab and show target panel
					this.classList.add('active');
					this.setAttribute('aria-selected', 'true');

					var target = document.getElementById(targetId);
					if (target) {
						target.classList.remove('cuisine-panel-hidden');
						cuisineInitLightbox(target);
					}
				});
			});
		});

		// ── GLightbox ─────────────────────────────────────────────────────────

		function cuisineInitLightbox(ctx) {
			if (typeof GLightbox === 'undefined') return;

			// Find all lightbox links in context (or whole page)
			var links = (ctx || document).querySelectorAll('.cuisine-menu a.glightbox');
			if (!links.length) return;

			// Destroy any existing instance on this context to avoid duplicates
			if (ctx && ctx._cuisineLightbox) {
				try { ctx._cuisineLightbox.destroy(); } catch (e) {}
			}

			var instance = GLightbox({
				selector  : null,		// we pass elements directly
				elements  : Array.from(links).map(function (el) {
					return {
						href		: el.getAttribute('href'),
						type		: 'image',
						title	   : el.dataset.title || '',
						description : '',
						gallery	 : el.dataset.gallery || 'cuisine-menu'
					};
				}),
				touchNavigation : true,
				loop			: true,
				autoplayVideos  : false,
				zoomable		: true,
			});

			if (ctx) ctx._cuisineLightbox = instance;
		}

		// Initialise lightbox for all visible menus on load
		// For tabs: only the first panel is visible, but we init the whole page
		// and GLightbox handles gallery grouping via data-gallery attribute
		if (typeof GLightbox !== 'undefined') {
			var allLinks = document.querySelectorAll('.cuisine-menu a.glightbox');
			if (allLinks.length) {
				GLightbox({
					selector		: '.cuisine-menu a.glightbox',
					touchNavigation : true,
					loop			: true,
					autoplayVideos  : false,
					zoomable		: true,
				});
			}
		}

		// ── Menu search ───────────────────────────────────────────────────────

		function cuisineNormalise(str) {
			str = String(str || '').toLowerCase();
			if (typeof str.normalize === 'function') {
				str = str.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
			}
			return str;
		}

		function cuisineInitSearch() {
			var boxes = document.querySelectorAll('.cuisine-search');
			if (!boxes.length) return;

			var menus  = document.querySelectorAll('.cuisine-menu');
			var blocks = document.querySelectorAll('.cuisine-menu .cuisine-category, .cuisine-menu .cuisine-tab-panel');
			var items  = [];

			document.querySelectorAll('.cuisine-menu .cuisine-item').forEach(function (el) {
				var name = el.querySelector('.cuisine-item-name');
				var desc = el.querySelector('.cuisine-item-desc');
				items.push({
					el   : el,
					text : cuisineNormalise((name ? name.textContent : '') + ' ' + (desc ? desc.textContent : ''))
				});
			});

			document.querySelectorAll('.cuisine-menu--tabs .cuisine-tab').forEach(function (tab) {
				var panel = document.getElementById(tab.dataset.target);
				if (!panel || panel.querySelector('.cuisine-search-heading')) return;
				var h = document.createElement('h3');
				h.className = 'cuisine-category-title cuisine-search-heading';
				h.textContent = tab.textContent.trim();
				panel.insertBefore(h, panel.firstChild);
			});

			function applyFilter(query) {
				var terms     = cuisineNormalise(query).split(/\s+/).filter(Boolean);
				var searching = terms.length > 0;
				var shown     = 0;

				menus.forEach(function (m) {
					m.classList.toggle('cuisine-searching', searching);
				});

				items.forEach(function (it) {
					var match = !searching || terms.every(function (t) { return it.text.indexOf(t) !== -1; });
					it.el.classList.toggle('cuisine-search-hidden', !match);
					it.el.classList.remove('cuisine-search-last');
					if (match) shown++;
				});

				blocks.forEach(function (block) {
					var visible = block.querySelectorAll('.cuisine-item:not(.cuisine-search-hidden)');
					block.classList.toggle('cuisine-search-hidden', visible.length === 0);
					if (searching && visible.length) {
						visible[visible.length - 1].classList.add('cuisine-search-last');
					}
				});

				boxes.forEach(function (box) {
					var empty = box.querySelector('.cuisine-search-empty');
					if (empty) empty.hidden = !(searching && shown === 0);
				});
			}

			boxes.forEach(function (box) {
				var input = box.querySelector('.cuisine-search-input');
				if (!input) return;
				input.addEventListener('input',  function () { applyFilter(input.value); });
				input.addEventListener('search', function () { applyFilter(input.value); });
				input.addEventListener('keydown', function (e) {
					if (e.key === 'Escape' && input.value !== '') {
						input.value = '';
						applyFilter('');
					}
				});
			});
		}

		cuisineInitSearch();
	});

})();