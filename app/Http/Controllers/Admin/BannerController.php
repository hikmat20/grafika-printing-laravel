<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Model;

class BannerController extends CrudController
{
    protected string $model = Banner::class;
    protected string $route = 'banners';
    protected string $title = 'Banner Beranda';
    protected string $singular = 'Banner';
    protected string $orderBy = 'sort';
    protected string $previewKind = 'banner';

    protected string $indexDescription = 'Atur banner promosi yang muncul di bagian atas beranda. Gambar, teks, dan tombol bisa diubah kapan saja.';

    protected array $columns = [
        'image' => 'Gambar',
        'title' => 'Judul',
        'cta_label' => 'Tombol',
        'is_active' => 'Status',
        'created_at' => 'Dibuat',
    ];

    protected array $searchColumns = ['title', 'eyebrow', 'text', 'cta_label'];

    protected array $formSections = [
        [
            'id' => 'konten', 'title' => 'Teks Banner', 'icon' => 'megaphone',
            'desc' => 'Judul utama dan kalimat pendukung yang tampil di banner beranda.',
            'fields' => ['eyebrow', 'title', 'text'],
        ],
        [
            'id' => 'desktop', 'title' => 'Tampilan Desktop', 'icon' => 'monitor',
            'desc' => 'Pilih banner gambar penuh yang bisa diklik, atau layout teks dan gambar.',
            'fields' => ['layout', 'background_color', 'background_image',
                'background_mode', 'background_repeat', 'background_scale', 'background_opacity', 'image_position', 'image', 'video', 'image_alt', 'image_link'],
        ],
        [
            'id' => 'mobile', 'title' => 'Tampilan Mobile', 'icon' => 'smartphone',
            'desc' => 'Opsional: unggah desain khusus mobile dan pilih layout yang sesuai. Jika gambar kosong, gambar desktop akan dipakai.',
            'fields' => ['mobile_layout', 'mobile_image_position', 'image_mobile'],
        ],
        [
            'id' => 'tombol', 'title' => 'Tombol Ajakan', 'icon' => 'mouse-pointer-click',
            'desc' => 'Teks dan tautan tombol yang muncul di bawah banner.',
            'fields' => ['cta_label', 'cta_url'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Tampilan & Urutan', 'icon' => 'layout-panel-top',
            'desc' => 'Atur status tampil banner di beranda.',
            'fields' => ['is_active'],
        ],
    ];

    protected function previewUrl(Model $record): ?string
    {
        return route('home');
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'eyebrow', 'label' => 'Label kecil di atas judul', 'type' => 'text', 'rules' => ['nullable', 'max:80'],
                'placeholder' => 'Contoh: Promo Bulan Ini',
                'help' => 'Teks pendek berhuruf kapital di atas judul. Boleh dikosongkan.'],
            ['name' => 'title', 'label' => 'Judul banner', 'type' => 'text', 'rules' => ['required', 'max:150'],
                'placeholder' => 'Contoh: Cetak Banner Harga Spesial',
                'help' => 'Kalimat utama yang paling menonjol di banner.'],
            ['name' => 'text', 'label' => 'Teks pendukung', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:300'],
                'placeholder' => 'Jelaskan promo atau keunggulan dalam 1–2 kalimat.',
                'help' => 'Tampil di bawah judul. Maksimal 300 karakter.'],
            ['name' => 'layout', 'label' => 'Mode desktop', 'type' => 'select', 'rules' => ['required', 'in:image,split'],
                'options' => ['split' => 'Teks + gambar', 'image' => 'Gambar penuh (bisa diklik)'],
                'help' => 'Gambar penuh cocok untuk desain promosi yang sudah jadi.'],
            ['name' => 'background_color', 'label' => 'Warna latar banner', 'type' => 'color',
                'rules' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'default' => '#253B82',
                'help' => 'Berlaku di semua mode. Pilih warna yang senada dengan gambar; warna teks menyesuaikan otomatis (gelap di latar terang).'],
            ['name' => 'background_image', 'label' => 'Gambar latar card', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Opsional. Tampil sebagai latar card, rata kiri bawah, di belakang teks. Format JPG, PNG, WEBP, atau GIF maksimal 4 MB.'],
            ['name' => 'background_mode', 'label' => 'Cara tampil gambar latar', 'type' => 'select',
                'rules' => ['nullable', 'in:repeat,single,fit,fill'], 'default' => 'fit',
                'options' => [
                    'repeat' => 'Repeat: diulang sebagai pola (gambar seamless)',
                    'single' => 'Single: satu gambar, ukuran asli',
                    'fit' => 'Fit: penuh atas-bawah, lebar otomatis',
                    'fill' => 'Fill: memenuhi seluruh card',
                ],
                'help' => 'Berlaku bila gambar latar card diisi. Single dan Fit rata kiri bawah; Fill bisa memotong sebagian gambar.'],
            ['name' => 'background_repeat', 'label' => 'Arah pengulangan', 'type' => 'select',
                'rules' => ['nullable', 'in:both,x,y'], 'default' => 'both', 'show_when' => ['background_mode' => 'repeat'],
                'options' => ['both' => 'Ke semua arah (X dan Y)', 'x' => 'Horizontal saja (X)', 'y' => 'Vertikal saja (Y)'],
                'help' => 'Horizontal membentuk satu baris di bawah card; vertikal satu kolom di kiri.'],
            ['name' => 'background_scale', 'label' => 'Skala pola', 'type' => 'range', 'min' => 5, 'max' => 100, 'step' => 5,
                'suffix' => '%', 'rules' => ['nullable', 'integer', 'min:5', 'max:100'], 'default' => 50,
                'show_when' => ['background_mode' => 'repeat'],
                'help' => 'Tinggi satu potongan pola dibanding tinggi card. Makin kecil, polanya makin rapat.'],
            ['name' => 'background_opacity', 'label' => 'Transparansi gambar latar', 'type' => 'range', 'min' => 0, 'max' => 100, 'step' => 5,
                'suffix' => '%', 'rules' => ['nullable', 'integer', 'min:0', 'max:100'], 'default' => 100,
                'help' => '100% = gambar tampil penuh; makin kecil makin samar dan warna latar banner makin terlihat.'],
            ['name' => 'image_position', 'label' => 'Posisi gambar desktop', 'type' => 'select', 'rules' => ['required', 'in:left,right'],
                'options' => ['right' => 'Kanan', 'left' => 'Kiri'],
                'help' => 'Dipakai saat mode desktop adalah Teks + gambar.'],
            ['name' => 'image', 'label' => 'Gambar desktop', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Format JPG, PNG transparan, WEBP, atau GIF. Maksimal 4 MB. Untuk Teks + gambar, gunakan rasio 16:9 (mis. 1600 × 900) agar mengisi penuh area gambar. Untuk Gambar penuh, gunakan desain promosi utuh.'],
            ['name' => 'video', 'label' => 'Video (opsional)', 'type' => 'video', 'rules' => ['nullable', 'max:255'], 'max_kb' => 15360, 'full' => true,
                'help' => 'Menggantikan gambar dan diputar otomatis tanpa suara, berulang. Gunakan rasio 16:9. Gambar desktop tetap dipakai sebagai tampilan awal dan cadangan. Di HP, gambar khusus mobile tetap diutamakan bila diisi.'],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255'],
                'placeholder' => 'Contoh: Banner promo cetak murah',
                'help' => 'Deskripsi singkat gambar untuk pembaca layar dan mesin pencari.'],
            ['name' => 'image_link', 'label' => 'Tautan gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
                'placeholder' => '/layanan/cetak-banner',
                'help' => 'Opsional. Gambar bisa diklik ke halaman atau URL ini.'],
            ['name' => 'mobile_layout', 'label' => 'Mode mobile', 'type' => 'select', 'rules' => ['required', 'in:inherit,image,split'],
                'options' => ['inherit' => 'Ikuti mode desktop', 'split' => 'Teks + gambar', 'image' => 'Gambar penuh (bisa diklik)'],
                'help' => 'Atur mode mobile terpisah atau ikuti pilihan desktop.'],
            ['name' => 'mobile_image_position', 'label' => 'Posisi gambar mobile', 'type' => 'select', 'rules' => ['required', 'in:left,right'],
                'options' => ['right' => 'Kanan', 'left' => 'Kiri'],
                'help' => 'Dipakai saat mode mobile adalah Teks + gambar.'],
            ['name' => 'image_mobile', 'label' => 'Gambar khusus mobile', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Opsional, format JPG, PNG, WEBP, atau GIF maksimal 4 MB. Jika kosong, gambar desktop digunakan.'],
            ['name' => 'cta_label', 'label' => 'Teks tombol', 'type' => 'text', 'rules' => ['nullable', 'max:60'],
                'placeholder' => 'Contoh: Lihat Promo',
                'help' => 'Opsional. Kosongkan bila tidak ingin menampilkan tombol.'],
            ['name' => 'cta_url', 'label' => 'Tautan tombol', 'type' => 'text', 'rules' => ['nullable', 'max:255'],
                'placeholder' => '/layanan/cetak-banner',
                'help' => 'Opsional. Bisa berupa alamat halaman (diawali /) atau tautan lengkap https://. Tombol tampil jika label dan tautan diisi.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di beranda', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan banner tanpa menghapusnya.'],
        ];
    }
}
