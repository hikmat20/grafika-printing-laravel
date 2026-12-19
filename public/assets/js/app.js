/* app.js — perilaku UI ringan untuk template Grafika (tanpa framework).
 * Dropdown, menu mobile, slider banner/testimoni, tab, FAQ, konfigurator harga, tombol ke atas. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var rupiah = function (n) { return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

  function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }

  document.addEventListener('click', function (event) {
    var step = event.target.closest('[data-cart-qty-step]');
    if (!step) return;
    var form = step.closest('.qty-form'), input = form && form.querySelector('input[name="qty"]');
    if (!form || !input || form.hasAttribute('data-qty-ajax')) return; // keranjang menangani sendiri
    var min = parseInt(input.min, 10) || 0;
    var max = parseInt(input.max, 10) || 999;
    var current = parseInt(input.value, 10) || 0;
    input.value = Math.min(max, Math.max(min, current + (parseInt(step.dataset.cartQtyStep, 10) || 0)));
    if (form.requestSubmit) form.requestSubmit();
    else form.submit();
  });
  document.addEventListener('change', function (event) {
    var input = event.target.closest('.qty-form input[name="qty"]');
    if (!input) return;
    var form = input.closest('.qty-form');
    if (form && !form.hasAttribute('data-qty-ajax') && form.requestSubmit) form.requestSubmit();
  });

  /* Select filter/sortir: kirim formulir otomatis saat pilihan berubah */
  $$('[data-auto-submit]').forEach(function (select) {
    select.addEventListener('change', function () {
      var form = select.form;
      if (!form) return;
      if (form.requestSubmit) form.requestSubmit();
      else form.submit();
    });
  });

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
      slides.forEach(function (slide, k) { slide.classList.toggle('is-active', k === i); });
      dots.forEach(function (d, k) { if (k === i) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    }
    track.addEventListener('scroll', function () { window.requestAnimationFrame(sync); }, { passive: true });
    sync();
    if (root.hasAttribute('data-banner') && slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      var timer;
      var advance = function () {
        var atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        track.scrollTo({ left: atEnd ? 0 : track.scrollLeft + step(), behavior: 'smooth' });
        timer = setTimeout(tick, 6000);
      };
      var tick = function () {
        // Slide video menunggu sampai videonya selesai sekali putar (paling lama 30 detik).
        var video = $$('.slide.is-active .banner-video', track).filter(function (v) { return !v.paused; })[0];
        var left = video && isFinite(video.duration) ? (video.duration - video.currentTime) * 1000 : 0;
        if (left > 0 && video.duration > 6) timer = setTimeout(advance, Math.min(left, 24000));
        else advance();
      };
      timer = setTimeout(tick, 6000);
      ['pointerdown', 'focusin', 'mouseenter'].forEach(function (ev) { root.addEventListener(ev, function () { clearTimeout(timer); }, { once: true }); });
    }
  });

  /* Video banner: dimuat dan diputar (tanpa suara, berulang) hanya saat slide terlihat */
  var bannerVideos = $$('[data-banner-video]');
  if (bannerVideos.length && 'IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var bannerVideoObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        var video = entry.target;
        if (!entry.isIntersecting) { video.pause(); return; }
        // Video perangkat lain disembunyikan CSS (display: none) sehingga tidak pernah terlihat dan tidak dimuat.
        if (!video.getAttribute('src')) video.src = video.getAttribute('data-banner-video');
        else { try { video.currentTime = 0; } catch (e) {} }
        video.muted = true;
        var play = video.play();
        if (play && play.catch) play.catch(function () { /* Autoplay ditolak: gambar tetap tampil. */ });
      });
    }, { threshold: 0.5 });
    bannerVideos.forEach(function (video) { bannerVideoObserver.observe(video); });
  } else {
    // Animasi dikurangi / browser lama: tampilkan bingkai pertama tanpa memutar.
    bannerVideos.forEach(function (video) {
      video.preload = 'metadata';
      video.src = video.getAttribute('data-banner-video') + '#t=0.1';
    });
  }

  /* Kategori bulat: geser satu item per tombol */
  $$('[data-round-slider]').forEach(function (root) {
    var track = $('[data-round-track]', root); if (!track) return;
    var item = $('.category-round-item', track);
    var step = function () { return item ? item.getBoundingClientRect().width + 16 : track.clientWidth; };
    var prev = $('[data-round-prev]', root), next = $('[data-round-next]', root);
    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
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
  var mobileOrderPanel = null, mobileOrderBackdrop = null, orderTrigger = null;
  var closeOrderPanel = function (restoreFocus) {
    if (!mobileOrderPanel) return;
    mobileOrderPanel.classList.remove('is-mobile-open');
    mobileOrderPanel.removeAttribute('data-order-intent');
    mobileOrderPanel.setAttribute('aria-hidden', 'true');
    mobileOrderPanel.removeAttribute('role');
    mobileOrderPanel.removeAttribute('aria-modal');
    if (mobileOrderBackdrop) mobileOrderBackdrop.classList.remove('is-visible');
    document.body.classList.remove('order-panel-open');
    if (restoreFocus && orderTrigger) orderTrigger.focus({ preventScroll: true });
  };
  if (cfg) {
    var base = +cfg.getAttribute('data-base') || 0, prices = {}, variantPrices = {};
    try { prices = JSON.parse(cfg.getAttribute('data-prices') || '{}'); } catch (e) {}
    try { variantPrices = JSON.parse(cfg.getAttribute('data-variant-prices') || '{}'); } catch (e) {}
    var qtyEl = $('[data-cfg-qty]', cfg), unitEl = $('[data-cfg-unit]', cfg), totalEl = $('[data-cfg-total]', cfg);
    var calc = function () {
      var selected = $$('input[type=radio]:checked', cfg).map(function (radio) { return radio.value; });
      var key = JSON.stringify(selected);
      var unit = Object.prototype.hasOwnProperty.call(variantPrices, key) ? +variantPrices[key] : base;
      if (!Object.prototype.hasOwnProperty.call(variantPrices, key)) {
        $$('input[type=radio]:checked', cfg).forEach(function (r) {
          var k = r.getAttribute('data-opt') + '||' + r.value; if (prices[k]) unit += +prices[k];
        });
      }
      var qty = Math.max(1, parseInt(qtyEl && qtyEl.value, 10) || 1);
      if (unitEl) unitEl.textContent = rupiah(unit);
      if (totalEl) totalEl.textContent = rupiah(unit * qty);
      var mobileBuyPrice = $('[data-mobile-buy-price]');
      if (mobileBuyPrice) mobileBuyPrice.textContent = rupiah(unit * qty);
    };
    cfg.addEventListener('change', calc); if (qtyEl) qtyEl.addEventListener('input', calc);
    cfg.addEventListener('click', function (event) {
      var stepButton = event.target.closest('[data-qty-step]');
      if (!stepButton || !qtyEl || !cfg.contains(stepButton)) return;
      var min = parseInt(qtyEl.min, 10) || 1;
      var max = parseInt(qtyEl.max, 10) || 999;
      var current = parseInt(qtyEl.value, 10) || min;
      qtyEl.value = Math.min(max, Math.max(min, current + (parseInt(stepButton.getAttribute('data-qty-step'), 10) || 0)));
      qtyEl.dispatchEvent(new Event('input', { bubbles: true }));
    });
    calc();

    var orderPanel = cfg.closest('[data-order-panel]');
    var orderBackdrop = document.querySelector('.mobile-order-backdrop');
    var openOrderButtons = $$('[data-open-order]');
    var closeOrderButtons = $$('[data-close-order]');
    mobileOrderPanel = orderPanel;
    mobileOrderBackdrop = orderBackdrop;
    if (orderPanel && orderBackdrop && openOrderButtons.length) {
      var showOrderPanel = function (event) {
        orderTrigger = event.currentTarget;
        orderPanel.setAttribute('data-order-intent', orderTrigger.getAttribute('data-order-intent') || 'cart');
        orderPanel.classList.add('is-mobile-open');
        orderPanel.setAttribute('aria-hidden', 'false');
        orderPanel.setAttribute('role', 'dialog');
        orderPanel.setAttribute('aria-modal', 'true');
        orderBackdrop.classList.add('is-visible');
        document.body.classList.add('order-panel-open');
        var firstControl = orderPanel.querySelector('input:not([type=hidden]), button');
        if (firstControl) firstControl.focus({ preventScroll: true });
      };
      openOrderButtons.forEach(function (button) { button.addEventListener('click', showOrderPanel); });
      closeOrderButtons.forEach(function (button) {
        button.addEventListener('click', function () { closeOrderPanel(true); });
      });
      orderBackdrop.addEventListener('click', function () { closeOrderPanel(true); });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && orderPanel.classList.contains('is-mobile-open')) closeOrderPanel(true);
      });
      window.matchMedia('(min-width: 992px)').addEventListener('change', function (event) {
        if (event.matches) closeOrderPanel(false);
      });
    }
  }

  function animateIntoCart(form) {
    var target = $('.header-cart .hc-ico') || $('.header-cart');
    var serviceCard = form.closest('.service-card');
    var source = (serviceCard && $('.card-media img', serviceCard)) || $('.detail-media img');
    if (!target || !source || !source.getBoundingClientRect || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return Promise.resolve();
    }
    var from = source.getBoundingClientRect(), to = target.getBoundingClientRect();
    if (!from.width || !to.width) return Promise.resolve();
    var flyer = document.createElement('img');
    flyer.src = source.currentSrc || source.src;
    flyer.alt = '';
    flyer.setAttribute('aria-hidden', 'true');
    flyer.className = 'cart-flyer';
    flyer.style.left = (from.left + from.width / 2 - 24) + 'px';
    flyer.style.top = (from.top + from.height / 2 - 24) + 'px';
    document.body.appendChild(flyer);
    var dx = to.left + to.width / 2 - (from.left + from.width / 2);
    var dy = to.top + to.height / 2 - (from.top + from.height / 2);
    var animation = flyer.animate([
      { transform: 'translate3d(0,0,0) scale(1) rotate(0deg)', opacity: 1, offset: 0 },
      { transform: 'translate3d(' + (dx * .48) + 'px,' + (dy * .48 - 90) + 'px,0) scale(.72) rotate(180deg)', opacity: 1, offset: .58 },
      { transform: 'translate3d(' + dx + 'px,' + dy + 'px,0) scale(.18) rotate(360deg)', opacity: .25, offset: 1 }
    ], { duration: 760, easing: 'cubic-bezier(.2,.75,.35,1)', fill: 'forwards' });
    return animation.finished.catch(function () {}).then(function () {
      flyer.remove();
      target.classList.remove('is-cart-bounce');
      void target.offsetWidth;
      target.classList.add('is-cart-bounce');
      window.setTimeout(function () { target.classList.remove('is-cart-bounce'); }, 600);
    });
  }

  function showCartToast(message) {
    var previous = $('.cart-toast');
    if (previous) previous.remove();
    var toast = document.createElement('div');
    toast.className = 'cart-toast is-compact';
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    var text = document.createElement('span');
    text.textContent = message || 'Berhasil masuk keranjang.';
    var link = document.createElement('a');
    link.href = ($('.header-cart') || {}).href || '/keranjang';
    link.textContent = 'Lihat keranjang';
    toast.append(text, link);
    document.body.appendChild(toast);
    window.setTimeout(function () {
      toast.classList.add('is-leaving');
      window.setTimeout(function () { toast.remove(); }, 250);
    }, 3000);
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches || !form.matches('form[data-cart-add], form[data-config]')) return;
    event.preventDefault();
    if (form.dataset.cartSubmitting === 'true') return;

    var submitter = event.submitter;
    var payload = new FormData(form);
    if (submitter && submitter.name) payload.set(submitter.name, submitter.value);
    form.dataset.cartSubmitting = 'true';
    form.setAttribute('aria-busy', 'true');
    if (submitter) submitter.disabled = true;

    fetch(form.action, {
      method: 'POST',
      body: payload,
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    }).then(function (response) {
      return response.json().then(function (data) {
        if (!response.ok) {
          var errors = data.errors || {};
          var message = Object.keys(errors).length ? errors[Object.keys(errors)[0]][0] : 'Layanan gagal ditambahkan. Periksa pilihan Anda.';
          throw new Error(message);
        }
        return data;
      });
    }).then(function (data) {
      var countBadge = $('[data-cart-count]');
      var cartTotal = $('[data-cart-total]');
      if (countBadge) {
        countBadge.textContent = data.count;
        countBadge.hidden = Number(data.count) < 1;
      }
      if (cartTotal) cartTotal.textContent = rupiah(data.total);

      if (form.hasAttribute('data-config') && mobileOrderPanel && mobileOrderPanel.classList.contains('is-mobile-open')) {
        closeOrderPanel(false);
      }
      var flight = animateIntoCart(form);
      if (data.redirect) {
        flight.then(function () { window.location.assign(data.redirect); });
      } else {
        showCartToast(data.message);
      }
    }).catch(function (error) {
      showCartToast(error.message || 'Koneksi bermasalah. Silakan coba lagi.');
    }).finally(function () {
      delete form.dataset.cartSubmitting;
      form.removeAttribute('aria-busy');
      if (submitter) submitter.disabled = false;
    });
  });

  /* Tombol ke atas */
  var top = $('#to-top');
  if (top) {
    window.addEventListener('scroll', function () { top.classList.toggle('is-shown', window.scrollY > 600); }, { passive: true });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  /* Hapus toast pemberitahuan keranjang setelah beberapa detik */
  var toast = $('.cart-toast');
  if (toast) setTimeout(function () { toast.remove(); }, 4500);

  /* Video promosi gaya story: beberapa segmen diputar berurutan */
  var previewVideos = [];
  var storyRoot = document.getElementById('promo-story');
  if (storyRoot) {
    var stories = [];
    try { stories = JSON.parse(storyRoot.getAttribute('data-stories') || '[]'); } catch (error) { stories = []; }

    var storyFrame = $('[data-story-frame]', storyRoot);
    var storyPlayer = $('[data-story-video]', storyRoot);
    var storyImage = $('[data-story-image]', storyRoot);
    var storyBars = $('[data-story-bars]', storyRoot);
    var storyTitle = $('#promo-story-title', storyRoot);
    var storyDesc = $('[data-story-desc]', storyRoot);
    var storyCaption = $('[data-story-caption]', storyRoot);
    var storyLink = $('[data-story-link]', storyRoot);
    var storyBlur = $('[data-story-blur]', storyRoot);
    var storyBuffering = $('[data-story-buffering]', storyRoot);
    var storyMute = $('[data-story-mute]', storyRoot);
    var storyTrigger = null;
    var storyIndex = 0;
    var itemIndex = 0;
    var storyMuted = false;
    var storyTurning = false;
    var narrowScreen = window.matchMedia('(max-width: 767px)');

    // Gambar story diputar otomatis dengan durasi tetap, seperti story Instagram.
    var imageDuration = 5000;
    var imageProgress = 0;
    var imageStartedAt = 0;
    var imageFrame = null;
    var imagePlaying = false;

    var currentItem = function () {
      var story = stories[storyIndex];
      return story && story.items ? story.items[itemIndex] : null;
    };

    var isImageItem = function () {
      var item = currentItem();
      return !!item && (item.type === 'image' || (!item.desktop && !item.mobile && item.image));
    };

    var stopImageTimer = function () {
      if (imageFrame) cancelAnimationFrame(imageFrame);
      imageFrame = null;
      imagePlaying = false;
    };

    var tickImage = function () {
      if (!isImageItem()) { stopImageTimer(); return; }
      var ratio = (performance.now() - imageStartedAt) / imageDuration;
      imageProgress = Math.max(0, Math.min(1, ratio));
      setBarProgress(itemIndex, imageProgress);
      if (imageProgress >= 1) {
        imageFrame = null;
        imagePlaying = false;
        nextStoryItem();
        return;
      }
      imageFrame = requestAnimationFrame(tickImage);
    };

    var startImageTimer = function (fromStart) {
      if (!isImageItem()) return;
      stopImageTimer();
      if (fromStart) imageProgress = 0;
      setBarProgress(itemIndex, imageProgress);
      imageStartedAt = performance.now() - (imageProgress * imageDuration);
      imagePlaying = true;
      imageFrame = requestAnimationFrame(tickImage);
    };

    var pauseCurrent = function () {
      if (isImageItem()) {
        stopImageTimer();
        return;
      }
      if (storyPlayer) storyPlayer.pause();
    };

    var resumeCurrent = function () {
      if (isImageItem()) {
        if (!imagePlaying && imageProgress < 1) startImageTimer(false);
        return;
      }
      playStory();
    };

    var storySource = function (item) {
      if (!item) return '';
      return narrowScreen.matches && item.mobile ? item.mobile : (item.desktop || item.mobile || '');
    };

    var setBarProgress = function (index, ratio) {
      var fill = storyBars ? storyBars.querySelector('[data-story-fill="' + index + '"]') : null;
      if (fill) fill.style.transform = 'scaleX(' + Math.max(0, Math.min(1, ratio)) + ')';
    };

    var renderBars = function (story) {
      if (!storyBars) return;
      storyBars.innerHTML = '';
      story.items.forEach(function (item, index) {
        var bar = document.createElement('span');
        bar.className = 'promo-story-bar';
        var fill = document.createElement('span');
        fill.className = 'promo-story-bar-fill';
        fill.setAttribute('data-story-fill', index);
        fill.style.transform = 'scaleX(0)';
        bar.appendChild(fill);
        storyBars.appendChild(bar);
      });
    };

    var syncMuteIcon = function () {
      // Ikon Lucide adalah <svg>; ambil ulang karena placeholder <i> diganti saat createIcons().
      // Properti .hidden juga tidak berlaku pada SVG, jadi atur atributnya.
      var toggleIcon = function (selector, show) {
        var icon = $(selector, storyRoot);
        if (!icon) return;
        if (show) icon.removeAttribute('hidden');
        else icon.setAttribute('hidden', '');
      };
      toggleIcon('[data-story-mute-off]', storyMuted);
      toggleIcon('[data-story-mute-on]', !storyMuted);
      if (storyMute) {
        storyMute.setAttribute('aria-label', storyMuted ? 'Nyalakan suara' : 'Matikan suara');
        storyMute.setAttribute('aria-pressed', storyMuted ? 'true' : 'false');
      }
    };

    var setBuffering = function (visible) {
      if (storyBuffering) storyBuffering.hidden = !visible;
    };

    // Putar video; bila browser menolak karena kebijakan suara, coba lagi dalam mode bisu.
    var playStory = function () {
      if (!storyPlayer) return;
      var attempt = storyPlayer.play();
      if (attempt && attempt.catch) {
        attempt.catch(function () {
          if (storyPlayer.muted) return;
          storyMuted = true;
          storyPlayer.muted = true;
          syncMuteIcon();
          var retry = storyPlayer.play();
          if (retry && retry.catch) retry.catch(function () {});
        });
      }
    };

    var loadStoryItem = function () {
      var story = stories[storyIndex];
      if (!story || !story.items[itemIndex]) return;
      var item = story.items[itemIndex];
      var isImage = isImageItem();
      var src = isImage ? '' : storySource(item);

      storyTitle.textContent = story.title || 'Video Promosi';
      storyDesc.textContent = story.description || '';
      storyDesc.hidden = !storyDesc.textContent;
      storyCaption.textContent = item.caption || '';
      storyCaption.hidden = !storyCaption.textContent;
      storyLink.href = story.link || '#';
      storyLink.hidden = !story.link;
      if (storyMute) storyMute.hidden = isImage;

      var poster = item.poster || story.poster || item.image || '';
      if (poster) {
        storyBlur.style.backgroundImage = 'url("' + poster.replace(/"/g, '\\"') + '")';
      } else {
        storyBlur.style.backgroundImage = 'none';
      }

      stopImageTimer();

      if (isImage) {
        setBuffering(false);
        if (storyPlayer) {
          storyPlayer.pause();
          storyPlayer.removeAttribute('src');
          storyPlayer.removeAttribute('poster');
          storyPlayer.load();
          storyPlayer.hidden = true;
        }
        if (storyImage) {
          storyImage.hidden = false;
          storyImage.src = item.image;
          storyImage.alt = item.caption || story.title || '';
        }
        setBarProgress(itemIndex, 0);
        startImageTimer(true);
        return;
      }

      if (storyImage) {
        storyImage.hidden = true;
        storyImage.removeAttribute('src');
      }
      if (storyPlayer) {
        storyPlayer.hidden = false;
        if (poster) storyPlayer.setAttribute('poster', poster);
        else storyPlayer.removeAttribute('poster');
        storyPlayer.muted = storyMuted;
      }
      syncMuteIcon();
      if (!src) return;

      setBuffering(true);
      storyPlayer.src = src;
      storyPlayer.load();
      playStory();
    };

    var showStoryItem = function (nextItem, autoplay) {
      var story = stories[storyIndex];
      if (!story) return;
      stopImageTimer();
      itemIndex = Math.max(0, Math.min(story.items.length - 1, nextItem));
      for (var i = 0; i < story.items.length; i++) {
        setBarProgress(i, i < itemIndex ? 1 : 0);
      }
      loadStoryItem();
      if (!autoplay) pauseCurrent();
    };

    var openStory = function (trigger, index) {
      if (!stories[index]) return;
      storyTrigger = trigger;
      storyIndex = index;
      itemIndex = 0;
      storyMuted = false;
      storyTurning = false;
      if (storyFrame && typeof storyFrame.getAnimations === 'function') {
        storyFrame.getAnimations().forEach(function (animation) { animation.cancel(); });
        storyFrame.style.transform = '';
      }
      renderBars(stories[index]);
      // Hentikan dan lepaskan semua preview kartu agar unduhan video story tidak berebut koneksi.
      previewVideos.forEach(function (preview) {
        preview.pause();
        preview.removeAttribute('src');
        preview.load();
      });
      // Tampilkan wadah lebih dulu; video di elemen hidden bisa ditolak atau ditunda browser.
      storyRoot.hidden = false;
      document.body.style.overflow = 'hidden';
      showStoryItem(0, true);
      var close = $('[data-story-close]', storyRoot);
      if (close) close.focus();
    };

    var closeStory = function () {
      if (storyRoot.hidden) return;
      stopImageTimer();
      if (storyPlayer) {
        storyPlayer.pause();
        storyPlayer.removeAttribute('src');
        storyPlayer.load();
      }
      if (storyImage) {
        storyImage.hidden = true;
        storyImage.removeAttribute('src');
      }
      // Hentikan animasi 3D yang mungkin masih berjalan agar bisa dibuka lagi dengan bersih.
      if (storyFrame && typeof storyFrame.getAnimations === 'function') {
        storyFrame.getAnimations().forEach(function (animation) { animation.cancel(); });
        storyFrame.style.transform = '';
      }
      storyTurning = false;
      storyRoot.hidden = true;
      setBuffering(false);
      document.body.style.overflow = '';
      if (storyTrigger && storyTrigger.focus) storyTrigger.focus();
      storyTrigger = null;
    };

    // Perpindahan antar produk: putaran 3D seperti sisi cube.
    var animateStoryChange = function (nextIndex, direction) {
      if (storyTurning || !stories[nextIndex]) return;
      var swap = function () {
        storyIndex = nextIndex;
        itemIndex = 0;
        renderBars(stories[storyIndex]);
        showStoryItem(0, true);
      };
      var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!storyFrame || typeof storyFrame.animate !== 'function' || reduceMotion) {
        swap();
        return;
      }

      storyTurning = true;
      pauseCurrent();
      var outAngle = direction === 'prev' ? 90 : -90;
      var inAngle = direction === 'prev' ? -90 : 90;

      var out = storyFrame.animate([
        { transform: 'rotateY(0deg)', opacity: 1 },
        { transform: 'rotateY(' + outAngle + 'deg)', opacity: .45 },
      ], { duration: 250, easing: 'cubic-bezier(.45, .05, .55, .95)', fill: 'forwards' });

      out.onfinish = function () {
        swap();
        var enter = storyFrame.animate([
          { transform: 'rotateY(' + inAngle + 'deg)', opacity: .45 },
          { transform: 'rotateY(0deg)', opacity: 1 },
        ], { duration: 300, easing: 'cubic-bezier(.2, .7, .3, 1)', fill: 'forwards' });

        enter.onfinish = function () {
          enter.cancel();
          out.cancel();
          storyFrame.style.transform = '';
          storyTurning = false;
        };
      };
    };

    var nextStoryItem = function () {
      if (storyTurning) return;
      var story = stories[storyIndex];
      if (!story) return;
      if (itemIndex < story.items.length - 1) {
        showStoryItem(itemIndex + 1, true);
      } else if (storyIndex < stories.length - 1) {
        animateStoryChange(storyIndex + 1, 'next');
      } else {
        closeStory();
      }
    };

    var prevStoryItem = function () {
      if (storyTurning) return;
      var story = stories[storyIndex];
      if (!story) return;
      if (itemIndex > 0) {
        showStoryItem(itemIndex - 1, true);
      } else if (storyIndex > 0) {
        animateStoryChange(storyIndex - 1, 'prev');
      } else {
        showStoryItem(0, true);
      }
    };

    $$('[data-story-open]').forEach(function (button) {
      button.addEventListener('click', function () {
        openStory(button, parseInt(button.getAttribute('data-story-index') || '0', 10));
      });
    });
    $$('[data-story-close]', storyRoot).forEach(function (el) {
      el.addEventListener('click', closeStory);
    });

    if (storyPlayer) {
      storyPlayer.addEventListener('timeupdate', function () {
        if (storyPlayer.duration) setBarProgress(itemIndex, storyPlayer.currentTime / storyPlayer.duration);
      });
      storyPlayer.addEventListener('playing', function () { setBuffering(false); });
      storyPlayer.addEventListener('canplay', function () { setBuffering(false); });
      storyPlayer.addEventListener('waiting', function () { setBuffering(true); });
      storyPlayer.addEventListener('ended', nextStoryItem);
      storyPlayer.addEventListener('error', function () {
        setBuffering(false);
        setBarProgress(itemIndex, 1);
      });
      storyPlayer.addEventListener('click', function () {
        if (storyPlayer.paused) {
          playStory();
        } else {
          storyPlayer.pause();
        }
      });
    }

    if (storyMute) {
      storyMute.addEventListener('click', function () {
        storyMuted = !storyMuted;
        if (storyPlayer) {
          storyPlayer.muted = storyMuted;
          if (!storyMuted && storyPlayer.paused) playStory();
        }
        syncMuteIcon();
      });
    }

    // Zona kiri/kanan: ketuk untuk pindah segmen, tahan untuk menjeda.
    [[$('[data-story-prev]', storyRoot), prevStoryItem], [$('[data-story-next]', storyRoot), nextStoryItem]].forEach(function (pair) {
      var zone = pair[0];
      var navigate = pair[1];
      if (!zone) return;
      var holdStart = 0;
      var held = false;

      zone.addEventListener('pointerdown', function () {
        holdStart = Date.now();
        held = true;
        pauseCurrent();
      });
      zone.addEventListener('pointerup', function () {
        if (!held) return;
        held = false;
        if (Date.now() - holdStart < 260) {
          navigate();
        } else {
          resumeCurrent();
        }
      });
      zone.addEventListener('pointercancel', function () {
        held = false;
        resumeCurrent();
      });
      zone.addEventListener('pointerleave', function () {
        if (!held) return;
        held = false;
        resumeCurrent();
      });
      zone.addEventListener('click', function (event) {
        if (event.detail === 0) navigate();
      });
    });

    document.addEventListener('keydown', function (event) {
      if (storyRoot.hidden) return;
      if (event.key === 'Escape') closeStory();
      else if (event.key === 'ArrowRight') nextStoryItem();
      else if (event.key === 'ArrowLeft') prevStoryItem();
    });

    var switchStorySource = function () {
      if (storyRoot.hidden || !storyPlayer || isImageItem()) return;
      var story = stories[storyIndex];
      if (!story || !story.items[itemIndex]) return;
      var next = storySource(story.items[itemIndex]);
      var current = storyPlayer.currentSrc || storyPlayer.getAttribute('src') || '';
      if (!next || current === next) return;
      var wasPlaying = !storyPlayer.paused && !storyPlayer.ended;
      var at = storyPlayer.currentTime;
      setBuffering(true);
      storyPlayer.src = next;
      storyPlayer.load();
      storyPlayer.addEventListener('loadedmetadata', function () {
        try { storyPlayer.currentTime = at; } catch (error) {}
        if (wasPlaying) playStory();
      }, { once: true });
    };
    if (narrowScreen.addEventListener) narrowScreen.addEventListener('change', switchStorySource);
    else if (narrowScreen.addListener) narrowScreen.addListener(switchStorySource);
  }

  /* Skeleton per section: tampil sampai media siap, lalu konten fade-in */
  var skeletonSections = $$('[data-skeleton]');
  if (skeletonSections.length) {
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var revealSection = function (section) {
      var overlay = $('.section-skeleton', section);
      if (overlay) overlay.remove();
      section.classList.remove('is-skeleton');
      section.classList.add('is-revealed');
    };

    if (reduceMotion || !('IntersectionObserver' in window)) {
      skeletonSections.forEach(revealSection);
    } else {
      skeletonSections.forEach(function (section) {
        section.classList.add('is-skeleton');
        var overlay = document.createElement('div');
        overlay.className = 'section-skeleton';
        overlay.setAttribute('aria-hidden', 'true');
        overlay.innerHTML = '<span class="sk sk-title"></span><span class="sk sk-line"></span>'
          + '<span class="sk-row"><span class="sk sk-card"></span><span class="sk sk-card"></span><span class="sk sk-card"></span></span>';
        section.prepend(overlay);
      });

      var skeletonObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var section = entry.target;
          skeletonObserver.unobserve(section);
          var started = Date.now();
          var waits = $$('img, video', section).filter(function (el) {
            if (el.closest('[hidden]')) return false;
            if (el.tagName === 'VIDEO') {
              // Video preview baru dimuat saat hover; jangan menahan skeleton karenanya.
              var hasSource = el.getAttribute('src') || el.currentSrc || el.querySelector('source');
              return !!hasSource && el.readyState < 1;
            }
            return !el.complete;
          }).map(function (el) {
            return new Promise(function (resolve) {
              var done = function () { resolve(); };
              var event = el.tagName === 'VIDEO' ? 'loadedmetadata' : 'load';
              el.addEventListener(event, done, { once: true });
              el.addEventListener('error', done, { once: true });
              setTimeout(done, 2500);
            });
          });
          Promise.all(waits).then(function () {
            var remaining = Math.max(0, 320 - (Date.now() - started));
            setTimeout(function () { revealSection(section); }, remaining);
          });
        });
      }, { threshold: 0.05 });
      skeletonSections.forEach(function (section) { skeletonObserver.observe(section); });
    }
  }

  /* Gambar blur-up: buram selama dimuat (lazy load), tajam setelah tampil sempurna */
  $$('[data-blur-img]').forEach(function (image) {
    var reveal = function () { image.classList.add('is-loaded'); };
    if (image.complete && image.naturalWidth) { reveal(); return; }
    image.addEventListener('load', reveal);
    image.addEventListener('error', reveal);
  });

  /* Pratinjau kartu: tampilkan bingkai diam, putar hanya saat kursor di atas kartu */
  previewVideos = $$('[data-video-preview]');
  var previewSource = function (video) {
    var mobile = video.getAttribute('data-src-mobile') || '';
    var desktop = video.getAttribute('data-src-desktop') || '';
    var src = window.matchMedia('(max-width: 767px)').matches && mobile ? mobile : (desktop || mobile);
    return src ? src + '#t=0.1' : '';
  };
  previewVideos.forEach(function (video) {
    // Preview baru dimuat saat kartu di-hover agar tidak berebut koneksi dengan video story.
    var card = video.closest('.promo-video-card');
    if (card) {
      card.addEventListener('mouseenter', function () {
        if (storyRoot && !storyRoot.hidden) return;
        var next = previewSource(video);
        if (!next) return;
        if (video.getAttribute('src') !== next) { video.src = next; video.load(); }
        var play = video.play();
        if (play && play.catch) play.catch(function () {});
      });
      card.addEventListener('mouseleave', function () {
        video.pause();
        try { video.currentTime = 0.1; } catch (e) {}
      });
    }
  });

  icons();
})();
