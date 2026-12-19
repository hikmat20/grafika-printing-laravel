<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ServiceController extends CrudController
{
    protected string $model = Service::class;
    protected string $route = 'services';
    protected string $title = 'Layanan';
    protected string $singular = 'Layanan';
    protected string $orderBy = 'sort';
    protected string $previewKind = 'service';
    protected bool $rowDetailModal = true;
    protected string $seoIndicator = 'service';
    protected ?string $slugFrom = 'name';

    protected string $indexDescription = 'Kelola katalog layanan cetak: unggah gambar, atur harga, dan pastikan layanan tampil di situs.';

    protected array $columns = [
        'image' => 'Gambar',
        'name' => 'Layanan',
        'category.name' => 'Kategori',
        'price_from' => 'Harga',
        'is_active' => 'Status',
        'created_at' => 'Dibuat',
    ];

    protected array $searchColumns = ['name', 'slug', 'short', 'description'];

    protected array $formSections = [
        [
            'id' => 'utama', 'title' => 'Informasi Layanan', 'icon' => 'printer',
            'desc' => 'Nama, kategori, dan penjelasan yang dilihat pembeli di halaman layanan.',
            'fields' => ['name', 'slug', 'category_id', 'short', 'description', 'link', 'artwork_mode'],
        ],
        [
            'id' => 'gambar', 'title' => 'Gambar Layanan', 'icon' => 'image',
            'desc' => 'Unggah foto contoh hasil cetak. Bisa drag & drop, tempel, atau pilih file.',
            'fields' => ['image', 'image_alt'],
        ],
        [
            'id' => 'harga', 'title' => 'Harga & Estimasi', 'icon' => 'badge-dollar-sign',
            'desc' => 'Harga mulai, satuan, perkiraan waktu pengerjaan, serta varian dan daftar harga yang dipakai saat dipesan.',
            'fields' => ['price_from', 'unit', 'eta', 'weight_gram', 'variants'],
        ],
        [
            'id' => 'lanjutan', 'title' => 'Spesifikasi & Pengaturan Tambahan', 'icon' => 'braces',
            'desc' => 'Spesifikasi, pertanyaan umum, dan layanan terkait.',
            'fields' => ['specs', 'faqs', 'related'],
            'collapsible' => true,
        ],
        [
            'id' => 'tampilan', 'title' => 'Tampilan & Urutan', 'icon' => 'layout-panel-top',
            'desc' => 'Atur apakah layanan tampil di situs dan posisinya di daftar.',
            'fields' => ['featured', 'is_active'],
        ],
        [
            'id' => 'seo', 'title' => 'SEO (opsional)', 'icon' => 'search',
            'desc' => 'Kosongkan untuk memakai judul dan deskripsi otomatis dari nama, ringkasan, dan harga layanan.',
            'fields' => ['seo_title', 'seo_description'],
        ],
    ];

    protected function with(): array
    {
        return ['category'];
    }

    /** Halaman detail khusus admin agar layanan nonaktif tetap bisa dipratinjau (halaman publiknya 404). */
    public function preview(string $id): View
    {
        $service = Service::with('category')->findOrFail($id);

        $related = Service::active()->with('category')->whereIn('slug', $service->related ?? [])->get();
        if ($related->isEmpty()) {
            $related = Service::active()->with('category')->where('category_id', $service->category_id)
                ->where('id', '!=', $service->id)->limit(3)->get();
        }

        $city = setting('tenant.city', '');
        $site = setting('tenant.name', config('app.name'));

        return view('pages.service', [
            'service' => $service,
            'related' => $related,
            'seo' => [
                'title' => $service->seoTitle($city, $site),
                'description' => $service->seoDescription(),
                'image' => $service->image,
                'image_alt' => $service->image_alt ?: $service->name,
                'type' => 'product',
                'card' => 'summary_large_image',
                'price' => (int) $service->price_from,
            ],
        ]);
    }

    protected function previewUrl(Model $record): ?string
    {
        if ($record->exists) {
            return $record->is_active
                ? route('services.show', $record)
                : route('admin.services.preview', $record->getKey());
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
                'options' => $this->categoryOptions(),
            ],
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama layanan', 'type' => 'text', 'rules' => ['required', 'max:150'],
                'full' => true, 'prominent' => true,
                'placeholder' => 'Contoh: Fotocopy A4 Hitam Putih',
                'help' => 'Nama singkat dan jelas, tampil sebagai judul di kartu layanan.'],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'rules' => $this->slugRules($record, 'services'),
                'slug_mode' => true, 'half' => true,
                'placeholder' => 'fotocopy-a4-hitam-putih',
                'help' => 'Bagian alamat halaman. Mode Otomatis dibuat dari nama layanan; pilih Manual (ikon pensil) untuk mengedit sendiri.'],
            ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'rules' => ['required', 'exists:categories,id'],
                'searchable' => true, 'half' => true,
                'options' => $this->categoryOptions(),
                'help' => 'Kategori membantu pembeli menemukan layanan sejenis. Ketik untuk mencari bila kategori sudah banyak.'],
            ['name' => 'link', 'label' => 'Tautan pemesanan', 'type' => 'text',
                'link_mode' => true, 'full' => true,
                'rules' => ['nullable', 'max:255', 'regex:/^(\/(?!\/)|https:\/\/)/i'],
                'placeholder' => 'https://wa.me/6281234567890',
                'internal_options' => [
                    'Halaman utama' => [
                        '/' => 'Beranda',
                        '/layanan' => 'Halaman Layanan',
                        '/harga' => 'Halaman Harga',
                        '/portofolio' => 'Halaman Portofolio',
                        '/tentang' => 'Halaman Tentang',
                        '/kontak' => 'Halaman Kontak',
                        '/faq' => 'Halaman FAQ',
                    ],
                    'Kategori' => Category::active()->orderBy('sort')->get()->mapWithKeys(fn (Category $category) => ['/layanan?kategori='.$category->slug => $category->name])->all(),
                    'Layanan' => Service::query()->active()->orderBy('name')->get()->mapWithKeys(fn (Service $service) => ['/layanan/'.$service->slug => $service->name])->all(),
                ],
                'help' => 'Default membuka halaman detail layanan ini. Link internal dipilih dari daftar agar tidak salah ketik. Tautan lain harus diawali https://.'],
            ['name' => 'artwork_mode', 'label' => 'File desain saat checkout', 'type' => 'choice', 'full' => true,
                'rules' => ['nullable', 'in:none,optional,required'], 'default' => 'optional',
                'options' => [
                    'none' => ['label' => 'Tidak perlu', 'icon' => 'circle-slash'],
                    'optional' => ['label' => 'Opsional', 'icon' => 'paperclip'],
                    'required' => ['label' => 'Wajib', 'icon' => 'file-check'],
                ],
                'help' => 'Opsional/Wajib menampilkan kolom unggah file desain untuk layanan ini di halaman checkout. Wajib: pesanan tidak bisa dikirim sebelum file diunggah.'],
            ['name' => 'short', 'label' => 'Ringkasan singkat', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:300'],
                'placeholder' => 'Cetak dokumen hitam putih cepat, rapi, dan hemat untuk kebutuhan harian.',
                'help' => 'Tampil di kartu layanan dan daftar harga. Maksimal 300 karakter.'],
            ['name' => 'description', 'label' => 'Deskripsi lengkap', 'type' => 'textarea', 'rows' => 6,
                'rules' => ['nullable', 'max:5000'],
                'placeholder' => 'Jelaskan keunggulan, jenis kertas, ukuran, dan hal lain yang perlu diketahui pembeli.',
                'help' => 'Tampil di bagian “Tentang layanan ini” pada halaman detail. Baris kosong memisahkan paragraf baru.'],
            ['name' => 'price_from', 'label' => 'Harga mulai dari (Rp)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0'],
                'placeholder' => '500',
                'help' => 'Harga terendah per satuan. Jika layanan memakai varian, terisi otomatis dari harga varian termurah.'],
            ['name' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'rules' => ['required', 'max:40'],
                'placeholder' => 'lembar, pcs, m2, buku',
                'help' => 'Satuan yang dipakai saat pembeli memesan.'],
            ['name' => 'eta', 'label' => 'Estimasi selesai', 'type' => 'text', 'rules' => ['nullable', 'max:120'],
                'placeholder' => 'Contoh: 1–2 hari kerja',
                'help' => 'Perkiraan waktu pengerjaan yang ditampilkan di halaman layanan.'],
            ['name' => 'weight_gram', 'label' => 'Berat per satuan (gram)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'placeholder' => '0',
                'help' => 'Dipakai untuk menghitung ongkir. Isi 0 bila ingin memakai berat bawaan.'],
            ['name' => 'image', 'label' => 'Gambar layanan', 'type' => 'image', 'rules' => ['nullable', 'max:255'], 'square' => true, 'aside_fields' => ['image_alt'],
                'help' => 'Format JPG, PNG, WEBP, atau GIF. Maksimal 4 MB. Rasio ideal 4:3.'],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255'], 'full' => true,
                'placeholder' => 'Contoh: Hasil cetak fotocopy A4',
                'help' => 'Deskripsi singkat gambar untuk pembaca layar dan mesin pencari.'],
            ['name' => 'seo_title', 'label' => 'Judul SEO (title)', 'type' => 'text', 'rules' => ['nullable', 'max:120'], 'full' => true,
                'placeholder' => 'Kosongkan untuk otomatis: Nama layanan di Kota - Mulai Rp …',
                'help' => 'Tampil di hasil pencarian Google. Idealnya 30–60 karakter. Kosongkan untuk memakai pola otomatis.'],
            ['name' => 'seo_description', 'label' => 'Deskripsi SEO (meta description)', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:320'],
                'placeholder' => 'Kosongkan untuk otomatis dari ringkasan singkat dan harga mulai.',
                'help' => 'Muncul di bawah judul pada hasil pencarian. Idealnya 120–160 karakter. Kosongkan untuk memakai pola otomatis.'],
            ['name' => 'featured', 'label' => 'Tampilkan di bagian “Terlaris”', 'type' => 'checkbox',
                'help' => 'Layanan unggulan akan disorot di beranda.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di situs', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan layanan tanpa menghapus datanya.'],
            ['name' => 'specs', 'label' => 'Spesifikasi', 'type' => 'json', 'editor' => 'specs',
                'help' => 'Tambahkan pasangan informasi, misalnya Ukuran — A4 atau Bahan — Art Paper.'],
            ['name' => 'variants', 'label' => 'Varian & daftar harga', 'type' => 'json', 'editor' => 'variants',
                'legacy_options' => $record?->options ?? [],
                'default_price' => (int) ($record?->price_from ?? 0),
                'default_unit' => (string) ($record?->unit ?? ''),
                'help' => 'Isi pilihan bahan, ukuran, warna, atau dimensi lain lalu generate kombinasi. Harga tiap kombinasi ini sekaligus menjadi harga di tabel situs dan harga saat dipesan.'],
            ['name' => 'faqs', 'label' => 'Pertanyaan umum layanan', 'type' => 'json', 'editor' => 'faqs',
                'help' => 'Tambahkan pertanyaan yang sering diajukan beserta jawabannya.'],
            ['name' => 'related', 'label' => 'Layanan terkait', 'type' => 'json', 'editor' => 'service-list',
                'options' => Service::query()->where('id', '!=', $record?->getKey() ?? 0)->orderBy('name')->get()->mapWithKeys(fn (Service $service) => [$service->slug => $service->name.' — '.$service->slug])->all(),
                'help' => 'Pilih layanan lain yang ingin direkomendasikan pada halaman ini.'],
        ];
    }

    protected function normalizeFieldValue(string $name, mixed $value, Model $record): mixed
    {
        if ($name !== 'variants' || $value === []) {
            return $value;
        }

        if (! is_array($value)
            || ! is_array($value['dimensions'] ?? null)
            || ! is_array($value['combinations'] ?? null)
            || count($value['dimensions']) < 1
            || count($value['dimensions']) > 6
            || count($value['combinations']) > 500) {
            throw ValidationException::withMessages(['variants' => 'Data varian tidak lengkap atau melebihi batas. Generate ulang kombinasi varian.']);
        }

        $dimensions = [];
        $labels = [];
        $combinationCount = 1;
        foreach ($value['dimensions'] as $dimension) {
            if (! is_array($dimension)) {
                throw ValidationException::withMessages(['variants' => 'Format dimensi varian tidak valid.']);
            }
            if (! is_scalar($dimension['label'] ?? null) || ! is_array($dimension['choices'] ?? null)) {
                throw ValidationException::withMessages(['variants' => 'Nama dimensi dan daftar pilihannya tidak valid.']);
            }
            $label = trim((string) ($dimension['label'] ?? ''));
            $choices = [];
            foreach ($dimension['choices'] as $choice) {
                if (! is_scalar($choice)) {
                    throw ValidationException::withMessages(['variants' => 'Nilai pilihan harus berupa teks.']);
                }
                $choice = trim((string) $choice);
                if ($choice !== '') {
                    $choices[] = $choice;
                }
            }
            $choices = array_values(array_unique($choices));
            $normalizedLabel = mb_strtolower($label);

            if ($label === '' || mb_strlen($label) > 40 || isset($labels[$normalizedLabel])
                || count($choices) < 1 || count($choices) > 30
                || collect($choices)->contains(fn ($choice) => mb_strlen($choice) > 80)) {
                throw ValidationException::withMessages(['variants' => 'Nama dimensi dan nilai pilihannya harus lengkap dan tidak boleh berulang.']);
            }

            $labels[$normalizedLabel] = true;
            $combinationCount *= count($choices);
            if ($combinationCount > 500) {
                throw ValidationException::withMessages(['variants' => 'Kombinasi varian maksimal 500. Kurangi jumlah pilihan.']);
            }
            $dimensions[] = ['label' => $label, 'choices' => $choices];
        }

        if (count($value['combinations']) !== $combinationCount) {
            throw ValidationException::withMessages(['variants' => 'Jumlah kombinasi belum sesuai. Klik Generate kombinasi sebelum menyimpan.']);
        }

        $combinations = [];
        $seen = [];
        foreach ($value['combinations'] as $combination) {
            if (! is_array($combination)) {
                throw ValidationException::withMessages(['variants' => 'Format kombinasi varian tidak valid.']);
            }
            $values = $combination['values'] ?? null;
            if (! is_array($values) || count($values) !== count($dimensions)
                || ! is_scalar($combination['price'] ?? null)
                || ! is_scalar($combination['note'] ?? '')) {
                throw ValidationException::withMessages(['variants' => 'Data nilai varian tidak lengkap. Generate ulang kombinasi.']);
            }

            $normalizedValues = [];
            foreach ($dimensions as $dimension) {
                if (! is_scalar($values[$dimension['label']] ?? null)) {
                    throw ValidationException::withMessages(['variants' => 'Setiap kombinasi harus memiliki nilai untuk semua dimensi.']);
                }
                $choice = (string) ($values[$dimension['label']] ?? '');
                if (! in_array($choice, $dimension['choices'], true)) {
                    throw ValidationException::withMessages(['variants' => 'Nilai varian tidak sesuai dengan dimensi yang dipilih.']);
                }
                $normalizedValues[$dimension['label']] = $choice;
            }
            $signature = json_encode(array_values($normalizedValues), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (isset($seen[$signature])) {
                throw ValidationException::withMessages(['variants' => 'Ada kombinasi varian yang terduplikasi.']);
            }
            $seen[$signature] = true;

            $price = filter_var($combination['price'] ?? null, FILTER_VALIDATE_INT);
            $note = trim((string) ($combination['note'] ?? ''));
            if ($price === false || $price < 0 || mb_strlen($note) > 120) {
                throw ValidationException::withMessages(['variants' => 'Harga atau catatan varian tidak valid.']);
            }

            $combinations[] = [
                'values' => $normalizedValues,
                'price' => $price,
                'note' => $note,
            ];
        }

        return ['dimensions' => $dimensions, 'combinations' => $combinations];
    }

    protected function normalizeFormData(array $data, Model $record): array
    {
        $variants = $data['variants'] ?? [];
        // Harga mulai = varian termurah yang sudah diberi harga (Rp 0 diabaikan agar kartu tidak menampilkan "Mulai dari Rp 0").
        $priced = array_filter(array_column($variants['combinations'] ?? [], 'price'), fn ($price) => (int) $price > 0);
        if ($priced) {
            $data['price_from'] = min($priced);
        }

        return $data;
    }

    /** Pilihan kategori; kategori nonaktif diberi penanda agar admin tahu tidak tampil di situs. */
    private function categoryOptions(): array
    {
        return Category::orderBy('sort')->get()
            ->mapWithKeys(fn (Category $c) => [$c->id => $c->name.($c->is_active ? '' : ' (nonaktif)')])->all();
    }
}
