<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class ServiceController extends CrudController
{
    protected string $model = Service::class;
    protected string $route = 'services';
    protected string $title = 'Layanan';
    protected string $singular = 'Layanan';
    protected string $orderBy = 'sort';
    protected string $previewKind = 'service';
    protected ?string $slugFrom = 'name';

    protected string $indexDescription = 'Kelola katalog layanan cetak: unggah gambar, atur harga, dan pastikan layanan tampil di situs.';

    protected array $columns = [
        'image' => 'Gambar',
        'name' => 'Layanan',
        'price_from' => 'Harga',
        'is_active' => 'Status',
        'created_at' => 'Dibuat',
    ];

    protected array $searchColumns = ['name', 'slug', 'short', 'description'];

    protected array $formSections = [
        [
            'id' => 'utama', 'title' => 'Informasi Layanan', 'icon' => 'printer',
            'desc' => 'Nama, kategori, dan penjelasan yang dilihat pembeli di halaman layanan.',
            'fields' => ['name', 'slug', 'category_id', 'short', 'description'],
        ],
        [
            'id' => 'harga', 'title' => 'Harga & Estimasi', 'icon' => 'badge-dollar-sign',
            'desc' => 'Tentukan harga mulai, satuan, dan perkiraan waktu pengerjaan.',
            'fields' => ['price_from', 'unit', 'eta', 'weight_gram'],
        ],
        [
            'id' => 'gambar', 'title' => 'Gambar Layanan', 'icon' => 'image',
            'desc' => 'Unggah foto contoh hasil cetak. Bisa drag & drop, tempel, atau pilih file.',
            'fields' => ['image', 'image_alt'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Tampilan & Urutan', 'icon' => 'layout-panel-top',
            'desc' => 'Atur apakah layanan tampil di situs dan posisinya di daftar.',
            'fields' => ['featured', 'is_active', 'sort'],
        ],
        [
            'id' => 'lanjutan', 'title' => 'Detail Tambahan', 'icon' => 'braces',
            'desc' => 'Spesifikasi, pilihan pesanan, tabel harga, FAQ, dan layanan terkait (format JSON).',
            'fields' => ['specs', 'options', 'pricing', 'faqs', 'related'],
            'collapsible' => true,
        ],
    ];

    protected function with(): array
    {
        return ['category'];
    }

    protected function previewUrl(Model $record): ?string
    {
        if ($record->exists) {
            return route('services.show', $record);
        }

        $first = Service::query()->active()->orderBy('sort')->first();

        return $first ? route('services.show', $first) : route('home');
    }

    protected function filters(): array
    {
        return [
            'category_id' => [
                'label' => 'Kategori',
                'column' => 'category_id',
                'options' => Category::orderBy('sort')->pluck('name', 'id')->all(),
            ],
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama layanan', 'type' => 'text', 'rules' => ['required', 'max:150'],
                'placeholder' => 'Contoh: Fotocopy A4 Hitam Putih',
                'help' => 'Nama singkat dan jelas, tampil sebagai judul di kartu layanan.'],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'rules' => $this->slugRules($record, 'services'),
                'placeholder' => 'fotocopy-a4-hitam-putih',
                'help' => 'Bagian alamat halaman. Kosongkan agar dibuat otomatis dari nama.'],
            ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'rules' => ['required', 'exists:categories,id'],
                'options' => Category::orderBy('sort')->pluck('name', 'id')->all(),
                'help' => 'Kategori membantu pembeli menemukan layanan sejenis.'],
            ['name' => 'short', 'label' => 'Ringkasan singkat', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:300'],
                'placeholder' => 'Cetak dokumen hitam putih cepat, rapi, dan hemat untuk kebutuhan harian.',
                'help' => 'Tampil di kartu layanan dan daftar harga. Maksimal 300 karakter.'],
            ['name' => 'description', 'label' => 'Deskripsi lengkap', 'type' => 'textarea', 'rows' => 6,
                'rules' => ['nullable', 'max:5000'],
                'placeholder' => 'Jelaskan keunggulan, jenis kertas, ukuran, dan hal lain yang perlu diketahui pembeli.',
                'help' => 'Tampil di bagian “Tentang layanan ini” pada halaman detail.'],
            ['name' => 'price_from', 'label' => 'Harga mulai dari (Rp)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0'],
                'placeholder' => '500',
                'help' => 'Harga terendah per satuan. Bisa diperbarui kapan saja.'],
            ['name' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'rules' => ['required', 'max:40'],
                'placeholder' => 'lembar, pcs, m2, buku',
                'help' => 'Satuan yang dipakai saat pembeli memesan.'],
            ['name' => 'eta', 'label' => 'Estimasi selesai', 'type' => 'text', 'rules' => ['nullable', 'max:120'],
                'placeholder' => 'Contoh: 1–2 hari kerja',
                'help' => 'Perkiraan waktu pengerjaan yang ditampilkan di halaman layanan.'],
            ['name' => 'weight_gram', 'label' => 'Berat per satuan (gram)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'placeholder' => '0',
                'help' => 'Dipakai untuk menghitung ongkir. Isi 0 bila ingin memakai berat bawaan.'],
            ['name' => 'image', 'label' => 'Gambar layanan', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Format JPG, PNG, WEBP, atau GIF. Maksimal 4 MB. Rasio ideal 4:3.'],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255'],
                'placeholder' => 'Contoh: Hasil cetak fotocopy A4',
                'help' => 'Deskripsi singkat gambar untuk pembaca layar dan mesin pencari.'],
            ['name' => 'featured', 'label' => 'Tampilkan di bagian “Terlaris”', 'type' => 'checkbox',
                'help' => 'Layanan unggulan akan disorot di beranda.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di situs', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan layanan tanpa menghapus datanya.'],
            ['name' => 'sort', 'label' => 'Urutan tampil', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0'],
                'placeholder' => '0',
                'help' => 'Angka kecil tampil lebih dulu.'],
            ['name' => 'specs', 'label' => 'Spesifikasi (JSON)', 'type' => 'json', 'rows' => 6,
                'help' => 'Contoh: [{"label":"Ukuran","value":"A4, F4"}]'],
            ['name' => 'options', 'label' => 'Opsi pesanan (JSON)', 'type' => 'json', 'rows' => 8,
                'help' => 'Contoh: [{"label":"Ukuran","choices":["A4","F4"],"prices":{"F4":50}}] — "prices" = tambahan harga per satuan.'],
            ['name' => 'pricing', 'label' => 'Tabel harga (JSON)', 'type' => 'json', 'rows' => 8,
                'help' => 'Contoh: [{"spec":"A4 hitam putih","unit":"lembar","price":250,"note":""}]'],
            ['name' => 'faqs', 'label' => 'FAQ layanan (JSON)', 'type' => 'json', 'rows' => 6,
                'help' => 'Contoh: [{"q":"Pertanyaan?","a":"Jawaban."}]'],
            ['name' => 'related', 'label' => 'Layanan terkait (JSON daftar slug)', 'type' => 'json', 'rows' => 2,
                'help' => 'Contoh: ["print-a4","laminating"]'],
        ];
    }
}
