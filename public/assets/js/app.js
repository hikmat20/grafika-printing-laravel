/* app.js — perilaku UI ringan untuk template Grafika (tanpa framework).
 * Dropdown, menu mobile, slider banner/testimoni, tab, FAQ, konfigurator harga, tombol ke atas. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var rupiah = function (n) { return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

  function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }

  /* Dropdown navigasi */
  function closeDropdowns(except) {
    $$('.has-dropdown.is-open').forEach(function (li) {
      if (li === except) return;
      li.classList.remove('is-open');
      var b = $('.nav-toggle', li); if (b) b.setAttribute('aria-expanded', 'false');
    });
  }
  $$('.has-dropdown > .nav-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var li = btn.parentElement, open = !li.classList.contains('is-open');
      closeDropdowns(li);
      li.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.has-dropdown')) closeDropdowns(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDropdowns(); setMenu(false); } });

  /* Menu mobile */
  var menu = $('#mobile-menu'), overlay = $('#mobile-overlay'), openBtn = $('#menu-open');
  function setMenu(open) {
    if (!menu) return;
    menu.classList.toggle('is-open', open);
    if (overlay) overlay.classList.toggle('is-open', open);
    if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.body.style.overflow = open ? 'hidden' : '';
  }
  if (openBtn) openBtn.addEventListener('click', function () { setMenu(true); });
  var closeBtn = $('#menu-close'); if (closeBtn) closeBtn.addEventListener('click', function () { setMenu(false); });
  if (overlay) overlay.addEventListener('click', function () { setMenu(false); });

  /* Slider (geser horizontal dengan scroll-snap) */
  $$('[data-slider]').forEach(function (root) {
    var track = $('.slider-track', root); if (!track) return;
    var slides = $$('.slide', track);
    var step = function () { var s = slides[0]; return s ? s.getBoundingClientRect().width + 16 : track.clientWidth; };
    var prev = $('[data-slider-prev]', root), next = $('[data-slider-next]', root);
    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
    var dots = $$('[data-banner-go]', root);
    dots.forEach(function (d) {
      d.addEventListener('click', function () { track.scrollTo({ left: slides[+d.getAttribute('data-banner-go')].offsetLeft - track.offsetLeft, behavior: 'smooth' }); });
    });
    function sync() {
      var i = 0, best = 1e9;
      slides.forEach(function (s, k) { var dist = Math.abs(s.offsetLeft - track.offsetLeft - track.scrollLeft); if (dist < best) { best = dist; i = k; } });
      dots.forEach(function (d, k) { if (k === i) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    }
    track.addEventListener('scroll', function () { window.requestAnimationFrame(sync); }, { passive: true });
    if (root.hasAttribute('data-banner') && slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      var timer = setInterval(function () {
        var atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        track.scrollTo({ left: atEnd ? 0 : track.scrollLeft + step(), behavior: 'smooth' });
      }, 6000);
      ['pointerdown', 'focusin', 'mouseenter'].forEach(function (ev) { root.addEventListener(ev, function () { clearInterval(timer); }, { once: true }); });
    }
  });

  /* Tab */
  $$('[data-tabs]').forEach(function (root) {
    var btns = $$('.tab-btn', root), panels = $$('.tab-panel', root);
    btns.forEach(function (b, i) {
      b.addEventListener('click', function () {
        btns.forEach(function (x, k) { x.setAttribute('aria-selected', k === i ? 'true' : 'false'); x.tabIndex = k === i ? 0 : -1; });
        panels.forEach(function (p, k) { p.hidden = k !== i; });
      });
    });
  });

  /* FAQ */
  $$('.faq-q').forEach(function (q) {
    q.addEventListener('click', function () {
      var item = q.closest('.faq-item'), open = !item.classList.contains('is-open');
      item.classList.toggle('is-open', open);
      q.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  /* Marquee: jeda gerakan */
  var mt = $('[data-marquee-toggle]');
  if (mt) mt.addEventListener('click', function () {
    var m = mt.closest('section').querySelector('.marquee'), p = !m.classList.contains('is-paused');
    m.classList.toggle('is-paused', p); mt.setAttribute('aria-pressed', p ? 'true' : 'false');
    mt.textContent = p ? 'Putar gerakan' : 'Jeda gerakan';
  });

  /* Konfigurator harga di halaman layanan */
  var cfg = $('[data-config]');
  if (cfg) {
    var base = +cfg.getAttribute('data-base') || 0, prices = {};
    try { prices = JSON.parse(cfg.getAttribute('data-prices') || '{}'); } catch (e) {}
    var qtyEl = $('[data-cfg-qty]', cfg), unitEl = $('[data-cfg-unit]', cfg), totalEl = $('[data-cfg-total]', cfg);
    var calc = function () {
      var unit = base;
      $$('input[type=radio]:checked', cfg).forEach(function (r) {
        var k = r.getAttribute('data-opt') + '||' + r.value; if (prices[k]) unit += +prices[k];
      });
      var qty = Math.max(1, parseInt(qtyEl && qtyEl.value, 10) || 1);
      if (unitEl) unitEl.textContent = rupiah(unit);
      if (totalEl) totalEl.textContent = rupiah(unit * qty);
    };
    cfg.addEventListener('change', calc); if (qtyEl) qtyEl.addEventListener('input', calc); calc();
  }

  /* Tombol ke atas */
  var top = $('#to-top');
  if (top) {
    window.addEventListener('scroll', function () { top.classList.toggle('is-shown', window.scrollY > 600); }, { passive: true });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  /* Hapus toast pemberitahuan keranjang setelah beberapa detik */
  var toast = $('.cart-toast');
  if (toast) setTimeout(function () { toast.remove(); }, 4500);

  icons();
})();
