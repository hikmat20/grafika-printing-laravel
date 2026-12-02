# Grafika Printing — Laravel

Website percetakan & fotocopy dengan template **Grafika** (toko cetak ala marketplace), dibangun dengan **Laravel 12**.
Konten contoh: tenant dummy *Sinar Copy & Printing* (hasil port dari mockup `printing-website-mockup`).

## Fitur

- **Situs publik**: beranda (banner, kategori, produk terlaris, jelajah per kategori, testimoni, artikel), daftar layanan + pencarian + filter kategori, detail layanan dengan konfigurator harga (opsi spesifikasi + jumlah), daftar harga, portofolio, tentang, kontak (formulir tersimpan), FAQ, blog, sitemap.xml, SEO dasar (title, meta, Open Graph).
- **Ongkir & alamat antar**: pilihan ambil di toko (gratis) atau kirim ke alamat; ongkir dihitung server dari tabel tarif zona × kurir (JNE, J&T, SiCepat, GoSend contoh) berdasarkan berat tiap layanan, nomor resi diisi admin dan ikut dikabarkan ke pelanggan.
- **Keranjang berbasis session** — harga selalu dihitung ulang di server dari database.
- **Checkout via WhatsApp** — pesanan disimpan (kode `SC-YYMMDD-XXXX`), lalu WhatsApp terbuka dengan rincian pesanan dan tautan lacak.
- **Lacak pesanan** dengan kode (4 tahap: diterima → diproses → siap → selesai).
- **Panel admin** (`/admin`): dasbor, pesanan (ubah status), pesan kontak, CRUD layanan / kategori / banner / artikel / portofolio / testimoni / FAQ, pengaturan profil usaha. Unggah gambar didukung.
- Header `market` (pencarian, Masuk, keranjang, panel Kategori), 100% aset lokal (tanpa CDN).

## Stack

PHP 8.2+ • Laravel 12 • Blade • Bootstrap 5 (CSS lokal) • JS vanilla • SQLite (default) atau MySQL/MariaDB • tanpa Node/Vite (tidak ada langkah build frontend).

## Jalankan di lokal

Prasyarat: PHP 8.2+ (ekstensi `pdo_sqlite`, `mbstring`, `intl`, `fileinfo`), Composer.

```bash
git clone https://github.com/hikmat20/grafika-printing-laravel.git
cd grafika-printing-laravel
composer install
composer setup          # salin .env, buat key, buat database SQLite, migrate + seed
php artisan storage:link
php artisan serve       # http://localhost:8000
```

Admin: `http://localhost:8000/masuk` — akun awal dari `.env` (`ADMIN_EMAIL` / `ADMIN_PASSWORD`, bawaan `admin@example.com` / `password`). **Ganti sebelum online.**

Tes: `php artisan test`

### Memakai MySQL di lokal

Ubah blok `DB_*` di `.env` (lihat komentar di `.env.example`), buat database kosong, lalu `php artisan migrate:fresh --seed`.

## Deploy ke server

### A. Docker (paling mudah)

```bash
git clone https://github.com/hikmat20/grafika-printing-laravel.git && cd grafika-printing-laravel
cat > .env <<'EOF'
APP_URL=https://domain-anda.com
APP_KEY=base64:ISI_DARI_php_artisan_key:generate_--show
DB_PASSWORD=ganti-ini
DB_ROOT_PASSWORD=ganti-ini
ADMIN_EMAIL=anda@domain.com
ADMIN_PASSWORD=password-kuat
EOF
docker compose up -d --build        # aplikasi di port 8080 (Nginx + PHP-FPM + MariaDB)
```

Container otomatis: migrate, seed konten contoh (sekali), `storage:link`, cache config/route/view. Letakkan reverse proxy HTTPS (Caddy/Nginx/Traefik/Cloudflare) di depan port 8080 dan set `APP_URL` berawalan `https://`.

Update versi baru: `git pull && docker compose up -d --build`.

### B. VPS manual (Nginx + PHP-FPM)

```bash
# di server: PHP 8.2+ (fpm, mbstring, xml, intl, mysql/sqlite), Composer, Nginx
git clone https://github.com/hikmat20/grafika-printing-laravel.git /var/www/grafika && cd /var/www/grafika
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://..., DB_*, ADMIN_*
php artisan migrate --force --seed
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database
```

Nginx: arahkan `root` ke `public/` dan pakai `try_files $uri /index.php?$query_string` (contoh lengkap: `docker/nginx.conf`).

### C. Hosting bersama (cPanel)

Unggah project, arahkan *document root* ke folder `public/` (atau salin isi `public/` ke `public_html` dan sesuaikan path di `index.php`), jalankan `composer install --no-dev`, atur `.env`, lalu `php artisan migrate --force --seed` lewat terminal/SSH.

## Notifikasi (email, Telegram, WhatsApp)

Notifikasi dikirim saat **pesanan baru**, **pesan kontak baru** (ke admin), dan **status pesanan berubah** (WhatsApp ke pelanggan). Semua saluran opsional: yang tokennya kosong dilewati, dan kegagalan satu saluran tidak menggagalkan checkout (hanya masuk `storage/logs`). Token/rahasia disimpan di `.env`; tujuan (email & nomor admin) bisa diubah di **Admin > Pengaturan**.

| Saluran | Isi di `.env` | Cara dapat |
|---|---|---|
| Email | `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `NOTIFY_EMAIL` | SMTP hosting, Brevo/Mailgun, atau Gmail (App Password) |
| Telegram | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | Buat bot di `@BotFather`. Untuk chat_id: kirim pesan ke bot (atau tambahkan ke grup), lalu buka `https://api.telegram.org/bot<TOKEN>/getUpdates` dan lihat `chat.id` |
| WhatsApp | `FONNTE_TOKEN`, `NOTIFY_WHATSAPP` | Daftar di fonnte.com, hubungkan nomor pengirim (scan QR), salin token perangkat |

Setelah mengubah `.env` di server: `php artisan config:cache` (Docker: restart container). Pesan ke pelanggan memakai nomor WhatsApp yang diisi di checkout; matikan lewat kotak centang di Pengaturan bila tidak diinginkan. Catatan: Fonnte adalah gateway tidak resmi; untuk jalur resmi gunakan WhatsApp Cloud API (belum termasuk).

## Ongkir

Tarif ada di **Admin → Ongkir** (zona, kurir, layanan), wilayah tujuan di **Admin → Wilayah Kirim**, dan berat per satuan di form **Layanan** (kosong/0 = berat bawaan). Rumus: `ceil500((base + perKg × kg ditagih) × faktor zona)`; berat ditagih dibulatkan ke atas per kg (minimal 1 kg). Ongkir selalu dihitung ulang di server saat checkout; nilai dari browser diabaikan.

Tarif ini adalah **tabel contoh**, bukan tarif kurir sungguhan. Untuk tarif real-time, ganti isi `App\Support\Shipping::quotes()` dengan panggilan API RajaOngkir atau Biteship (butuh kode area tujuan, jadi tabel `regions` perlu diganti/dipetakan ke kode area kurir); bagian lain (validasi, penyimpanan pesanan, notifikasi) tidak perlu berubah.

## Struktur penting

| Path | Isi |
|---|---|
| `routes/web.php` | Semua rute (publik, keranjang, admin) |
| `app/Http/Controllers` | `PageController`, `ServiceController`, `CartController`, `OrderController`, `Admin\*` |
| `app/Support/Cart.php` | Keranjang session |
| `app/Support/Shipping.php` | Hitung berat & ongkir (tabel tarif) |
| `app/Support/Notifier.php` | Notifikasi email / Telegram / WhatsApp |
| `app/Models/Service.php` | Perhitungan harga (`unitPrice`) dari opsi |
| `resources/views` | Blade: `layouts/app`, `pages/*`, `partials/*`, `admin/*` |
| `database/seeders/data/sinar-copy.json` | Data contoh tenant (ganti untuk klien lain) |
| `config/grafika.php` | Warna tema (palet), akun admin awal |
| `public/assets` | CSS template, font, gambar, JS |

## Mengganti data ke klien nyata

1. Login admin → **Pengaturan** (nama, kontak, WhatsApp, hero, CTA), lalu ubah layanan, kategori, banner, artikel, dll.
2. Warna: ubah nilai `--c-*` di `config/grafika.php` (palet bawaan: biru-langit). Gambar produk contoh berwarna biru; ganti lewat admin.
3. Format JSON pada form layanan: `options` = `[{"label":"Ukuran","choices":["A4","F4"],"prices":{"F4":50}}]` (harga satuan = harga mulai + tambahan tiap pilihan).

## Catatan

- Gambar & nama pelanggan di data contoh hanyalah demo.
- Tombol **Masuk** di header membuka halaman login; hanya akun `is_admin` yang dapat masuk ke `/admin`.
- Belum ada: pembayaran online, ongkir otomatis, multi-tenant (rencana tahap berikutnya).
