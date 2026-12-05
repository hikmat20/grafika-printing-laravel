/* ==========================================================================
   admin-crud.js — interaksi daftar & formulir CRUD admin
   - Pencarian otomatis ala datatable + filter langsung
   - Modal pratinjau gambar dari tabel
   - Counter karakter, status "belum disimpan", kelengkapan isian
   - Unggah gambar: drag & drop, tempel (Ctrl+V), pilih file
   - Pratinjau formulir di desktop, tablet, dan mobile
   ========================================================================== */
(function () {
    'use strict';

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function rupiah(value) {
        var n = parseInt(value || 0, 10);
        if (isNaN(n)) { n = 0; }
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function formatSize(bytes) {
        if (bytes < 1024) { return bytes + ' B'; }
        if (bytes < 1024 * 1024) { return Math.round(bytes / 1024) + ' KB'; }
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    /* ======================================================================
       1. Halaman daftar: pencarian/filter otomatis
       ====================================================================== */
    var filterForm = $('[data-crud-filter]');
    if (filterForm) {
        var search = $('[data-crud-search]', filterForm);
        var timer = null;

        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    submitFilter();
                }, 420);
            });
        }

        $$('[data-auto-submit]', filterForm).forEach(function (select) {
            select.addEventListener('change', submitFilter);
        });

        function submitFilter() {
            if (filterForm.requestSubmit) {
                filterForm.requestSubmit();
            } else {
                filterForm.submit();
            }
        }
    }

    /* ======================================================================
       2. Halaman daftar: modal pratinjau gambar
       ====================================================================== */
    var imageModal = document.getElementById('crud-image-modal');
    if (imageModal) {
        var imageTarget = $('[data-image-modal-img]', imageModal);
        var imageTitle = $('[data-image-title]', imageModal);
        var imageTrigger = null;

        function openImage(button) {
            imageTrigger = button;
            if (imageTarget) {
                imageTarget.src = button.getAttribute('data-src') || '';
                imageTarget.alt = button.getAttribute('data-title') || 'Pratinjau gambar';
            }
            if (imageTitle) {
                imageTitle.textContent = button.getAttribute('data-title') || 'Gambar';
            }
            imageModal.hidden = false;
            document.body.style.overflow = 'hidden';
            var close = $('.crud-modal-close', imageModal);
            if (close) { close.focus(); }
        }

        function closeImage() {
            imageModal.hidden = true;
            document.body.style.overflow = '';
            if (imageTarget) { imageTarget.src = ''; }
            if (imageTrigger && imageTrigger.focus) { imageTrigger.focus(); }
        }

        $$('.js-image-preview').forEach(function (button) {
            button.addEventListener('click', function () { openImage(button); });
        });

        $$('[data-close-image]', imageModal).forEach(function (el) {
            el.addEventListener('click', closeImage);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !imageModal.hidden) { closeImage(); }
        });
    }

    /* ======================================================================
       3. Halaman formulir
       ====================================================================== */
    var page = $('.crud-form-page');
    if (!page) { return; }

    var form = document.getElementById('crud-form');
    var hint = $('[data-save-hint]');
    var dirty = false;

    function setDirty(value) {
        dirty = value;
        page.classList.toggle('is-dirty', value);
        if (hint) {
            hint.textContent = value ? 'Ada perubahan yang belum disimpan.' : 'Tidak ada perubahan baru.';
        }
    }

    /* ---------- Counter karakter ---------- */
    $$('[data-count-for]').forEach(function (counter) {
        var input = document.getElementById(counter.getAttribute('data-count-for'));
        if (!input) { return; }

        var max = parseInt(input.getAttribute('maxlength') || '0', 10);

        function update() {
            var length = input.value.length;
            counter.textContent = max ? length + '/' + max : String(length);
            counter.classList.toggle('is-near', max > 0 && length >= max * 0.9 && length < max);
            counter.classList.toggle('is-full', max > 0 && length >= max);
        }

        input.addEventListener('input', update);
        update();
    });

    /* ---------- Kelengkapan isian wajib ---------- */
    function fieldValue(wrapper) {
        var checkbox = wrapper.querySelector('input[type="checkbox"]');
        if (checkbox) { return checkbox.checked; }
        var input = wrapper.querySelector('input:not([type="file"]):not([type="hidden"]), textarea, select');
        return input ? input.value.trim() : '';
    }

    function updateCompletion() {
        var required = $$('[data-required-field]');
        var total = required.length;
        var filled = required.filter(function (wrapper) {
            var value = fieldValue(wrapper);
            return value !== '' && value !== false;
        }).length;
        var percent = total ? Math.round((filled / total) * 100) : 100;

        var ring = $('[data-form-ring]');
        if (ring) { ring.style.setProperty('--pct', percent); }
        var percentEl = $('[data-form-percent]');
        if (percentEl) { percentEl.textContent = percent + '%'; }
        var filledEl = $('[data-form-filled]');
        if (filledEl) { filledEl.textContent = String(filled); }
        var bar = $('[data-form-bar]');
        if (bar) { bar.style.width = percent + '%'; }
    }

    /* ---------- Buka/tutup bagian lanjutan ---------- */
    $$('[data-toggle-section]').forEach(function (button) {
        button.addEventListener('click', function () {
            var section = button.closest('.crud-section');
            if (!section) { return; }
            var body = section.querySelector('.crud-section-body');
            if (!body) { return; }

            var willOpen = body.hidden;
            body.hidden = !willOpen;
            button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            var label = button.querySelector('span');
            if (label) { label.textContent = willOpen ? 'Tutup' : 'Buka'; }
        });
    });

    /* ---------- Unggah gambar interaktif ---------- */
    function initImageField(wrapper) {
        var drop = wrapper.querySelector('[data-dropzone]');
        var input = wrapper.querySelector('[data-image-input]');
        var path = wrapper.querySelector('[data-image-path]');
        var preview = wrapper.querySelector('[data-image-preview]');
        var empty = wrapper.querySelector('[data-drop-empty]');
        var previewBox = wrapper.querySelector('[data-drop-preview]');
        var count = wrapper.querySelector('[data-image-count]');
        var error = wrapper.querySelector('[data-image-error]');
        var browse = wrapper.querySelector('[data-image-browse]');
        var remove = wrapper.querySelector('[data-image-remove]');
        var base = page.getAttribute('data-image-base') || '';

        if (!drop || !input) { return; }

        function showError(message) {
            if (!error) { return; }
            error.hidden = !message;
            error.innerHTML = message ? '<i data-lucide="alert-circle" class="i"></i> ' + esc(message) : '';
            if (window.lucide) { window.lucide.createIcons(); }
        }

        function resolve(value) {
            if (!value) { return ''; }
            if (/^(https?:)?\/\//i.test(value) || value.charAt(0) === '/') { return value; }
            return base + value.replace(/^\/+/, '');
        }

        function show(src, label) {
            if (!preview || !empty || !previewBox) { return; }
            if (src) {
                preview.src = src;
                previewBox.hidden = false;
                empty.hidden = true;
                if (count) { count.textContent = label || 'Gambar siap diunggah'; }
            } else {
                preview.removeAttribute('src');
                previewBox.hidden = true;
                empty.hidden = false;
                if (count) { count.textContent = 'Belum ada gambar'; }
            }
        }

        function clearSelection() {
            var objectUrl = wrapper.getAttribute('data-object-url');
            if (objectUrl) {
                try { URL.revokeObjectURL(objectUrl); } catch (e) { /* abaikan */ }
                wrapper.removeAttribute('data-object-url');
            }
            input.value = '';
        }

        function accept(file) {
            if (!file) { return; }
            if (file.type && !/^image\//.test(file.type)) {
                showError('File harus berupa gambar (JPG, PNG, WEBP, atau GIF).');
                return;
            }
            var maxFileBytes = parseInt(drop.getAttribute('data-max-file-bytes') || '', 10) || (4 * 1024 * 1024);
            if (file.size > maxFileBytes) {
                showError('Ukuran gambar maksimal ' + formatSize(maxFileBytes) + '. Kompres gambar lalu coba lagi.');
                return;
            }

            showError('');

            clearSelection();

            try {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            } catch (e) {
                // Browser lama: biarkan file tidak terpasang, pratinjau tetap tampil.
            }

            var objectUrl = URL.createObjectURL(file);
            wrapper.setAttribute('data-object-url', objectUrl);
            show(objectUrl, file.name + ' · ' + formatSize(file.size));
        }

        function openPicker(event) {
            if (event) { event.preventDefault(); event.stopPropagation(); }
            input.click();
        }

        drop.addEventListener('click', function (event) {
            if (event.target.closest('[data-image-remove]') || event.target.closest('[data-image-browse]')) { return; }
            if (previewBox && !previewBox.hidden) { return; }
            openPicker(event);
        });

        if (browse) { browse.addEventListener('click', openPicker); }

        if (remove) {
            remove.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                clearSelection();
                if (path) { path.value = ''; }
                show('');
                showError('');
            });
        }

        if (path) {
            path.addEventListener('input', function () {
                if (input.files && input.files.length) { clearSelection(); }
                show(path.value ? resolve(path.value) : '', path.value ? 'Gambar tersimpan' : '');
            });
        }

        input.addEventListener('change', function () {
            if (input.files && input.files[0]) { accept(input.files[0]); }
        });

        ['dragenter', 'dragover'].forEach(function (name) {
            drop.addEventListener(name, function (event) {
                event.preventDefault();
                event.stopPropagation();
                drop.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach(function (name) {
            drop.addEventListener(name, function (event) {
                event.preventDefault();
                drop.classList.remove('is-dragover');
            });
        });

        drop.addEventListener('drop', function (event) {
            event.preventDefault();
            event.stopPropagation();
            drop.classList.remove('is-dragover');
            if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0]) {
                accept(event.dataTransfer.files[0]);
            }
        });

        function handlePaste(event) {
            if (!event.clipboardData || !event.clipboardData.items) { return; }
            var items = event.clipboardData.items;
            for (var i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.indexOf('image') === 0) {
                    var file = items[i].getAsFile();
                    if (file) {
                        event.preventDefault();
                        accept(file);
                    }
                    return;
                }
            }
        }

        wrapper.addEventListener('paste', handlePaste);
        drop.addEventListener('paste', handlePaste);

        drop.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') { openPicker(event); }
        });
    }

    $$('[data-image-field]').forEach(initImageField);

    /* ---------- Pratinjau formulir: memuat halaman asli situs ---------- */
    var previewModal = document.getElementById('crud-preview-modal');
    var previewFrame = document.getElementById('crud-preview-frame');
    var previewLoading = previewModal ? $('[data-preview-loading]', previewModal) : null;
    var previewOffline = previewModal ? $('[data-preview-offline]', previewModal) : null;
    var deviceFrame = previewModal ? $('[data-device-frame]', previewModal) : null;
    var deviceButtons = previewModal ? $$('.crud-devices [data-device]', previewModal) : [];
    var deviceSize = previewModal ? $('[data-device-size]', previewModal) : null;
    var previewUrlLabel = previewModal ? $('[data-preview-url]', previewModal) : null;
    var previewTrigger = null;
    var previewReady = false;
    var previewTimer = null;

    function get(name) {
        var wrapper = document.querySelector('[data-field-name="' + name + '"]');
        if (!wrapper) { return ''; }
        var checkbox = wrapper.querySelector('input[type="checkbox"]');
        if (checkbox) { return checkbox.checked; }
        var input = wrapper.querySelector('[name="' + name + '"]');
        return input ? input.value : '';
    }

    function selectedText(name) {
        var wrapper = document.querySelector('[data-field-name="' + name + '"]');
        var select = wrapper ? wrapper.querySelector('select') : null;
        return select && select.selectedIndex >= 0 ? select.options[select.selectedIndex].text : '';
    }

    function currentImage() {
        var wrapper = document.querySelector('[data-image-field]');
        var objectUrl = wrapper ? wrapper.getAttribute('data-object-url') : '';
        if (objectUrl) { return objectUrl; }

        var path = get('image') || get('photo') || get('thumbnail');
        if (!path) { return page.getAttribute('data-image-fallback') || ''; }
        if (/^(https?:)?\/\//i.test(path) || path.charAt(0) === '/') { return path; }
        return (page.getAttribute('data-image-base') || '') + path.replace(/^\/+/, '');
    }

    function slugify(value) {
        return String(value || '').toLowerCase().trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }

    function setText(root, selector, value) {
        if (!value) { return; }
        var el = root.querySelector(selector);
        if (el) { el.textContent = value; }
    }

    /* Terapkan isian formulir ke halaman asli yang dimuat di iframe. */
    function patchServicePreview(doc) {
        var name = get('name');
        var image = currentImage();
        var category = selectedText('category_id');
        var rawPrice = get('price_from');
        var price = parseInt(rawPrice || '0', 10);
        if (isNaN(price)) { price = 0; }

        setText(doc, '#page-title', name);
        setText(doc, '.breadcrumb-item.active', name);
        setText(doc, '.page-lead', get('short'));
        setText(doc, '.text-muted-x', get('description'));

        var tag = doc.querySelector('.tag-pill');
        if (tag && category) { tag.textContent = category; }

        var img = doc.querySelector('.detail-media img');
        if (img && image) {
            img.src = image;
            img.alt = name || img.alt;
        }

        Array.prototype.forEach.call(doc.querySelectorAll('[data-cfg-unit], [data-cfg-total]'), function (el) {
            if (rawPrice !== '') { el.textContent = rupiah(price); }
        });

        var config = doc.querySelector('form[data-config]');
        if (config && rawPrice !== '') { config.setAttribute('data-base', String(price)); }

        var slugInput = doc.querySelector('form[data-config] input[name="slug"]');
        var slug = get('slug') || slugify(name);
        if (slugInput && slug) { slugInput.value = slug; }

        var eta = get('eta');
        if (eta) { setText(doc, '.order-card .eta span', eta); }

        var unit = get('unit');
        if (unit) {
            Array.prototype.forEach.call(doc.querySelectorAll('.cfg-step h3'), function (h) {
                if (/^Jumlah\b/.test(h.textContent.trim())) { h.textContent = 'Jumlah (' + unit + ')'; }
            });
        }

        if (name) {
            doc.title = name + ' | ' + (doc.title.split('|').pop() || '').trim();
        }
    }

    function patchBannerPreview(doc) {
        var slides = doc.querySelectorAll('.banner-slide');
        if (!slides.length) { return; }

        var recordID = page.getAttribute('data-record-id') || '';
        var slide = recordID ? doc.querySelector('.banner-slide[data-banner-id="' + recordID + '"]') : null;
        if (!slide) { slide = slides[0]; }

        /* Tampilkan hanya banner yang sedang diubah agar tidak tertukar
           dengan banner lain pada slider beranda. */
        Array.prototype.forEach.call(slides, function (item) {
            item.style.display = item === slide ? '' : 'none';
        });
        var track = doc.querySelector('.slider-track');
        if (track) { track.scrollLeft = 0; }

        var root = doc.querySelector('[data-banner]');
        if (root) {
            try {
                var stop = doc.createEvent('Event');
                stop.initEvent('pointerdown', true, true);
                root.dispatchEvent(stop);
            } catch (e) { /* abaikan */ }
            root.removeAttribute('data-banner');
        }

        var eyebrow = get('eyebrow');
        var title = get('title');
        var text = get('text');
        var image = currentImage();

        var eyebrowEl = slide.querySelector('.banner-eyebrow');
        if (eyebrow && eyebrowEl) {
            eyebrowEl.textContent = eyebrow;
        } else if (eyebrow) {
            eyebrowEl = doc.createElement('span');
            eyebrowEl.className = 'banner-eyebrow';
            eyebrowEl.textContent = eyebrow;
            var copy = slide.querySelector('.banner-copy');
            if (copy) { copy.insertBefore(eyebrowEl, copy.firstChild); }
        } else if (eyebrowEl) {
            eyebrowEl.remove();
        }

        setText(slide, '.banner-copy h2', title);
        setText(slide, '.banner-copy p', text);

        var img = slide.querySelector('.banner-art img');
        if (img && image) {
            img.src = image;
            img.alt = get('image_alt') || title || img.alt;
        }

        var cta = get('cta_label');
        var button = slide.querySelector('.banner-copy .btn');
        if (button && cta) {
            var replaced = false;
            Array.prototype.forEach.call(button.childNodes, function (node) {
                if (!replaced && node.nodeType === 3 && node.textContent.trim()) {
                    node.textContent = ' ' + cta + ' ';
                    replaced = true;
                }
            });
            if (!replaced) { button.insertBefore(doc.createTextNode(cta + ' '), button.firstChild); }
        }
    }

    function syncPreviewFrame() {
        if (!previewFrame) { return; }
        var src = previewFrame.getAttribute('src');
        if (!src || src === 'about:blank') { return; }

        if (previewLoading) { previewLoading.hidden = true; }
        if (previewOffline) { previewOffline.hidden = true; }

        var doc = null;
        try { doc = previewFrame.contentDocument; } catch (e) { doc = null; }

        if (!doc || !doc.body) {
            if (previewOffline) { previewOffline.hidden = false; }
            return;
        }

        previewReady = true;

        try {
            var kind = page.getAttribute('data-preview-kind') || 'generic';
            if (kind === 'service') { patchServicePreview(doc); }
            if (kind === 'banner') { patchBannerPreview(doc); }
            if (previewFrame.contentWindow) { previewFrame.contentWindow.scrollTo(0, 0); }
        } catch (e) {
            // Halaman tetap tampil apa adanya bila penyesuaian isian gagal.
        }
    }

    function setDevice(device) {
        if (!deviceFrame) { return; }
        deviceFrame.setAttribute('data-device', device);
        deviceButtons.forEach(function (button) {
            var active = button.getAttribute('data-device') === device;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        if (deviceSize) {
            deviceSize.textContent = device === 'mobile' ? 'Mobile · 390px' : (device === 'tablet' ? 'Tablet · 768px' : 'Desktop');
        }
    }

    function watchPreview(target) {
        window.clearInterval(previewTimer);
        var tries = 0;

        previewTimer = window.setInterval(function () {
            tries += 1;
            var doc = null;
            try { doc = previewFrame.contentDocument; } catch (e) { doc = null; }

            var loaded = false;
            try {
                loaded = doc && doc.location && doc.location.href === target && doc.readyState !== 'loading';
            } catch (e) {
                loaded = false;
            }

            if (loaded) {
                window.clearInterval(previewTimer);
                syncPreviewFrame();
            } else if (tries > 80) {
                window.clearInterval(previewTimer);
                if (previewLoading) { previewLoading.hidden = true; }
                if (previewOffline) { previewOffline.hidden = false; }
            }
        }, 100);
    }

    function loadPreview(force) {
        if (!previewFrame) { return; }

        var target = page.getAttribute('data-preview-url') || '';
        if (!target) {
            previewFrame.hidden = true;
            if (previewLoading) { previewLoading.hidden = true; }
            if (previewOffline) { previewOffline.hidden = false; }
            return;
        }

        previewFrame.hidden = false;
        if (previewOffline) { previewOffline.hidden = true; }
        if (previewUrlLabel) { previewUrlLabel.textContent = target.replace(/^https?:\/\//i, ''); }

        var current = previewFrame.getAttribute('src');
        if (!force && current === target) {
            if (previewReady) { syncPreviewFrame(); }
            return;
        }

        previewReady = false;
        if (previewLoading) { previewLoading.hidden = false; }

        if (current === target) {
            try {
                previewFrame.contentWindow.location.reload();
            } catch (e) {
                previewFrame.setAttribute('src', target);
            }
        } else {
            previewFrame.setAttribute('src', target);
        }

        watchPreview(target);
    }

    function openPreview(trigger) {
        if (!previewModal) { return; }
        previewTrigger = trigger || document.activeElement;

        previewModal.hidden = false;
        document.body.style.overflow = 'hidden';
        setDevice('desktop');
        loadPreview(false);

        if (window.lucide) { window.lucide.createIcons(); }
        var close = $('.crud-modal-close', previewModal);
        if (close) { close.focus(); }
    }

    function closePreview() {
        if (!previewModal || previewModal.hidden) { return; }
        previewModal.hidden = true;
        document.body.style.overflow = '';
        window.clearInterval(previewTimer);
        if (previewTrigger && previewTrigger.focus) { previewTrigger.focus(); }
    }

    if (previewModal) {
        if (previewFrame) {
            previewFrame.addEventListener('load', syncPreviewFrame);
        }

        $$('[data-open-preview]').forEach(function (button) {
            button.addEventListener('click', function () { openPreview(button); });
        });

        $$('[data-close-preview]', previewModal).forEach(function (el) {
            el.addEventListener('click', closePreview);
        });

        $$('[data-reload-preview]', previewModal).forEach(function (button) {
            button.addEventListener('click', function () { loadPreview(true); });
        });

        deviceButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                setDevice(button.getAttribute('data-device'));
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !previewModal.hidden) { closePreview(); }
        });
    }

    /* ---------- Status berubah ---------- */
    if (form) {
        form.addEventListener('input', function (event) {
            setDirty(true);
            if (event.target && event.target.matches('[data-required-field] input, [data-required-field] textarea, [data-required-field] select')) {
                updateCompletion();
            }
        });
        form.addEventListener('change', function () { setDirty(true); updateCompletion(); });
        form.addEventListener('submit', function () { setDirty(false); });
    }

    document.addEventListener('input', function (event) {
        if (event.target && event.target.matches('[data-required-field] input, [data-required-field] textarea, [data-required-field] select')) {
            updateCompletion();
        }
    });

    window.addEventListener('beforeunload', function (event) {
        if (!dirty) { return; }
        event.preventDefault();
        event.returnValue = '';
    });

    /* ---------- Inisialisasi ---------- */
    setDirty(false);
    updateCompletion();
})();
