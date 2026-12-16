/* password-toggle.js — tombol ikon mata untuk melihat/menyembunyikan isi setiap kolom kata sandi. */
(function () {
  'use strict';

  function setVisible(input, button, visible) {
    input.type = visible ? 'text' : 'password';
    button.classList.toggle('is-visible', visible);
    button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    button.title = button.getAttribute('aria-label');
  }

  document.querySelectorAll('input[type="password"]').forEach(function (input) {
    var wrap = document.createElement('div');
    wrap.className = 'password-field';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle';
    button.innerHTML = '<i data-lucide="eye" class="i"></i><i data-lucide="eye-off" class="i"></i>';
    wrap.appendChild(button);
    setVisible(input, button, false);

    button.addEventListener('click', function () {
      setVisible(input, button, input.type === 'password');
    });

    // Kembalikan ke mode tersembunyi saat dikirim agar browser tidak menyimpannya sebagai isian teks biasa.
    if (input.form) {
      input.form.addEventListener('submit', function () { setVisible(input, button, false); });
    }
  });

  if (window.lucide) { window.lucide.createIcons(); }
})();
