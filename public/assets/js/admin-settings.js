/* ==========================================================================
   admin-settings.js — interaksi halaman Admin > Pengaturan Situs
   - Mask/format nomor telepon, WhatsApp, email
   - Jam operasional per hari + ringkasan otomatis
   - Kelengkapan profil (progress) & penghitung karakter
   - Status "belum disimpan"
   - Modal pratinjau per bagian
   ========================================================================== */
(function () {
    'use strict';

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    var DAYS = [
        ['Monday', 'Senin'],
        ['Tuesday', 'Selasa'],
        ['Wednesday', 'Rabu'],
        ['Thursday', 'Kamis'],
        ['Friday', 'Jumat'],
        ['Saturday', 'Sabtu'],
        ['Sunday', 'Minggu']
    ];

    var COMPLETION_IDS = ['name', 'tagline', 'phoneDisplay', 'whatsapp', 'email', 'address', 'city', 'hero_headline', 'cta_title'];

    var form = document.getElementById('settings-form');
    var page = $('.settings-page');

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function val(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    /* ---------------- Nomor telepon & WhatsApp ---------------- */
    function digits(value) {
        return String(value == null ? '' : value).replace(/\D+/g, '');
    }

    function canon(value) {
        var d = digits(value);
        if (!d) { return ''; }
        if (d.indexOf('62') === 0) { return d; }
        if (d.charAt(0) === '0') { return '62' + d.slice(1); }
        if (d.charAt(0) === '8') { return '62' + d; }
        return d;
    }

    function localDisplay(c) {
        if (!c) { return ''; }
        var d = c.indexOf('62') === 0 ? '0' + c.slice(2) : c;
        if (d.length <= 4) { return d; }
        var chunks = d.slice(4).match(/.{1,4}/g) || [];
        return d.slice(0, 4) + (chunks.length ? '-' + chunks.join('-') : '');
    }

    function waDisplay(c) {
        if (!c) { return ''; }
        var d = c.indexOf('62') === 0 ? c.slice(2) : c;
        var chunks = d.slice(3).match(/.{1,4}/g) || [];
        return '+62 ' + d.slice(0, 3) + (chunks.length ? '-' + chunks.join('-') : '');
    }

    function applyMask(el) {
        var kind = el.getAttribute('data-mask');
        if (!kind) { return; }
        if (kind === 'phone') {
            el.value = localDisplay(canon(el.value));
        } else if (kind === 'wa') {
            el.value = waDisplay(canon(el.value));
        } else if (kind === 'email') {
            el.value = el.value.trim();
        }
    }

    function formatAll() {
        $$('[data-mask]').forEach(function (el) {
            applyMask(el);
        });
    }

    /* ---------------- Validasi langsung (ramah pemula) ---------------- */
    function setClientError(el, message) {
        var field = el.closest ? el.closest('.set-field') : null;
        if (!field) { return; }
        var note = field.querySelector('[data-client-error]');

        if (!message) {
            if (note) { note.hidden = true; }
            field.classList.remove('has-error');
            el.classList.remove('is-invalid');
            return;
        }

        if (!note) {
            note = document.createElement('p');
            note.className = 'set-error';
            note.setAttribute('data-client-error', '');
            field.appendChild(note);
        }
        note.innerHTML = '<i data-lucide="alert-circle" class="i"></i> ' + esc(message);
        note.hidden = false;
        field.classList.add('has-error');
        el.classList.add('is-invalid');
        if (window.lucide) { window.lucide.createIcons(); }
    }

    function validateControl(el) {
        if (!el || el.type === 'hidden' || el.type === 'checkbox' || el.type === 'radio') { return true; }

        var value = el.value.trim();
        var required = el.hasAttribute('data-required');
        var kind = el.getAttribute('data-mask');

        if (value === '') {
            setClientError(el, required ? 'Bagian ini wajib diisi.' : '');
            return !required;
        }

        if (kind === 'phone' || kind === 'wa') {
            var c = canon(value);
            if (!/^628\d{7,12}$/.test(c)) {
                setClientError(el, 'Nomor belum valid. Gunakan 08xx atau +62 8xx, minimal 10 digit.');
                return false;
            }
        } else if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
            setClientError(el, 'Format email belum benar. Contoh: nama@usahakamu.com');
            return false;
        } else if (el.type === 'url') {
            var ok = false;
            try {
                var u = new URL(value);
                ok = u.protocol === 'http:' || u.protocol === 'https:';
            } catch (e) { ok = false; }
            if (!ok) {
                setClientError(el, 'Tautan harus lengkap dan diawali https:// atau http://');
                return false;
            }
        }

        setClientError(el, '');
        return true;
    }

    /* ---------------- Jam operasional ---------------- */
    function hourRows() {
        return DAYS.map(function (pair) {
            var en = pair[0];
            var open = document.querySelector('input[name="hours[' + en + '][opens]"]');
            var close = document.querySelector('input[name="hours[' + en + '][closes]"]');
            var check = document.querySelector('input[name="hours[' + en + '][closed]"]');
            return {
                en: en,
                open: open,
                close: close,
                check: check,
                row: open ? open.closest('[data-hours-row]') : null
            };
        });
    }

    function hoursState() {
        var state = {};
        hourRows().forEach(function (row) {
            state[row.en] = {
                opens: row.open ? row.open.value : '',
                closes: row.close ? row.close.value : '',
                closed: !!(row.check && row.check.checked)
            };
        });
        return state;
    }

    function timeDisplay(t) {
        return t ? t.replace(':', '.') : '';
    }

    function groupHours(state) {
        var groups = [];
        DAYS.forEach(function (pair) {
            var en = pair[0];
            var idn = pair[1];
            var s = state[en];
            var key = s.closed ? 'closed' : s.opens + '-' + s.closes;
            var last = groups[groups.length - 1];
            if (last && last.key === key) {
                last.days.push(idn);
            } else {
                groups.push({ key: key, closed: s.closed, opens: s.opens, closes: s.closes, days: [idn] });
            }
        });
        return groups.map(function (g) {
            return {
                label: g.days.length > 1 ? g.days[0] + ' – ' + g.days[g.days.length - 1] : g.days[0],
                time: g.closed ? 'Tutup' : timeDisplay(g.opens) + ' – ' + timeDisplay(g.closes),
                closed: g.closed,
                opens: g.opens,
                closes: g.closes,
                count: g.days.length
            };
        });
    }

    function summaryText(groups) {
        var open = groups.filter(function (g) { return !g.closed; });
        if (!open.length) { return 'Tutup'; }
        open.sort(function (a, b) { return b.count - a.count; });
        return timeDisplay(open[0].opens) + ' – ' + timeDisplay(open[0].closes);
    }

    function refreshHours() {
        hourRows().forEach(function (row) {
            if (!row.row) { return; }
            var closed = !!(row.check && row.check.checked);
            row.row.classList.toggle('is-closed', closed);
            if (row.open) { row.open.disabled = closed; }
            if (row.close) { row.close.disabled = closed; }
        });
        var groups = groupHours(hoursState());
        var summary = $('[data-hours-summary]');
        if (summary) { summary.textContent = summaryText(groups); }
        return groups;
    }

    /* ---------------- Kelengkapan & penghitung ---------------- */
    function updateCompletion() {
        var filled = COMPLETION_IDS.filter(function (id) { return val(id) !== ''; }).length;
        var total = COMPLETION_IDS.length;
        var pct = total ? Math.round((filled / total) * 100) : 0;

        var ring = $('[data-completion-ring]');
        if (ring) { ring.style.setProperty('--pct', pct); }
        var pctEl = $('[data-completion-percent]');
        if (pctEl) { pctEl.textContent = pct + '%'; }
        var filledEl = $('[data-completion-filled]');
        if (filledEl) { filledEl.textContent = filled; }
        var bar = $('[data-completion-bar]');
        if (bar) { bar.style.width = pct + '%'; }
    }

    function updateCounter(el) {
        if (!el.id) { return; }
        var counter = document.querySelector('[data-count-for="' + el.id + '"]');
        if (!counter) { return; }
        var max = el.getAttribute('maxlength');
        counter.textContent = el.value.length + (max ? '/' + max : '');
    }

    /* ---------------- Status belum disimpan ---------------- */
    var dirty = false;
    var hint = $('[data-save-hint]');

    function setDirty(value) {
        dirty = value;
        if (page) { page.classList.toggle('is-dirty', value); }
        if (hint) {
            hint.textContent = value ? 'Ada perubahan yang belum disimpan.' : 'Tidak ada perubahan baru.';
        }
    }

    /* ---------------- Pratinjau ---------------- */
    var modal = document.getElementById('preview-modal');
    var previewContent = document.getElementById('preview-content');
    var previewTitle = document.getElementById('preview-title');
    var previewDesc = $('[data-preview-desc]');
    var previewUrl = $('[data-preview-url]');
    var logoSrc = modal ? modal.getAttribute('data-logo') : '';

    var domainHost = 'smartprinting.example';
    try {
        var domainUrl = modal ? modal.getAttribute('data-domain') : '';
        if (domainUrl) { domainHost = new URL(domainUrl).host; }
    } catch (e) { /* pakai bawaan */ }

    var SECTION_META = {
        identitas: { title: 'Pratinjau: Identitas Usaha', desc: 'Perkiraan tampilan header situs.', url: '' },
        tema: { title: 'Pratinjau: Palet Warna', desc: 'Warna brand yang digunakan pada situs.', url: '' },
        kontak: { title: 'Pratinjau: Kontak & Lokasi', desc: 'Perkiraan tampilan info kontak.', url: '/kontak' },
        jam: { title: 'Pratinjau: Jam Operasional', desc: 'Perkiraan daftar jam buka di halaman kontak.', url: '/kontak' },
        hero: { title: 'Pratinjau: Tampilan Beranda', desc: 'Perkiraan banner utama beranda.', url: '' },
        cta: { title: 'Pratinjau: Ajakan WhatsApp', desc: 'Perkiraan bagian ajakan di bawah halaman.', url: '' },
        notifikasi: { title: 'Pratinjau: Notifikasi', desc: 'Contoh pesan yang dikirim ke admin.', url: 'admin · notifikasi' }
    };

    function previewHtml(section) {
        var groups = groupHours(hoursState());
        var summary = summaryText(groups);

        if (section === 'identitas') {
            var name = val('name') || 'Nama Usaha Anda';
            var tagline = val('tagline') || 'Tagline usaha Anda';
            var promo = val('promoBar');
            var brandPreview = $('[data-brand-logo-preview]');
            var identityLogo = brandPreview ? brandPreview.src : logoSrc;
            return (
                '<div class="pv-site">' +
                (promo ? '<div class="pv-promo">' + esc(promo) + '</div>' : '') +
                '<div class="pv-header">' +
                '<div class="pv-brand"><span class="pv-logo"><img src="' + esc(identityLogo) + '" alt=""></span>' +
                '<span><strong>' + esc(name) + '</strong><small>' + esc(tagline) + '</small></span></div>' +
                '<nav class="pv-nav"><span>Beranda</span><span>Layanan</span><span>Harga</span><span>Kontak</span></nav>' +
                '</div></div>'
            );
        }

        if (section === 'kontak') {
            var address = val('address') || 'Alamat toko belum diisi';
            var city = val('city');
            var phone = val('phoneDisplay') || '—';
            var email = val('email') || '—';
            var map = val('mapLink');
            var fullAddress = (city && address.toLowerCase().indexOf(city.toLowerCase()) === -1) ? address + ', ' + city : address;
            return (
                '<div class="pv-contact"><h4>Hubungi Kami</h4><ul>' +
                '<li><span class="pv-ic"><i data-lucide="map-pin" class="i"></i></span><span>' + esc(fullAddress) + '</span></li>' +
                '<li><span class="pv-ic"><i data-lucide="phone" class="i"></i></span><span>' + esc(phone) + '</span></li>' +
                '<li><span class="pv-ic"><i data-lucide="mail" class="i"></i></span><span>' + esc(email) + '</span></li>' +
                '<li><span class="pv-ic"><i data-lucide="clock" class="i"></i></span><span>Buka ' + esc(summary) + '</span></li>' +
                '</ul><div class="pv-map">' + (map ? '📍 Peta lokasi sudah terhubung' : 'URL peta belum diisi') + '</div></div>'
            );
        }

        if (section === 'jam') {
            return (
                '<div class="pv-hours"><h4>Jam Operasional</h4><ul>' +
                groups.map(function (g) {
                    return '<li><span>' + esc(g.label) + '</span><strong>' + esc(g.time) + '</strong></li>';
                }).join('') +
                '</ul><p class="pv-note">Teks di footer: “Buka ' + esc(summary) + '”.</p></div>'
            );
        }

        if (section === 'hero') {
            var headline = val('hero_headline') || 'Judul hero belum diisi';
            var sub = val('hero_subheadline') || 'Subjudul hero belum diisi';
            return (
                '<div class="pv-hero"><span class="pv-eyebrow">Percetakan terpercaya</span>' +
                '<h2>' + esc(headline) + '</h2><p>' + esc(sub) + '</p>' +
                '<span class="pv-btn">Lihat Layanan</span></div>'
            );
        }

        if (section === 'cta') {
            var ctaTitle = val('cta_title') || 'Judul ajakan belum diisi';
            var ctaText = val('cta_text') || 'Teks ajakan belum diisi';
            return (
                '<div class="pv-cta"><h2>' + esc(ctaTitle) + '</h2><p>' + esc(ctaText) + '</p>' +
                '<span class="pv-btn-wa">Chat WhatsApp Sekarang</span></div>'
            );
        }

        if (section === 'notifikasi') {
            var notifyEmail = val('notify_email');
            var notifyWa = val('notify_whatsapp');
            return (
                '<div class="pv-notify">' +
                '<div class="pv-notify-item"><strong>Email admin</strong><span class="' + (notifyEmail ? '' : 'pv-empty') + '">' + esc(notifyEmail || 'belum diatur') + '</span></div>' +
                '<div class="pv-notify-item"><strong>WhatsApp admin</strong><span class="' + (notifyWa ? '' : 'pv-empty') + '">' + esc(notifyWa ? waDisplay(canon(notifyWa)) : 'belum diatur') + '</span></div>' +
                '<div class="pv-msg"><div class="pv-msg-head">Pesanan baru SC-261204-A1B2</div>' +
                '<p>Halo Admin, ada pesanan baru dari <b>Budi</b>: 2 × Fotocopy. Total estimasi Rp 500. Buka panel admin untuk detailnya.</p></div>' +
                '</div>'
            );
        }

        return '<div class="pv-contact"><p class="pv-empty">Belum ada pratinjau untuk bagian ini.</p></div>';
    }

    var lastTrigger = null;

    function openPreview(section) {
        if (!modal || !previewContent) { return; }
        lastTrigger = document.activeElement;
        var meta = SECTION_META[section] || { title: 'Pratinjau', desc: 'Contoh tampilan.', url: 'smartprinting.example' };
        if (previewTitle) { previewTitle.textContent = meta.title; }
        if (previewDesc) { previewDesc.textContent = meta.desc; }
        if (previewUrl) {
            previewUrl.textContent = (meta.url === '' || meta.url.charAt(0) === '/') ? domainHost + meta.url : meta.url;
        }
        previewContent.innerHTML = previewHtml(section);
        modal.hidden = false;
        void modal.offsetWidth;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        if (window.lucide) { window.lucide.createIcons(); }
        var close = modal.querySelector('.set-modal-close');
        if (close) { close.focus(); }
    }

    function closePreview() {
        if (!modal) { return; }
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
        window.setTimeout(function () {
            modal.hidden = true;
            if (previewContent) { previewContent.innerHTML = ''; }
            if (lastTrigger && lastTrigger.focus) { lastTrigger.focus(); }
        }, 180);
    }

    /* ---------------- Palet warna brand ---------------- */
    (function initPalettePicker() {
        var picker = $('[data-palette-picker]');
        if (!picker) { return; }
        var selectedInput = $('[data-palette-id]', picker);
        var jsonInput = $('[data-custom-palettes-json]', picker);
        var list = $('[data-custom-palette-list]', picker);
        var count = $('[data-custom-palette-count]', picker);
        var nameInput = $('[data-custom-palette-name]', picker);
        var primaryInput = $('[data-custom-palette-primary]', picker);
        var accentInput = $('[data-custom-palette-accent]', picker);
        var error = $('[data-custom-palette-error]', picker);
        var demo = $('[data-palette-demo]', picker);
        var custom = [];
        try { custom = JSON.parse(jsonInput.value || '[]'); } catch (e) { custom = []; }
        if (!Array.isArray(custom)) { custom = []; }

        function paletteButtons() {
            return $$('[data-palette-option]', picker);
        }

        function applyPalette(id, primary, accent) {
            selectedInput.value = id;
            paletteButtons().forEach(function (button) {
                var selected = button.getAttribute('data-palette-id') === id;
                button.classList.toggle('is-selected', selected);
                button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
            if (demo) {
                demo.style.setProperty('--palette-primary', primary);
                demo.style.setProperty('--palette-accent', accent);
                demo.style.setProperty('--palette-primary-light', primary + '1A');
            }
        }

        function renderCustom() {
            list.innerHTML = '';
            custom.forEach(function (palette) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'palette-option';
                button.setAttribute('data-palette-option', '');
                button.setAttribute('data-palette-id', palette.id);
                button.setAttribute('data-primary', palette.primary);
                button.setAttribute('data-accent', palette.accent);
                button.setAttribute('aria-pressed', 'false');
                button.innerHTML = '<span class="palette-swatch"><i style="background:' + esc(palette.primary) + '"></i><i style="background:' + esc(palette.accent) + '"></i></span>' +
                    '<span class="palette-option-copy"><strong>' + esc(palette.name) + '</strong><small>' + esc(palette.primary) + ' · ' + esc(palette.accent) + '</small></span>' +
                    '<i data-lucide="check" class="i palette-check"></i>' +
                    '<span class="palette-delete" role="button" tabindex="0" aria-label="Hapus palet ' + esc(palette.name) + '" data-delete-palette="' + esc(palette.id) + '"><i data-lucide="trash-2" class="i"></i></span>';
                list.appendChild(button);
            });
            count.textContent = custom.length;
            jsonInput.value = JSON.stringify(custom);
            if (window.lucide) { window.lucide.createIcons(); }
        }

        picker.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-delete-palette]');
            if (remove) {
                event.preventDefault();
                event.stopPropagation();
                var id = remove.getAttribute('data-delete-palette');
                custom = custom.filter(function (palette) { return palette.id !== id; });
                if (selectedInput.value === id) {
                    var first = $('[data-palette-option]', picker);
                    if (first) { applyPalette(first.getAttribute('data-palette-id'), first.getAttribute('data-primary'), first.getAttribute('data-accent')); }
                }
                renderCustom();
                setDirty(true);
                return;
            }
            var option = event.target.closest('[data-palette-option]');
            if (!option) { return; }
            applyPalette(option.getAttribute('data-palette-id'), option.getAttribute('data-primary'), option.getAttribute('data-accent'));
            setDirty(true);
        });

        picker.addEventListener('keydown', function (event) {
            var remove = event.target.closest('[data-delete-palette]');
            if (remove && (event.key === 'Enter' || event.key === ' ')) {
                event.preventDefault();
                remove.click();
            }
        });

        $('[data-add-custom-palette]', picker).addEventListener('click', function () {
            var name = nameInput.value.trim();
            if (!name) {
                error.textContent = 'Masukkan nama palet terlebih dahulu.';
                error.hidden = false;
                nameInput.focus();
                return;
            }
            if (custom.length >= 20) {
                error.textContent = 'Maksimal 20 palet custom dapat disimpan.';
                error.hidden = false;
                return;
            }
            error.hidden = true;
            var slug = name.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 50) || 'palet';
            var id = 'custom-' + slug;
            var suffix = 2;
            while (custom.some(function (palette) { return palette.id === id; })) {
                id = 'custom-' + slug + '-' + suffix++;
            }
            var palette = { id: id, name: name, primary: primaryInput.value.toUpperCase(), accent: accentInput.value.toUpperCase() };
            custom.push(palette);
            renderCustom();
            applyPalette(palette.id, palette.primary, palette.accent);
            nameInput.value = '';
            setDirty(true);
        });

        renderCustom();
        var selected = $('[data-palette-option][data-palette-id="' + (selectedInput.value || '') + '"]', picker);
        if (selected) {
            applyPalette(selected.getAttribute('data-palette-id'), selected.getAttribute('data-primary'), selected.getAttribute('data-accent'));
        }
    })();

    /* ---------------- Inisialisasi ---------------- */
    formatAll();
    refreshHours();
    updateCompletion();
    setDirty(false);

    $$('[data-mask], [data-required]').forEach(function (el) {
        el.addEventListener('blur', function () {
            if (el.getAttribute('data-mask')) { applyMask(el); }
            validateControl(el);
        });
        el.addEventListener('input', function () {
            if (el.classList.contains('is-invalid')) { validateControl(el); }
        });
    });

    $$('[data-field]').forEach(function (el) {
        updateCounter(el);
        el.addEventListener('input', function () { updateCounter(el); });
    });

    $$('[data-completion]').forEach(function (el) {
        el.addEventListener('input', updateCompletion);
        el.addEventListener('change', updateCompletion);
    });

    $$('[data-hours-open], [data-hours-close]').forEach(function (el) {
        el.addEventListener('input', function () { refreshHours(); setDirty(true); });
        el.addEventListener('change', function () { refreshHours(); setDirty(true); });
    });

    $$('[data-hours-check]').forEach(function (el) {
        el.addEventListener('change', function () { refreshHours(); setDirty(true); });
    });

    if (form) {
        form.addEventListener('input', function () { setDirty(true); });
        form.addEventListener('change', function () { setDirty(true); });
        form.addEventListener('submit', function (e) {
            var invalid = null;
            $$('#settings-form input, #settings-form textarea').forEach(function (el) {
                if (!validateControl(el) && !invalid) { invalid = el; }
            });
            if (invalid) {
                e.preventDefault();
                e.stopPropagation();
                invalid.focus();
                if (invalid.scrollIntoView) {
                    invalid.scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
                return;
            }
            setDirty(false);
        });
        form.addEventListener('reset', function () {
            window.setTimeout(function () {
                formatAll();
                refreshHours();
                updateCompletion();
                $$('[data-field]').forEach(updateCounter);
                $$('[data-client-error]').forEach(function (n) { n.hidden = true; });
                $$('.set-field.has-error').forEach(function (f) { f.classList.remove('has-error'); });
                $$('.set-input.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
                setDirty(false);
            }, 0);
        });
    }

    /* Unggah logo brand & pratinjau langsung sebelum disimpan. */
    (function initBrandLogo() {
        var input = $('[data-brand-logo-file]');
        var preview = $('[data-brand-logo-preview]');
        var remove = $('[data-remove-brand-logo]');
        var dropzone = $('[data-brand-logo-drop]');
        var browse = $('[data-brand-logo-browse]');
        var error = $('[data-brand-logo-error]');
        if (!input || !preview || !dropzone) { return; }

        var defaultSrc = preview.getAttribute('data-default-src') || preview.src;
        var fallbackSrc = preview.getAttribute('data-fallback-src') || defaultSrc;
        var objectUrl = '';
        var maxBytes = 3 * 1024 * 1024;

        function showError(message) {
            if (!error) { return; }
            error.textContent = message;
            error.hidden = !message;
        }

        function releasePreview() {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = '';
            }
        }

        function acceptFile(file) {
            if (!file) { return false; }
            if (!/^image\/(png|jpeg|webp)$/i.test(file.type)) {
                showError('Gunakan file PNG, JPG, atau WEBP.');
                return false;
            }
            if (file.size > maxBytes) {
                showError('Ukuran logo maksimal 3 MB.');
                return false;
            }

            showError('');
            if (remove) { remove.checked = false; }
            try {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            } catch (e) {
                // Input browse tetap dapat digunakan bila browser tidak mendukung DataTransfer.
            }
            input.dispatchEvent(new Event('change', { bubbles: true }));
            return true;
        }

        input.addEventListener('change', function () {
            if (!input.files || !input.files[0]) { return; }
            var file = input.files[0];
            if (!/^image\/(png|jpeg|webp)$/i.test(file.type) || file.size > maxBytes) {
                input.value = '';
                showError(file.size > maxBytes ? 'Ukuran logo maksimal 3 MB.' : 'Gunakan file PNG, JPG, atau WEBP.');
                return;
            }
            showError('');
            if (remove) { remove.checked = false; }
            releasePreview();
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
        });

        if (browse) {
            browse.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                input.click();
            });
        }
        dropzone.addEventListener('click', function (event) {
            if (event.target === input || event.target.closest('[data-brand-logo-browse]') || event.target.closest('[data-remove-brand-logo]')) { return; }
            input.click();
        });

        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'dragend'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            event.preventDefault();
            dropzone.classList.remove('is-dragover');
            var files = event.dataTransfer && event.dataTransfer.files;
            if (files && files.length) { acceptFile(files[0]); }
        });
        document.addEventListener('paste', function (event) {
            if (!dropzone.contains(document.activeElement)) { return; }
            var items = event.clipboardData && event.clipboardData.items;
            if (!items) { return; }
            for (var i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.indexOf('image/') === 0) {
                    var file = items[i].getAsFile();
                    if (file) {
                        event.preventDefault();
                        acceptFile(file);
                    }
                    return;
                }
            }
        });

        if (remove) {
            remove.addEventListener('change', function () {
                if (remove.checked) {
                    input.value = '';
                    releasePreview();
                    preview.src = fallbackSrc;
                } else {
                    preview.src = defaultSrc;
                }
            });
        }

        if (form) {
            form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    releasePreview();
                    preview.src = defaultSrc;
                }, 0);
            });
        }
    })();

    $$('[data-preview]').forEach(function (btn) {
        btn.addEventListener('click', function () { openPreview(btn.getAttribute('data-preview')); });
    });

    $$('[data-close-preview]').forEach(function (el) {
        el.addEventListener('click', closePreview);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.hidden) { closePreview(); }
    });

    window.addEventListener('beforeunload', function (e) {
        if (!dirty) { return; }
        e.preventDefault();
        e.returnValue = '';
    });
})();
