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
    protected string $seoIndicator = 'banner';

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
            'id' => 'perangkat', 'title' => 'Tampilan Slider', 'icon' => 'monitor-smartphone',
            'desc' => 'Atur mode dan media per perangkat. Desktop adalah pengaturan utama; tablet dan mobile bisa mengikutinya atau diatur sendiri.',
            'tabs' => [
                ['id' => 'desktop', 'label' => 'Desktop', 'icon' => 'monitor',
                    'desc' => 'Pengaturan utama (default) untuk layar 992 px ke atas. Tablet dan mobile memakai pengaturan ini kecuali diatur manual.',
                    'fields' => ['layout', 'image_position', 'media_type', 'image', 'video']],
                ['id' => 'tablet', 'label' => 'Tablet', 'icon' => 'tablet', 'mode_field' => 'tablet_mode',
                    'desc' => 'Layar 768–991 px. Gambar tampil di atas, teks di bawahnya.',
                    'fields' => ['tablet_mode', 'tablet_layout', 'tablet_media_type', 'tablet_image', 'tablet_video']],
                ['id' => 'mobile', 'label' => 'Mobile', 'icon' => 'smartphone', 'mode_field' => 'mobile_mode',
                    'desc' => 'Layar di bawah 768 px. Gambar tampil di atas, teks di bawahnya.',
                    'fields' => ['mobile_mode', 'mobile_layout', 'mobile_media_type', 'image_mobile', 'mobile_video']],
            ],
        ],
        [
            'id' => 'latar', 'title' => 'Latar Card', 'icon' => 'paint-bucket',
            'desc' => 'Warna dan gambar latar di belakang teks. Berlaku di semua perangkat.',
            'fields' => ['background_color', 'background_image', 'background_mode', 'background_repeat', 'background_scale', 'background_opacity'],
        ],
        [
            'id' => 'tombol', 'title' => 'Tombol & Tautan', 'icon' => 'mouse-pointer-click',
            'desc' => 'Tombol ajakan di bawah teks dan tautan saat gambar/video diklik.',
            'fields' => ['cta_label', 'cta_url', 'image_link'],
        ],
        [
            'id' => 'seo', 'title' => 'SEO & Aksesibilitas', 'icon' => 'search-check',
            'desc' => 'Bantu mesin pencari dan pembaca layar memahami isi banner. Lihat indikator SEO di samping.',
            'fields' => ['seo_keyword', 'image_alt'],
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
            ['name' => 'layout', 'label' => 'Mode tampilan', 'type' => 'select', 'rules' => ['required', 'in:image,split'],
                'options' => ['split' => 'Teks + gambar', 'image' => 'Gambar penuh (bisa diklik)'],
                'help' => 'Gambar penuh cocok untuk desain promosi yang sudah jadi; teks banner disembunyikan.'],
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
            ['name' => 'image_position', 'label' => 'Posisi gambar', 'type' => 'select', 'rules' => ['required', 'in:left,right'],
                'options' => ['right' => 'Kanan', 'left' => 'Kiri'], 'show_when' => ['layout' => 'split'],
                'help' => 'Letak gambar/video di samping teks.'],
            $this->mediaChoice('media_type', 'Jenis media'),
            ['name' => 'image', 'label' => 'Gambar desktop', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'show_when' => ['media_type' => 'image'],
                'help' => 'JPG, PNG, WEBP, atau GIF maksimal 4 MB. Untuk Teks + gambar, gunakan rasio 16:9 (mis. 1600 × 900). Usahakan di bawah 300 KB agar beranda cepat dimuat.'],
            ['name' => 'video', 'label' => 'Video desktop', 'type' => 'video', 'rules' => ['nullable', 'max:255'], 'max_kb' => 15360, 'full' => true,
                'show_when' => ['media_type' => 'video'],
                'help' => 'Diputar otomatis tanpa suara dan berulang. Gunakan rasio 16:9, usahakan di bawah 5 MB.'],
            ['name' => 'image_link', 'label' => 'Tautan saat gambar/video diklik', 'type' => 'text', 'rules' => ['nullable', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
                'placeholder' => '/layanan/cetak-banner',
                'help' => 'Opsional. Diawali / untuk halaman situs ini (lebih baik untuk SEO) atau https:// untuk situs lain.'],
            ...$this->deviceFields('tablet', 'tablet_image', 'Tablet'),
            ...$this->deviceFields('mobile', 'image_mobile', 'Mobile'),
            ['name' => 'seo_keyword', 'label' => 'Kata kunci utama', 'type' => 'text', 'rules' => ['nullable', 'max:80'],
                'placeholder' => 'Contoh: cetak spanduk',
                'help' => 'Frasa yang ingin dikaitkan dengan banner ini. Tidak tampil di situs; dipakai indikator SEO untuk mengecek judul dan teks alternatif.'],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar/video', 'type' => 'text', 'rules' => ['nullable', 'max:255'],
                'placeholder' => 'Contoh: Promo cetak spanduk berbagai ukuran di Smart Printing',
                'help' => 'Jelaskan isi gambar/video dalam satu kalimat (10–125 karakter). Dibaca mesin pencari dan pembaca layar, terutama penting untuk mode Gambar penuh.'],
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

    /** Pilihan media: gambar atau video. Yang tidak dipilih tidak dipakai (filenya tetap tersimpan). */
    private function mediaChoice(string $name, string $label, array $showWhen = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'choice', 'rules' => ['nullable', 'in:image,video'], 'default' => 'image',
            'options' => [
                'image' => ['label' => 'Gambar', 'icon' => 'image'],
                'video' => ['label' => 'Video', 'icon' => 'clapperboard'],
            ],
            'show_when' => $showWhen,
            'help' => 'Hanya satu yang dipakai: memilih gambar menonaktifkan video, dan sebaliknya.'];
    }

    /** Field tab Tablet/Mobile: ikuti desktop atau atur manual (mode, media, dan filenya). */
    private function deviceFields(string $device, string $imageField, string $label): array
    {
        $custom = [$device.'_mode' => 'custom'];

        return [
            ['name' => $device.'_mode', 'label' => 'Pengaturan '.mb_strtolower($label), 'type' => 'choice',
                'rules' => ['nullable', 'in:inherit,custom'], 'default' => 'inherit', 'full' => true,
                'options' => [
                    'inherit' => ['label' => 'Ikuti desktop', 'icon' => 'link'],
                    'custom' => ['label' => 'Atur manual', 'icon' => 'sliders-horizontal'],
                ],
                'help' => 'Ikuti desktop memakai mode dan media dari tab Desktop. Atur manual untuk desain khusus '.mb_strtolower($label).'.'],
            ['name' => $device.'_layout', 'label' => 'Mode tampilan', 'type' => 'select', 'rules' => ['nullable', 'in:split,image'],
                'default' => 'split', 'show_when' => $custom,
                'options' => ['split' => 'Teks + gambar (gambar di atas, teks di bawah)', 'image' => 'Gambar saja (teks disembunyikan)']],
            $this->mediaChoice($device.'_media_type', 'Jenis media', $custom),
            ['name' => $imageField, 'label' => 'Gambar '.mb_strtolower($label), 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'show_when' => $custom + [$device.'_media_type' => 'image'],
                'help' => 'Opsional. Kosongkan untuk memakai gambar desktop. JPG, PNG, WEBP, atau GIF maksimal 4 MB.'],
            ['name' => $device.'_video', 'label' => 'Video '.mb_strtolower($label), 'type' => 'video', 'rules' => ['nullable', 'max:255'],
                'max_kb' => 15360, 'full' => true, 'show_when' => $custom + [$device.'_media_type' => 'video'],
                'help' => 'Opsional. Kosongkan untuk memakai video desktop. Untuk mobile, video potret atau persegi lebih nyaman dilihat.'],
        ];
    }
}
