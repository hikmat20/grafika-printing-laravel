<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

class CategoryController extends CrudController
{
    protected string $model = Category::class;
    protected string $route = 'categories';
    protected string $title = 'Kategori';
    protected string $singular = 'Kategori';
    protected string $orderBy = 'sort';
    protected ?string $slugFrom = 'name';
    protected string $seoIndicator = 'category';
    protected array $columns = ['image' => 'Gambar', 'name' => 'Nama', 'slug' => 'Slug', 'icon' => 'Ikon', 'is_active' => 'Status'];

    protected string $indexDescription = 'Kelompokkan layanan agar mudah dicari. Kategori nonaktif disembunyikan dari situs.';

    protected array $formSections = [
        [
            'id' => 'utama', 'title' => 'Informasi Kategori', 'icon' => 'layers',
            'desc' => 'Nama, alamat halaman, dan penjelasan singkat kategori.',
            'fields' => ['name', 'slug', 'description'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Ikon & Gambar', 'icon' => 'image',
            'desc' => 'Ikon dan gambar yang mewakili kategori di beranda.',
            'fields' => ['icon', 'image'],
        ],
        [
            'id' => 'seo', 'title' => 'SEO Halaman Kategori', 'icon' => 'search-check',
            'desc' => 'Judul dan deskripsi di hasil pencarian Google untuk halaman kategori. Kosongkan agar dibuat otomatis.',
            'fields' => ['seo_title', 'seo_description'],
        ],
        [
            'id' => 'status', 'title' => 'Status Tampil', 'icon' => 'eye',
            'desc' => 'Atur apakah kategori ini muncul di situs.',
            'fields' => ['is_active'],
        ],
    ];

    protected function previewUrl(Model $record): ?string
    {
        return $record->exists && $record->is_active
            ? route('services.index', ['kategori' => $record->slug])
            : route('services.index');
    }

    protected function seoMeta(Model $record): array
    {
        return ['activeServices' => $record->exists ? $record->services()->count() : 0];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'rules' => ['required', 'max:120'],
                'full' => true, 'prominent' => true, 'placeholder' => 'Contoh: Digital Printing',
                'help' => 'Tampil di beranda, menu Kategori, dan filter halaman layanan.'],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'rules' => $this->slugRules($record, 'categories'),
                'slug_mode' => true, 'slug_toggle' => false, 'slug_prefix' => '/layanan?kategori=', 'full' => true,
                'placeholder' => 'digital-printing',
                'help' => 'Dibuat otomatis dari nama kategori. Klik ikon pensil untuk mengubahnya sendiri.'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'max:1000'],
                'placeholder' => 'Jelaskan jenis layanan di kategori ini dalam 1–2 kalimat.',
                'help' => 'Tampil di halaman kategori dan bagian "Jelajahi per Kategori" di beranda.'],
            ['name' => 'icon', 'label' => 'Ikon', 'type' => 'icon', 'rules' => ['required', 'max:60', 'regex:/^[a-z0-9-]+$/'],
                'default' => 'layers',
                'suggestions' => ['layers', 'printer', 'files', 'file-text', 'image', 'palette', 'ruler', 'book-open', 'book-open-check',
                    'book-marked', 'notebook', 'megaphone', 'sticker', 'tag', 'package', 'shopping-bag', 'gift', 'shirt', 'coffee',
                    'calendar', 'mail', 'contact', 'badge', 'id-card', 'stamp', 'award', 'trophy', 'presentation', 'scissors', 'folder'],
                'help' => 'Tampil di beranda pada kotak kategori bagian "Jelajahi per Kategori" dan pada tata letak kategori Mosaic. Pilih dari daftar atau ketik nama ikon Lucide (lucide.dev/icons).'],
            ['name' => 'image', 'label' => 'Gambar kategori', 'type' => 'image', 'rules' => ['nullable', 'max:255'], 'square' => true,
                'help' => 'Opsional, sebaiknya persegi (mis. 600 × 600). Jika kosong, beranda memakai gambar layanan pertama di kategori ini.'],
            ['name' => 'seo_title', 'label' => 'Judul SEO (title)', 'type' => 'text', 'rules' => ['nullable', 'max:120'],
                'placeholder' => 'Kosongkan untuk otomatis: Nama kategori di Kota | Nama toko',
                'help' => 'Idealnya 30–60 karakter.'],
            ['name' => 'seo_description', 'label' => 'Deskripsi SEO (meta description)', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:320'],
                'placeholder' => 'Kosongkan untuk memakai deskripsi kategori.',
                'help' => 'Idealnya 120–160 karakter.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di situs', 'type' => 'checkbox', 'default' => true,
                'help' => 'Nonaktif: kategori disembunyikan dari beranda, menu Kategori, filter layanan, halaman harga, dan sitemap. Layanan di dalamnya tetap bisa dibuka.'],
        ];
    }
}
