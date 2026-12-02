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
    protected ?string $slugFrom = 'name';
    protected array $columns = ['name' => 'Nama', 'category.name' => 'Kategori', 'price_from' => 'Harga mulai', 'unit' => 'Satuan', 'is_active' => 'Aktif'];

    protected function with(): array
    {
        return ['category'];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama layanan', 'type' => 'text', 'rules' => ['required', 'max:150']],
            ['name' => 'slug', 'label' => 'Slug (kosongkan agar otomatis)', 'type' => 'text', 'rules' => $this->slugRules($record, 'services')],
            ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'rules' => ['required', 'exists:categories,id'],
                'options' => Category::orderBy('sort')->pluck('name', 'id')->all()],
            ['name' => 'short', 'label' => 'Ringkasan singkat', 'type' => 'textarea', 'rules' => ['nullable', 'max:500']],
            ['name' => 'description', 'label' => 'Deskripsi lengkap', 'type' => 'textarea', 'rules' => ['nullable', 'max:5000']],
            ['name' => 'price_from', 'label' => 'Harga mulai dari (Rp)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
            ['name' => 'unit', 'label' => 'Satuan (lembar, pcs, m2, ...)', 'type' => 'text', 'rules' => ['required', 'max:40']],
            ['name' => 'eta', 'label' => 'Estimasi selesai', 'type' => 'text', 'rules' => ['nullable', 'max:120']],
            ['name' => 'weight_gram', 'label' => 'Berat per satuan (gram) untuk ongkir; 0 = pakai berat bawaan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:1000000']],
            ['name' => 'image', 'label' => 'Gambar', 'type' => 'image', 'rules' => ['nullable', 'max:255']],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
            ['name' => 'featured', 'label' => 'Tampilkan di "Terlaris"', 'type' => 'checkbox'],
            ['name' => 'is_active', 'label' => 'Aktif (tampil di situs)', 'type' => 'checkbox'],
            ['name' => 'sort', 'label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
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
