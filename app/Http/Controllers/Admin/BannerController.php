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
        'sort' => 'Urutan',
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
            'id' => 'gambar', 'title' => 'Gambar Banner', 'icon' => 'image',
            'desc' => 'Unggah gambar promosi. Bisa drag & drop, tempel, atau pilih file.',
            'fields' => ['image', 'image_alt'],
        ],
        [
            'id' => 'tombol', 'title' => 'Tombol Ajakan', 'icon' => 'mouse-pointer-click',
            'desc' => 'Teks dan tautan tombol yang muncul di bawah banner.',
            'fields' => ['cta_label', 'cta_url'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Tampilan & Urutan', 'icon' => 'layout-panel-top',
            'desc' => 'Atur status tampil dan urutan banner di beranda.',
            'fields' => ['is_active', 'sort'],
        ],
    ];

    protected function previewUrl(Model $record): ?string
    {
        return route('home');
    }

    protected function fields(?Model $record = null): array
    {
        return [            ['name' => 'eyebrow', 'label' => 'Label kecil di atas judul', 'type' => 'text', 'rules' => ['nullable', 'max:80'],
                'placeholder' => 'Contoh: Promo Bulan Ini',
                'help' => 'Teks pendek berhuruf kapital di atas judul. Boleh dikosongkan.'],
            ['name' => 'title', 'label' => 'Judul banner', 'type' => 'text', 'rules' => ['required', 'max:150'],
                'placeholder' => 'Contoh: Cetak Banner Harga Spesial',
                'help' => 'Kalimat utama yang paling menonjol di banner.'],
            ['name' => 'text', 'label' => 'Teks pendukung', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:300'],
                'placeholder' => 'Jelaskan promo atau keunggulan dalam 1–2 kalimat.',
                'help' => 'Tampil di bawah judul. Maksimal 300 karakter.'],
            ['name' => 'image', 'label' => 'Gambar banner', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Format JPG, PNG, WEBP, atau GIF. Maksimal 4 MB. Rasio ideal 16:9.'],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255'],
                'placeholder' => 'Contoh: Banner promo cetak murah',
                'help' => 'Deskripsi singkat gambar untuk pembaca layar dan mesin pencari.'],
            ['name' => 'cta_label', 'label' => 'Teks tombol', 'type' => 'text', 'rules' => ['nullable', 'max:60'],
                'placeholder' => 'Contoh: Lihat Promo',
                'help' => 'Kosongkan bila banner tidak perlu tombol.'],
            ['name' => 'cta_url', 'label' => 'Tautan tombol', 'type' => 'text', 'rules' => ['nullable', 'max:255'],
                'placeholder' => '/layanan/cetak-banner',
                'help' => 'Bisa berupa alamat halaman (diawali /) atau tautan lengkap https://.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di beranda', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan banner tanpa menghapusnya.'],
            ['name' => 'sort', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0'],
                'placeholder' => '0',
                'help' => 'Angka kecil tampil lebih dulu.'],
        ];
    }
}
