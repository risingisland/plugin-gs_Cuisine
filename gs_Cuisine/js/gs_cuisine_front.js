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
                selector  : null,        // we pass elements directly
                elements  : Array.from(links).map(function (el) {
                    return {
                        href        : el.getAttribute('href'),
                        type        : 'image',
                        title       : el.dataset.title || '',
                        description : '',
                        gallery     : el.dataset.gallery || 'cuisine-menu'
                    };
                }),
                touchNavigation : true,
                loop            : true,
                autoplayVideos  : false,
                zoomable        : true,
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
                    selector        : '.cuisine-menu a.glightbox',
                    touchNavigation : true,
                    loop            : true,
                    autoplayVideos  : false,
                    zoomable        : true,
                });
            }
        }

    });

})();