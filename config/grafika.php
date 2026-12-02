<?php

/*
 * Pengaturan khusus template Grafika.
 * Warna tema memakai palet "biru-langit" (bawaan template). Gambar produk ada di public/assets/images.
 * Ubah nilai di sini (atau lewat Panel Admin > Pengaturan untuk profil usaha) lalu muat ulang halaman.
 */
return [

    // Variabel CSS tema (palet biru-langit).
    'theme' => [
        '--c-primary' => '#1A6FEB',
        '--c-primary-dark' => '#1252B3',
        '--c-primary-light' => '#E8F1FD',
        '--c-accent' => '#FFC21A',
        '--c-accent-dark' => '#7D5600',
        '--c-on-accent' => '#14110A',
        '--c-surface' => '#FAFCFF',
        '--c-text' => '#252B35',
        '--c-muted' => '#5B6675',
        '--c-primary-tint' => '#FAFCFF',
        '--c-accent-tint' => '#FFF4D6',
        '--c-on-dark-soft' => '#F1F6FE',
        '--c-on-dark-muted' => '#DAE8FC',
        '--c-on-dark-faint' => '#C3DAFA',
        '--c-overlay' => '#0A2D62',
        '--font' => '"Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        '--font-heading' => '"Montserrat", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
    ],

    // Berapa produk "terlaris" yang tampil di beranda.
    'home_featured_limit' => 8,

    // Notifikasi. Alamat/nomor tujuan bisa diubah di Admin > Pengaturan (menimpa nilai ini).
    'notify' => [
        'email' => env('NOTIFY_EMAIL'),
        'whatsapp' => env('NOTIFY_WHATSAPP'),
    ],

    // Akun admin awal (dibuat oleh seeder). GANTI di .env untuk produksi.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
