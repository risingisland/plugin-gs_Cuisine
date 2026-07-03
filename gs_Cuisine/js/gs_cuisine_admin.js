/**
 * gs_Cuisine — Admin JS
 */

(function () {
    'use strict';

    // ── Helpers ───────────────────────────────────────────────────────────────

    function qs(sel, ctx)  { return (ctx || document).querySelector(sel); }
    function qsa(sel, ctx) { return (ctx || document).querySelectorAll(sel); }

    function esc(str) {
        return String(str || '')
            .replace(/&/g,'&amp;').replace(/"/g,'&quot;')
            .replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function slugify(str) {
        const map = {á:'a',à:'a',ä:'a',â:'a',ã:'a',é:'e',è:'e',ë:'e',ê:'e',
                     í:'i',ì:'i',ï:'i',î:'i',ó:'o',ò:'o',ö:'o',ô:'o',õ:'o',
                     ú:'u',ù:'u',ü:'u',û:'u',ñ:'n',ç:'c'};
        return str.toLowerCase()
            .replace(/[áàäâãéèëêíìïîóòöôõúùüûñç]/g, c => map[c] || c)
            .replace(/[^a-z0-9\s-]/g,'').replace(/[\s-]+/g,'-').replace(/^-+|-+$/g,'');
    }

    function on(sel, event, fn) {
        const el = qs(sel);
        if (el) el.addEventListener(event, fn);
    }

    // ── AJAX ──────────────────────────────────────────────────────────────────

    function post(formData) {
        return fetch(CUISINE.ajaxUrl, { method: 'POST', body: formData })
            .then(r => r.json());
    }

    function buildForm(obj) {
        const fd = new FormData();
        Object.entries(obj).forEach(([k, v]) => fd.append(k, v));
        return fd;
    }

    // ── Notify ────────────────────────────────────────────────────────────────

    function notify(msg, ok) {
        const bar = qs('#cq-notify');
        if (!bar) return;
        bar.textContent   = msg;
        bar.className     = ok ? 'cq-notify cq-notify--ok' : 'cq-notify cq-notify--err';
        bar.style.display = 'block';
        clearTimeout(bar._t);
        bar._t = setTimeout(() => { bar.style.display = 'none'; }, 3500);
    }

    // ── Views ─────────────────────────────────────────────────────────────────

    function showView(id) {
        qsa('.cq-view').forEach(v => v.style.display = 'none');
        const el = qs('#' + id);
        if (el) el.style.display = 'block';
    }

    // ── Top tabs ──────────────────────────────────────────────────────────────

    qsa('.cq-tab').forEach(btn => {
        btn.addEventListener('click', function () {
            qsa('.cq-tab').forEach(b => b.classList.remove('active'));
            qsa('.cq-tab-panel').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            const panel = qs('#' + this.dataset.tab);
            if (panel) panel.classList.add('active');
        });
    });

    // ── Modals ────────────────────────────────────────────────────────────────

    function openModal(id) {
        const el = qs('#' + id);
        if (el) el.style.display = 'flex';
    }

    function closeModal(id) {
        const el = qs('#' + id);
        if (el) el.style.display = 'none';
    }

    qsa('.cq-modal-close').forEach(btn => {
        btn.addEventListener('click', function () {
            if (this.dataset.modal === 'cq-modal-images') _allImages = null;
            closeModal(this.dataset.modal);
        });
    });

    qsa('.cq-modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function (e) {
            if (e.target === this) {
                if (this.id === 'cq-modal-images') _allImages = null;
                closeModal(this.id);
            }
        });
    });

    // ── Category list ─────────────────────────────────────────────────────────

    const catList = qs('#cq-cat-list');
    if (catList && typeof Sortable !== 'undefined') {
        Sortable.create(catList, {
            handle: '.cq-drag-handle',
            animation: 150,
            onEnd() {
                const ids = Array.from(catList.querySelectorAll('li[data-id]')).map(li => li.dataset.id);
                const fd  = new FormData();
                fd.append('cuisine_action', 'cat_reorder');
                ids.forEach(id => fd.append('ids[]', id));
                post(fd).catch(() => notify(CUISINE.i18n.error, false));
            }
        });
    }

    on('#cq-btn-new-cat', 'click', () => {
        resetCatModal();
        qs('#cq-modal-cat-title').textContent = CUISINE.i18n.catAdd;
        openModal('cq-modal-cat');
        qs('#cq-modal-cat-name').focus();
    });

    qsa('.cq-cat-delete').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm(CUISINE.i18n.catDeleteConfirm + '\n"' + this.dataset.name + '"')) return;
            post(buildForm({ cuisine_action: 'cat_delete', id: this.dataset.id }))
                .then(res => {
                    if (res.ok) { notify(CUISINE.i18n.deleted, true); setTimeout(() => location.reload(), 800); }
                    else        { notify(res.msg || CUISINE.i18n.error, false); }
                }).catch(() => notify(CUISINE.i18n.error, false));
        });
    });

    qsa('.cq-cat-open').forEach(btn => {
        btn.addEventListener('click', function () {
            openDetailView(
                parseInt(this.dataset.id),
                this.dataset.name,
                this.dataset.slug,
                this.dataset.active === '1',
                this.dataset.image || ''
            );
        });
    });

    // ── Category modal (add) ──────────────────────────────────────────────────

    function resetCatModal() {
        qs('#cq-modal-cat-id').value       = '0';
        qs('#cq-modal-cat-name').value     = '';
        qs('#cq-modal-cat-slug').value     = '';
        qs('#cq-modal-cat-active').checked = true;
        delete qs('#cq-modal-cat-slug').dataset.manual;
    }

    on('#cq-modal-cat-name', 'input', function () {
        const slugEl = qs('#cq-modal-cat-slug');
        if (!slugEl.dataset.manual) slugEl.value = slugify(this.value);
    });

    on('#cq-modal-cat-slug', 'input', function () {
        this.dataset.manual = this.value ? '1' : '';
    });

    on('#cq-modal-cat-save', 'click', function () {
        const name   = qs('#cq-modal-cat-name').value.trim();
        const slug   = qs('#cq-modal-cat-slug').value.trim();
        const id     = qs('#cq-modal-cat-id').value;
        const active = qs('#cq-modal-cat-active').checked ? '1' : '';
        if (!name) { notify(CUISINE.i18n.required, false); qs('#cq-modal-cat-name').focus(); return; }
        this.disabled = true;
        post(buildForm({ cuisine_action: 'cat_save', id, name, slug, active }))
            .then(res => {
                if (res.ok) { notify(CUISINE.i18n.saved, true); closeModal('cq-modal-cat'); setTimeout(() => location.reload(), 800); }
                else        { notify(res.msg || CUISINE.i18n.error, false); this.disabled = false; }
            }).catch(() => { notify(CUISINE.i18n.error, false); this.disabled = false; });
    });

    // ── Detail view ───────────────────────────────────────────────────────────

    let currentCatId = 0;
    let itemStore    = JSON.parse(JSON.stringify(CUISINE.items));

    function openDetailView(id, name, slug, active, image) {
        currentCatId = id;
        qs('#cq-cat-id').value       = id;
        qs('#cq-cat-name').value     = name;
        qs('#cq-cat-slug').value     = slug;
        qs('#cq-cat-active').checked = active;
        qs('#cq-detail-title').textContent = name;
        delete qs('#cq-cat-slug').dataset.manual;
        updateCatImagePreview(image || '');
        qs('#cq-cat-image').value = image || '';
        renderItemList(itemStore[id] || []);
        showView('cq-view-detail');
    }

    function updateCatImagePreview(url) {
        const img = qs('#cq-cat-image-preview');
        if (!img) return;
        if (url) { img.src = url; img.style.display = ''; }
        else      { img.src = ''; img.style.display = 'none'; }
    }

    on('#cq-cat-image-btn', 'click', () => {
        _imageBrowserTarget = 'cat';
        openImageBrowser();
    });

    on('#cq-cat-image-clear', 'click', () => {
        qs('#cq-cat-image').value = '';
        updateCatImagePreview('');
    });

    on('#cq-btn-back',  'click', () => showView('cq-view-list'));
    on('#cq-btn-back2', 'click', () => showView('cq-view-list'));

    on('#cq-cat-name', 'input', function () {
        const slugEl = qs('#cq-cat-slug');
        if (!slugEl.dataset.manual) slugEl.value = slugify(this.value);
    });

    on('#cq-cat-slug', 'input', function () {
        this.dataset.manual = this.value ? '1' : '';
    });

    on('#cq-cat-save', 'click', function () {
        const name   = qs('#cq-cat-name').value.trim();
        const slug   = qs('#cq-cat-slug').value.trim();
        const id     = qs('#cq-cat-id').value;
        const active = qs('#cq-cat-active').checked ? '1' : '';
        const image  = qs('#cq-cat-image').value.trim();
        if (!name) { notify(CUISINE.i18n.required, false); qs('#cq-cat-name').focus(); return; }
        this.disabled = true;
        post(buildForm({ cuisine_action: 'cat_save', id, name, slug, active, image }))
            .then(res => {
                if (res.ok) { notify(CUISINE.i18n.saved, true); qs('#cq-detail-title').textContent = name; }
                else        { notify(res.msg || CUISINE.i18n.error, false); }
                this.disabled = false;
            }).catch(() => { notify(CUISINE.i18n.error, false); this.disabled = false; });
    });

    // ── Items list ────────────────────────────────────────────────────────────

    function renderItemList(items) {
        const ul    = qs('#cq-item-list');
        const empty = qs('#cq-items-empty');
        if (!ul) return;
        ul.innerHTML = '';

        if (!items || items.length === 0) {
            if (empty) empty.style.display = 'block';
            return;
        }
        if (empty) empty.style.display = 'none';

        items.forEach(it => {
            const li = document.createElement('li');
            li.className  = 'cq-list-row';
            li.dataset.id = it.id;
            li.innerHTML =
                '<span class="cq-drag-handle"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"></path></svg></span>' +
                '<div class="cq-row-info">' +
                    '<strong>' + esc(it.name) + '</strong>' +
                    '<span class="cq-row-meta">' +
                        (it.price ? esc(it.price) : '') +
                        (it.badge ? ' &middot; <span class="cq-badge cq-badge--' + esc(it.badge) + '">' + esc(it.badge) + '</span>' : '') +
                        (!parseInt(it.active) ? ' <span class="cq-badge-inactive">Inactive</span>' : '') +
                    '</span>' +
                '</div>' +
                '<div class="cq-row-actions">' +
                    '<button class="cq-btn cq-btn--edit cq-item-edit-btn" data-id="' + it.id + '"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M20.71 7.04c.39-.39.39-1.04 0-1.41l-2.34-2.34c-.37-.39-1.02-.39-1.41 0l-1.84 1.83l3.75 3.75M3 17.25V21h3.75L17.81 9.93l-3.75-3.75z" /></svg> ' + CUISINE.i18n.editItem + '</button>' +
                    '<button class="cq-btn cq-btn--delete cq-item-delete-btn" data-id="' + it.id + '" data-name="' + esc(it.name) + '"><svg width="16" height="16" viewBox="0 0 24 24"><path fill="currentColor" d="M19 4h-3.5l-1-1h-5l-1 1H5v2h14M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6z"></path></svg> ' + CUISINE.i18n.deleteItem + '</button>' +
                '</div>';
            ul.appendChild(li);
        });

        ul.querySelectorAll('.cq-item-edit-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const id  = parseInt(this.dataset.id);
                const it  = (itemStore[currentCatId] || []).find(x => parseInt(x.id) === id);
                if (it) openItemModal(it);
            });
        });

        ul.querySelectorAll('.cq-item-delete-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const id   = parseInt(this.dataset.id);
                const name = this.dataset.name;
                if (!confirm(CUISINE.i18n.itemDeleteConfirm + '\n"' + name + '"')) return;
                post(buildForm({ cuisine_action: 'item_delete', id }))
                    .then(res => {
                        if (res.ok) {
                            notify(CUISINE.i18n.deleted, true);
                            itemStore[currentCatId] = (itemStore[currentCatId] || []).filter(x => parseInt(x.id) !== id);
                            renderItemList(itemStore[currentCatId]);
                        } else { notify(res.msg || CUISINE.i18n.error, false); }
                    }).catch(() => notify(CUISINE.i18n.error, false));
            });
        });

        if (typeof Sortable !== 'undefined') {
            Sortable.create(ul, {
                handle: '.cq-drag-handle',
                animation: 150,
                onEnd() {
                    const ids = Array.from(ul.querySelectorAll('li[data-id]')).map(li => li.dataset.id);
                    const fd  = new FormData();
                    fd.append('cuisine_action', 'item_reorder');
                    ids.forEach(id => fd.append('ids[]', id));
                    post(fd).catch(() => notify(CUISINE.i18n.error, false));
                }
            });
        }
    }

    // Add item buttons
    ['cq-btn-new-item', 'cq-btn-new-item2'].forEach(id => {
        on('#' + id, 'click', () => {
            resetItemModal();
            qs('#cq-modal-item-title').textContent = CUISINE.i18n.itemAdd;
            openModal('cq-modal-item');
            qs('#cq-item-name').focus();
        });
    });

    // ── Item modal ────────────────────────────────────────────────────────────

    function resetItemModal() {
        qs('#cq-item-id').value          = '0';
        qs('#cq-item-category-id').value = currentCatId;
        qs('#cq-item-name').value        = '';
        qs('#cq-item-desc').value        = '';
        qs('#cq-item-price').value       = '';
        qs('#cq-item-badge').value       = '';
        qs('#cq-item-active').checked    = true;
        qs('#cq-item-image').value       = '';
        updateImagePreview('');
        qs('#cq-variants-list').innerHTML = '';
        qsa('.cq-allergen-cb').forEach(cb => cb.checked = false);
    }

    function openItemModal(it) {
        qs('#cq-modal-item-title').textContent = CUISINE.i18n.itemEdit;
        qs('#cq-item-id').value                = it.id;
        qs('#cq-item-category-id').value       = it.category_id;
        qs('#cq-item-name').value              = it.name || '';
        qs('#cq-item-desc').value              = it.description || '';
        qs('#cq-item-price').value             = it.price || '';
        qs('#cq-item-badge').value             = it.badge || '';
        qs('#cq-item-active').checked          = parseInt(it.active) === 1;
        qs('#cq-item-image').value             = it.image || '';
        updateImagePreview(it.image || '');

        let variants = [];
        try { variants = JSON.parse(it.price_variants || '[]'); } catch(e) {}
        qs('#cq-variants-list').innerHTML = '';
        variants.forEach(v => addVariantRow(v.label || '', v.price || ''));

        let allergens = [];
        try { allergens = JSON.parse(it.allergens || '[]'); } catch(e) {}
        qsa('.cq-allergen-cb').forEach(cb => { cb.checked = allergens.includes(cb.value); });

        openModal('cq-modal-item');
        qs('#cq-item-name').focus();
    }

    on('#cq-item-save', 'click', function () {
        const name        = qs('#cq-item-name').value.trim();
        const category_id = qs('#cq-item-category-id').value || currentCatId;
        if (!name) { notify(CUISINE.i18n.required, false); qs('#cq-item-name').focus(); return; }
        this.disabled = true;
        // Set sessionStorage before reload so detail view is restored
        if (currentCatId) sessionStorage.setItem('cq_open_cat', currentCatId);

        const fd = new FormData();
        fd.append('cuisine_action',  'item_save');
        fd.append('id',              qs('#cq-item-id').value);
        fd.append('category_id',     category_id);
        fd.append('name',            name);
        fd.append('description',     qs('#cq-item-desc').value.trim());
        fd.append('price',           qs('#cq-item-price').value.trim());
        fd.append('badge',           qs('#cq-item-badge').value);
        fd.append('active',          qs('#cq-item-active').checked ? '1' : '');
        fd.append('image',           qs('#cq-item-image').value.trim());
        fd.append('price_variants',  JSON.stringify(collectVariants()));
        collectAllergens().forEach(a => fd.append('allergens[]', a));

        post(fd).then(res => {
            if (res.ok) {
                notify(CUISINE.i18n.saved, true);
                closeModal('cq-modal-item');
                setTimeout(() => location.reload(), 600);
            } else {
                notify(res.msg || CUISINE.i18n.error, false);
                this.disabled = false;
                sessionStorage.removeItem('cq_open_cat');
            }
        }).catch(() => {
            notify(CUISINE.i18n.error, false);
            this.disabled = false;
            sessionStorage.removeItem('cq_open_cat');
        });
    });

    // ── Image ─────────────────────────────────────────────────────────────────

    function updateImagePreview(url) {
        const img = qs('#cq-item-image-preview');
        if (!img) return;
        if (url) { img.src = url; img.style.display = ''; }
        else      { img.src = ''; img.style.display = 'none'; }
    }

    on('#cq-item-image-clear', 'click', () => {
        qs('#cq-item-image').value = '';
        updateImagePreview('');
    });

    // ── Image browser ─────────────────────────────────────────────────────────

    let _allImages          = null;
    let _currentPath        = '';
    let _imageBrowserTarget = 'item'; // 'item' or 'cat'

    on('#cq-item-image-btn', 'click', () => {
        _imageBrowserTarget = 'item';
        openImageBrowser();
    });

    on('#cq-upload-input', 'change', function () {
        const file = this.files[0];
        if (!file) return;
        const status = qs('#cq-upload-status');
        status.textContent = '⏳ Uploading...';
        status.className   = 'cq-upload-status cq-upload-status--progress';
        const fd = new FormData();
        fd.append('cuisine_action', 'upload_image');
        fd.append('image',          file);
        fd.append('subfolder',      _currentPath);
        post(fd).then(res => {
            this.value = '';
            if (res.ok) {
                status.textContent = '✓ Uploaded';
                status.className   = 'cq-upload-status cq-upload-status--ok';
                if (_allImages) _allImages.push({ url: res.url, thumb: res.thumb, name: res.name });
                renderImageBrowser();
                setTimeout(() => { status.textContent = ''; }, 2500);
            } else {
                status.textContent = '✗ ' + (res.msg || CUISINE.i18n.error);
                status.className   = 'cq-upload-status cq-upload-status--err';
            }
        }).catch(() => {
            this.value = '';
            status.textContent = '✗ ' + CUISINE.i18n.error;
            status.className   = 'cq-upload-status cq-upload-status--err';
        });
    });

    function openImageBrowser() {
        _currentPath = '';
        openModal('cq-modal-images');
        if (_allImages !== null) { renderImageBrowser(); return; }
        const grid = qs('#cq-image-grid');
        grid.innerHTML = '<p class="cq-empty">' + CUISINE.i18n.imagesLoading + '</p>';
        qs('#cq-image-breadcrumb').innerHTML = '';
        const fd = new FormData();
        fd.append('cuisine_action', 'get_images');
        post(fd).then(res => {
            if (!res.ok || !res.images || !res.images.length) {
                grid.innerHTML = '<p class="cq-empty">' + CUISINE.i18n.imagesNone + '</p>';
                return;
            }
            _allImages = res.images;
            renderImageBrowser();
        }).catch(() => { grid.innerHTML = '<p class="cq-empty">' + CUISINE.i18n.error + '</p>'; });
    }

    function renderImageBrowser() {
        const grid  = qs('#cq-image-grid');
        const crumb = qs('#cq-image-breadcrumb');
        grid.innerHTML = '';

        // Breadcrumb
        crumb.innerHTML = '';
        const rootBtn = document.createElement('span');
        rootBtn.className   = 'cq-crumb-item' + (_currentPath === '' ? ' cq-crumb-current' : '');
        rootBtn.innerHTML  = '<svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="16" height="16" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="#f90" d="M4 20q-.825 0-1.412-.587T2 18V6q0-.825.588-1.412T4 4h6l2 2h8q.825 0 1.413.588T22 8v10q0 .825-.587 1.413T20 20z" /></svg> /';
        if (_currentPath !== '') rootBtn.addEventListener('click', () => { _currentPath = ''; renderImageBrowser(); });
        crumb.appendChild(rootBtn);

        if (_currentPath !== '') {
            _currentPath.split('/').forEach((part, i, parts) => {
                const sep = document.createElement('span');
                sep.className = 'cq-crumb-sep'; sep.textContent = '›';
                crumb.appendChild(sep);
                const btn     = document.createElement('span');
                const isLast  = i === parts.length - 1;
                btn.className   = 'cq-crumb-item' + (isLast ? ' cq-crumb-current' : '');
                btn.textContent = part;
                if (!isLast) {
                    const tp = parts.slice(0, i + 1).join('/');
                    btn.addEventListener('click', () => { _currentPath = tp; renderImageBrowser(); });
                }
                crumb.appendChild(btn);
            });
        }

        // Collect folders and images at current level
        const prefix      = _currentPath ? _currentPath + '/' : '';
        const seenFolders = new Set();
        const folderItems = [];
        const imageItems  = [];

        (_allImages || []).forEach(img => {
            if (!img.name.startsWith(prefix)) return;
            const remainder = img.name.slice(prefix.length);
            const slashPos  = remainder.indexOf('/');
            if (slashPos !== -1) {
                const folderName = remainder.slice(0, slashPos);
                if (!seenFolders.has(folderName)) { seenFolders.add(folderName); folderItems.push(folderName); }
            } else {
                imageItems.push(img);
            }
        });

        if (!folderItems.length && !imageItems.length) {
            grid.innerHTML = '<p class="cq-empty">' + CUISINE.i18n.imagesNone + '</p>';
            return;
        }

        folderItems.sort().forEach(folderName => {
            const el = document.createElement('div');
            el.className = 'cq-image-thumb cq-folder-thumb';
            el.innerHTML = '<div class="cq-folder-icon"><svg xmlns="http://www.w3.org/2000/svg" width="1.3em" height="1.3em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="#f90" d="M4 20q-.825 0-1.412-.587T2 18V6q0-.825.588-1.412T4 4h6l2 2h8q.825 0 1.413.588T22 8H4v10l2.4-8h17.1l-2.575 8.575q-.2.65-.737 1.038T19 20z" /></svg></div><span>' + esc(folderName) + '</span>';
            el.addEventListener('click', () => {
                _currentPath = (prefix + folderName).replace(/^\//, '');
                renderImageBrowser();
            });
            grid.appendChild(el);
        });

        imageItems.forEach(img => {
            const filename = img.name.slice(prefix.length);
            const el = document.createElement('div');
            el.className = 'cq-image-thumb';
            el.title     = img.name;
            el.innerHTML = '<img src="' + esc(img.thumb) + '" alt="' + esc(filename) + '" loading="lazy"><span>' + esc(filename) + '</span>';
            el.addEventListener('click', () => {
                if (_imageBrowserTarget === 'cat') {
                    qs('#cq-cat-image').value = img.url;
                    updateCatImagePreview(img.url);
                } else {
                    qs('#cq-item-image').value = img.url;
                    updateImagePreview(img.url);
                }
                closeModal('cq-modal-images');
            });
            grid.appendChild(el);
        });
    }

    // ── Price variants ────────────────────────────────────────────────────────

    function addVariantRow(label, price) {
        const list = qs('#cq-variants-list');
        if (!list) return;
        const row = document.createElement('div');
        row.className = 'cq-variant-row';
        row.innerHTML =
            '<input type="text" class="cv-label" placeholder="' + esc(CUISINE.i18n.variantLabel) + '" value="' + esc(label) + '">' +
            '<input type="text" class="cv-price" placeholder="0.00" value="' + esc(price) + '">' +
            '<button class="cq-btn cq-btn--delete cq-btn--sm cv-remove" type="button">✕</button>';
        row.querySelector('.cv-remove').addEventListener('click', () => row.remove());
        list.appendChild(row);
    }

    on('#cq-variant-add', 'click', () => addVariantRow('', ''));

    function collectVariants() {
        return Array.from(qsa('.cq-variant-row')).map(row => ({
            label: row.querySelector('.cv-label').value.trim(),
            price: row.querySelector('.cv-price').value.trim()
        })).filter(v => v.label !== '');
    }

    function collectAllergens() {
        return Array.from(qsa('.cq-allergen-cb')).filter(cb => cb.checked).map(cb => cb.value);
    }

    // ── Settings ──────────────────────────────────────────────────────────────

    on('#cq-settings-save', 'click', function () {
        this.disabled = true;
        const fd = new FormData();
        fd.append('cuisine_action',  'settings_save');
        fd.append('currency',        qs('#cfg-currency').value);
        fd.append('currency_pos',    qs('#cfg-currency_pos').value);
        fd.append('decimals',        qs('#cfg-decimals').value);
        fd.append('dec_sep',         qs('#cfg-dec_sep').value);
        fd.append('thou_sep',        qs('#cfg-thou_sep').value);
        fd.append('default_layout',  qs('#cfg-default_layout').value);
        fd.append('front_lang',      qs('#cfg-front_lang').value);
        if (qs('#cfg-show_desc').checked)      fd.append('show_desc',      '1');
        if (qs('#cfg-show_images').checked)    fd.append('show_images',    '1');
        if (qs('#cfg-show_allergens').checked) fd.append('show_allergens', '1');
        post(fd).then(res => {
            notify(res.ok ? CUISINE.i18n.saved : (res.msg || CUISINE.i18n.error), res.ok);
            this.disabled = false;
        }).catch(() => { notify(CUISINE.i18n.error, false); this.disabled = false; });
    });

    // ── Restore detail view after page reload ─────────────────────────────────

    const savedCatId = parseInt(sessionStorage.getItem('cq_open_cat') || '0');
    if (savedCatId) {
        sessionStorage.removeItem('cq_open_cat');
        const btn = document.querySelector('.cq-cat-open[data-id="' + savedCatId + '"]');
        if (btn) btn.click(); // click handler now reads data-image automatically
    }

})();