/* ==========================================================================
   admin-ops.js — Bagian Operasional (Dasbor, Pesanan, Pesan Kontak)
   - Grafik: batang (pesanan/hari), area (pendapatan), donut (status)
   - Daftar batang horizontal untuk layanan terlaris
   - Pintasan keyboard untuk mencari & kembali ke atas
   ========================================================================== */
(function () {
    'use strict';

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    var PALETTE = ['#1A6FEB', '#F59E0B', '#7C3AED', '#22A06B', '#E2483D', '#0EA5E9'];

    function readSeries(el) {
        if (el._series) { return el._series; }
        var raw = el.getAttribute('data-series') || '[]';
        var data = [];
        try { data = JSON.parse(raw); } catch (e) { data = []; }
        el._series = Array.isArray(data) ? data : [];
        return el._series;
    }

    function formatRupiahCompact(value) {
        var n = Number(value) || 0;
        if (Math.abs(n) >= 1e9) { return (n / 1e9).toFixed(1).replace('.', ',') + ' M'; }
        if (Math.abs(n) >= 1e6) { return (n / 1e6).toFixed(1).replace('.', ',') + ' jt'; }
        if (Math.abs(n) >= 1e3) { return Math.round(n / 1e3) + ' rb'; }
        return String(n);
    }

    function formatNumber(value) {
        return (Number(value) || 0).toLocaleString('id-ID');
    }

    function niceMax(value) {
        if (value <= 0) { return 4; }
        var exp = Math.pow(10, Math.floor(Math.log10(value)));
        var f = value / exp;
        var step = f <= 1 ? 1 : (f <= 2 ? 2 : (f <= 5 ? 5 : 10));
        return step * exp;
    }

    function gradientId() {
        return 'opsGrad' + Math.random().toString(36).slice(2, 8);
    }

    /* ======================================================================
       Grafik batang: pesanan per hari
       ====================================================================== */
    function renderBar(el) {
        var series = readSeries(el);
        var width = Math.max(el.clientWidth || 640, 260);
        var height = Number(el.getAttribute('data-height')) || 230;
        var pad = { top: 16, right: 8, bottom: 30, left: 38 };
        var plotW = Math.max(width - pad.left - pad.right, 40);
        var plotH = Math.max(height - pad.top - pad.bottom, 40);

        var values = series.map(function (d) { return Number(d.value) || 0; });
        var max = niceMax(Math.max.apply(null, values.concat([0])));
        var n = series.length || 1;
        var step = plotW / n;
        var barW = Math.min(Math.max(step * 0.6, 4), 34);
        var formatter = el.getAttribute('data-format') === 'rupiah' ? formatRupiahCompact : formatNumber;

        var parts = [];
        parts.push('<svg viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="' +
            (el.getAttribute('data-label') || 'Grafik batang') + '">');

        /* Garis bantu + label sumbu Y */
        for (var t = 0; t <= 4; t++) {
            var val = (max / 4) * t;
            var y = pad.top + plotH - (plotH * t / 4);
            parts.push('<line class="grid-line" x1="' + pad.left + '" y1="' + y.toFixed(1) +
                '" x2="' + (pad.left + plotW) + '" y2="' + y.toFixed(1) + '"></line>');
            parts.push('<text class="axis-label" x="' + (pad.left - 8) + '" y="' + (y + 3.5).toFixed(1) +
                '" text-anchor="end">' + formatter(val) + '</text>');
        }

        if (!values.some(function (v) { return v > 0; })) {
            parts.push('<text class="ops-chart-note" x="' + (pad.left + plotW / 2) + '" y="' +
                (pad.top + plotH / 2) + '">Belum ada data pada periode ini</text>');
        }

        var labelEvery = Math.ceil(n / 7);
        series.forEach(function (d, i) {
            var v = Number(d.value) || 0;
            var h = max > 0 ? (v / max) * plotH : 0;
            var x = pad.left + step * i + (step - barW) / 2;
            var y = pad.top + plotH - h;
            if (v > 0) {
                parts.push('<rect class="bar" x="' + x.toFixed(1) + '" y="' + y.toFixed(1) +
                    '" width="' + barW.toFixed(1) + '" height="' + Math.max(h, 2).toFixed(1) +
                    '" rx="4"><title>' + d.label + ': ' + formatter(v) + '</title></rect>');
            }
            if (i % labelEvery === 0) {
                parts.push('<text class="axis-label" x="' + (x + barW / 2).toFixed(1) + '" y="' +
                    (pad.top + plotH + 16) + '" text-anchor="middle">' + (d.label || '') + '</text>');
            }
        });

        parts.push('</svg>');
        el.innerHTML = parts.join('');
    }

    /* ======================================================================
       Grafik area: pendapatan per hari
       ====================================================================== */
    function renderArea(el) {
        var series = readSeries(el);
        var width = Math.max(el.clientWidth || 640, 260);
        var height = Number(el.getAttribute('data-height')) || 230;
        var pad = { top: 16, right: 10, bottom: 30, left: 48 };
        var plotW = Math.max(width - pad.left - pad.right, 40);
        var plotH = Math.max(height - pad.top - pad.bottom, 40);

        var values = series.map(function (d) { return Number(d.value) || 0; });
        var max = niceMax(Math.max.apply(null, values.concat([0])));
        var n = series.length || 1;
        var id = gradientId();

        var points = series.map(function (d, i) {
            var v = Number(d.value) || 0;
            var x = pad.left + (n === 1 ? plotW / 2 : (plotW * i) / (n - 1));
            var y = pad.top + plotH - (max > 0 ? (v / max) * plotH : 0);
            return { x: x, y: y, v: v, label: d.label };
        });

        var parts = [];
        parts.push('<svg viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="' +
            (el.getAttribute('data-label') || 'Grafik area') + '">');
        parts.push('<defs><linearGradient id="' + id + '" x1="0" y1="0" x2="0" y2="1">' +
            '<stop offset="0%" stop-color="#1A6FEB" stop-opacity=".28"></stop>' +
            '<stop offset="100%" stop-color="#1A6FEB" stop-opacity=".02"></stop>' +
            '</linearGradient></defs>');

        for (var t = 0; t <= 4; t++) {
            var val = (max / 4) * t;
            var y = pad.top + plotH - (plotH * t / 4);
            parts.push('<line class="grid-line" x1="' + pad.left + '" y1="' + y.toFixed(1) +
                '" x2="' + (pad.left + plotW) + '" y2="' + y.toFixed(1) + '"></line>');
            parts.push('<text class="axis-label" x="' + (pad.left - 8) + '" y="' + (y + 3.5).toFixed(1) +
                '" text-anchor="end">' + formatRupiahCompact(val) + '</text>');
        }

        var line = points.map(function (p, i) {
            return (i === 0 ? 'M' : 'L') + p.x.toFixed(1) + ' ' + p.y.toFixed(1);
        }).join(' ');
        var area = line + ' L' + (pad.left + plotW).toFixed(1) + ' ' + (pad.top + plotH) +
            ' L' + (pad.left).toFixed(1) + ' ' + (pad.top + plotH) + ' Z';

        if (points.length) {
            parts.push('<path class="area-fill" d="' + area + '" fill="url(#' + id + ')"></path>');
            parts.push('<path class="area-line" d="' + line + '"></path>');
            points.forEach(function (p) {
                parts.push('<circle class="area-dot" cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) +
                    '" r="3.5"><title>' + p.label + ': ' + formatRupiahCompact(p.v) + '</title></circle>');
            });
        } else {
            parts.push('<text class="ops-chart-note" x="' + (pad.left + plotW / 2) + '" y="' +
                (pad.top + plotH / 2) + '">Belum ada data pada periode ini</text>');
        }

        var labelEvery = Math.ceil(n / 6);
        points.forEach(function (p, i) {
            if (i % labelEvery === 0) {
                parts.push('<text class="axis-label" x="' + p.x.toFixed(1) + '" y="' +
                    (pad.top + plotH + 16) + '" text-anchor="middle">' + (p.label || '') + '</text>');
            }
        });

        parts.push('</svg>');
        el.innerHTML = parts.join('');
    }

    /* ======================================================================
       Grafik donut: distribusi status
       ====================================================================== */
    function renderDonut(el) {
        var series = readSeries(el).filter(function (d) { return (Number(d.value) || 0) > 0; });
        var total = series.reduce(function (sum, d) { return sum + (Number(d.value) || 0); }, 0);

        var donut = el.querySelector('.ops-donut');
        var center = el.querySelector('[data-donut-total]');
        if (!donut) { return; }

        if (!total) {
            donut.style.background = 'conic-gradient(#E6EDF7 0 100%)';
            if (center) { center.textContent = '0'; }
            return;
        }

        var cursor = 0;
        var stops = series.map(function (d, i) {
            var pct = (Number(d.value) || 0) / total * 100;
            var from = cursor;
            cursor += pct;
            var color = d.color || PALETTE[i % PALETTE.length];
            return color + ' ' + from.toFixed(2) + '% ' + cursor.toFixed(2) + '%';
        });

        donut.style.background = 'conic-gradient(' + stops.join(', ') + ')';
        if (center) { center.textContent = formatNumber(total); }

        var label = el.querySelector('[data-donut-label]');
        if (label) { label.textContent = el.getAttribute('data-center-label') || 'Total'; }
    }

    /* ======================================================================
       Render semua grafik
       ====================================================================== */
    function renderCharts() {
        $$('[data-chart]').forEach(function (el) {
            var kind = el.getAttribute('data-chart');
            if (kind === 'bar') { renderBar(el); }
            if (kind === 'area') { renderArea(el); }
            if (kind === 'donut') { renderDonut(el); }
        });
    }

    var resizeTimer = null;
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(renderCharts, 220);
    });

    /* ======================================================================
       Pintasan keyboard
       ====================================================================== */
    function isTyping(target) {
        if (!target) { return false; }
        var tag = (target.tagName || '').toLowerCase();
        return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
    }

    document.addEventListener('keydown', function (event) {
        if (event.metaKey || event.ctrlKey || event.altKey || isTyping(event.target)) { return; }

        /* "/" — fokus ke kotak pencarian */
        if (event.key === '/') {
            var search = $('[data-crud-search]');
            if (search) {
                event.preventDefault();
                search.focus();
                search.select();
            }
            return;
        }

        /* "Escape" — bersihkan pencarian bila sedang aktif */
        if (event.key === 'Escape') {
            var active = document.activeElement;
            if (active && active.matches && active.matches('[data-crud-search]') && active.value) {
                active.value = '';
                active.form && active.form.requestSubmit ? active.form.requestSubmit() : active.form.submit();
            }
        }
    });

    /* ======================================================================
       Inisialisasi
       ====================================================================== */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderCharts);
    } else {
        renderCharts();
    }
})();
