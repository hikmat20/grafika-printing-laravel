<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\OptimizedImage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Dasar CRUD admin berbasis konfigurasi field. Turunannya cukup mendefinisikan
 * model, nama rute, kolom tabel, dan daftar field formulir.
 *
 * Tipe field: text, textarea, number, checkbox, date, select, choice (tombol pilihan), range, json, image, video.
 * Field bisa memakai 'show_when' => ['field_lain' => 'nilai'] agar hanya tampil untuk pilihan tertentu.
 */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    /** Nama rute tanpa prefiks "admin.", mis. "services". */
    protected string $route;

    protected string $title;

    protected string $singular;

    /** Kolom tabel: field => label. */
    protected array $columns = [];

    /** Kolom yang dipakai saat pencarian teks (q). Kosong = ambil dari kolom tabel. */
    protected array $searchColumns = [];

    /** Susunan kartu pada form. Kosong = satu kartu berisi semua field. */
    protected array $formSections = [];

    /** Kalimat pembuka pada halaman daftar. */
    protected string $indexDescription = '';

    /** Jenis pratinjau formulir: service | banner | generic. */
    protected string $previewKind = 'generic';

    /** Card indikator SEO di sidebar form: service | banner | category | '' (tanpa indikator). */
    protected string $seoIndicator = '';

    /** Data tambahan untuk indikator SEO (mis. jumlah layanan aktif). */
    protected function seoMeta(Model $record): array
    {
        return [];
    }

    /** Tampilkan modal detail saat nama pada daftar diklik. */
    protected bool $rowDetailModal = false;

    /** URL halaman publik yang dipakai sebagai pratinjau iframe. */
    protected function previewUrl(Model $record): ?string
    {
        return route('home');
    }

    /** Field slug yang dibuat otomatis dari field ini bila dikosongkan. */
    protected ?string $slugFrom = null;

    protected string $orderBy = 'id';

    /** @return array<int, array<string, mixed>> */
    abstract protected function fields(?Model $record = null): array;

    public function index(Request $request): View
    {
        $query = $this->model::query()->with($this->with());

        $q = trim((string) $request->query('q', ''));
        $searchColumns = $this->searchable();
        if ($q !== '' && $searchColumns) {
            $query->where(function ($w) use ($searchColumns, $q) {
                foreach ($searchColumns as $column) {
                    $w->orWhere($column, 'like', '%'.$q.'%');
                }
            });
        }

        $status = (string) $request->query('status', '');
        $hasStatus = array_key_exists('is_active', $this->columns);
        if ($status !== '' && $hasStatus) {
            $query->where('is_active', $status === '1');
        }

        $activeFilters = [];
        $filters = $this->filters();
        foreach ($filters as $key => $filter) {
            $value = (string) $request->query('filter_'.$key, '');
            if ($value !== '') {
                $query->where($filter['column'], $value);
                $activeFilters[$key] = $value;
            }
        }

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $canReorder = $this->orderBy === 'sort' && $q === '' && $status === '' && $activeFilters === [];
        if ($canReorder) {
            $orderedRows = $query->orderBy('sort')->orderBy('id')->get();
            $rows = new LengthAwarePaginator(
                $orderedRows,
                $orderedRows->count(),
                max($orderedRows->count(), 1),
                1,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $rows = $query->orderBy($this->orderBy)->orderBy('id')->paginate($perPage)->withQueryString();
        }

        $imageFields = [];
        foreach (array_keys($this->columns) as $field) {
            if ($field === 'image' || str_ends_with($field, '_image') || in_array($field, ['photo', 'thumbnail', 'poster'], true)) {
                $imageFields[] = $field;
            }
        }

        return view('admin.crud.index', [
            'rows' => $rows, 'columns' => $this->columns, 'route' => $this->route,
            'title' => $this->title, 'singular' => $this->singular,
            'q' => $q, 'status' => $status, 'filters' => $filters, 'activeFilters' => $activeFilters,
            'hasStatus' => $hasStatus, 'perPage' => $perPage, 'imageFields' => $imageFields,
            'description' => $this->indexDescription,
            'canReorder' => $canReorder,
            'rowDetailModal' => $this->rowDetailModal,
        ]);
    }

    public function create(): View
    {
        return $this->form(new $this->model);
    }

    public function edit(string $id): View
    {
        return $this->form($this->model::findOrFail($id));
    }

    public function store(Request $request): RedirectResponse
    {
        $record = new $this->model;
        $this->save($request, $record);

        return redirect()->route("admin.{$this->route}.index")->with('status', "{$this->singular} ditambahkan.");
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $record = $this->model::findOrFail($id);
        $this->save($request, $record);

        return redirect()->route("admin.{$this->route}.index")->with('status', "{$this->singular} disimpan.");
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->model::findOrFail($id)->delete();

        return redirect()->route("admin.{$this->route}.index")->with('status', "{$this->singular} dihapus.");
    }

    public function reorder(Request $request)
    {
        abort_unless($this->orderBy === 'sort', 404);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:5000'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $ids = array_map('intval', $validated['ids']);
        $currentIds = $this->model::query()->orderBy('sort')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        abort_unless(count($ids) === count($currentIds) && array_diff($ids, $currentIds) === [], 422);

        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                $this->model::query()->whereKey($id)->update(['sort' => $position]);
            }
        });

        return response()->json(['message' => 'Urutan berhasil disimpan.']);
    }

    protected function with(): array
    {
        return [];
    }

    /** Filter tambahan pada halaman daftar. */
    protected function filters(): array
    {
        return [];
    }

    /**
     * Kolom pencarian teks. Bila tidak diatur, pakai kolom tabel yang bukan
     * relasi/angka/status/tanggal.
     */
    protected function searchable(): array
    {
        if ($this->searchColumns) {
            return $this->searchColumns;
        }

        $skip = ['created_at', 'updated_at', 'is_active', 'is_published', 'featured', 'sort',
            'price_from', 'rating', 'read_time', 'weight_gram'];

        return array_values(array_filter(array_keys($this->columns), function (string $column) use ($skip) {
            return ! str_contains($column, '.') && ! in_array($column, $skip, true);
        }));
    }

    protected function form(Model $record): View
    {
        $fields = $this->fields($record);
        $fieldMap = [];
        foreach ($fields as $field) {
            $fieldMap[$field['name']] = $field;
        }

        return view('admin.crud.form', [
            'record' => $record, 'fields' => $fields, 'fieldMap' => $fieldMap,
            'sections' => $this->buildSections($fields),
            'route' => $this->route, 'title' => $this->title, 'singular' => $this->singular,
            'description' => $this->indexDescription, 'previewKind' => $this->previewKind,
            'previewUrl' => $this->previewUrl($record),
            'rowDetailModal' => $this->rowDetailModal,
            'seoIndicator' => $this->seoIndicator,
            'seoMeta' => $this->seoMeta($record),
        ]);
    }

    /**
     * Pastikan setiap field masuk tepat satu kartu. Field yang belum dipetakan
     * otomatis masuk kartu "Pengaturan tambahan".
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    protected function buildSections(array $fields): array
    {
        $names = array_column($fields, 'name');

        $sections = $this->formSections ?: [[
            'id' => 'utama', 'title' => 'Detail '.$this->singular, 'icon' => 'file-text',
            'desc' => 'Lengkapi informasi di bawah ini, lalu simpan perubahan.',
            'fields' => $names,
        ]];

        $used = [];
        foreach ($sections as &$section) {
            if (! empty($section['tabs'])) {
                // Kartu bertab: tiap tab punya daftar field sendiri.
                foreach ($section['tabs'] as &$tab) {
                    $tab['fields'] = array_values(array_intersect($tab['fields'] ?? [], $names));
                }
                unset($tab);
                $section['fields'] = array_merge(...array_column($section['tabs'], 'fields'));
            }
            $section['fields'] = array_values(array_intersect($section['fields'] ?? [], $names));
            $used = array_merge($used, $section['fields']);
        }
        unset($section);

        $left = array_values(array_diff($names, $used));
        if ($left) {
            $sections[] = [
                'id' => 'lainnya', 'title' => 'Pengaturan tambahan', 'icon' => 'sliders-horizontal',
                'desc' => 'Opsi lanjutan. Buka bagian ini hanya bila diperlukan.',
                'fields' => $left, 'collapsible' => true,
            ];
        }

        return $sections;
    }

    protected function save(Request $request, Model $record): void
    {
        $fields = $this->fields($record);
        $rules = [];
        $attributes = [];

        foreach ($fields as $f) {
            if (($f['persist'] ?? true) === false) {
                continue;
            }
            $name = $f['name'];
            $fieldRules = (array) ($f['rules'] ?? ['nullable']);

            // Teks tanpa batas eksplisit memakai 300 karakter agar aman & konsisten.
            if (in_array($f['type'], ['text', 'textarea'], true) && ! $this->hasRule($fieldRules, 'max:')) {
                $fieldRules[] = 'max:300';
            }

            $rules[$name] = $fieldRules;
            $attributes[$name] = mb_strtolower($f['label'] ?? $name);

            if ($f['type'] === 'json') {
                $rules[$name] = array_merge((array) $rules[$name], ['json']);
            }
            if ($f['type'] === 'image') {
                $rules[$name.'_file'] = ['nullable', 'image', 'max:4096'];
                $attributes[$name.'_file'] = 'file '.$attributes[$name];
            }
            if ($f['type'] === 'video') {
                $rules[$name.'_file'] = ['nullable', 'mimes:mp4,webm', 'max:'.($f['max_kb'] ?? 51200)];
                $attributes[$name.'_file'] = 'file '.$attributes[$name];
            }
            if ($f['type'] === 'checkbox') {
                $rules[$name] = ['nullable', 'boolean'];
            }
        }

        $messages = [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'boolean' => ':attribute tidak valid.',
            'image' => ':attribute harus berupa file gambar.',
            'mimes' => ':attribute harus berupa file MP4 atau WebM.',
            'exists' => ':attribute yang dipilih tidak valid.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'json' => ':attribute harus berupa JSON yang valid.',
            'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'unique' => ':attribute sudah dipakai.',
        ];
        foreach ($fields as $f) {
            if (in_array($f['type'], ['image', 'video'], true)) {
                $messages[$f['name'].'_file.max'] = ':attribute maksimal :max KB.';
            }
            if ($f['type'] === 'range') {
                $messages[$f['name'].'.max'] = ':attribute maksimal :max.';
            }
        }

        $validated = $request->validate($rules, $messages, $attributes);

        $data = [];

        foreach ($fields as $f) {
            if (($f['persist'] ?? true) === false) {
                continue;
            }
            $name = $f['name'];
            $value = $validated[$name] ?? null;

            $value = match ($f['type']) {
                'checkbox' => $request->boolean($name),
                'json' => $value === null || $value === '' ? [] : json_decode($value, true),
                'number' => $value === null || $value === '' ? 0 : (int) $value,
                'range' => $value === null || $value === '' ? (int) ($f['default'] ?? 0) : (int) $value,
                'select', 'choice' => $value === null || $value === '' ? ($f['default'] ?? null) : $value,
                'image' => $request->hasFile($name.'_file')
                    ? 'storage/'.OptimizedImage::store($request->file($name.'_file'), 'uploads')
                    : ($value === '' ? null : $value),
                'video' => $request->hasFile($name.'_file')
                    ? 'storage/'.$request->file($name.'_file')->store('promo-videos', 'public')
                    : ($value === '' ? null : $value),
                default => $value === '' ? null : $value,
            };
            $data[$name] = $this->normalizeFieldValue($name, $value, $record);
        }
        $data = $this->normalizeFormData($data, $record);

        if ($this->slugFrom && empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug((string) ($data[$this->slugFrom] ?? 'item'), $record);
        }

        if (! $record->exists && $this->orderBy === 'sort') {
            $data['sort'] = ((int) $this->model::query()->max('sort')) + 1;
        }

        $record->fill($data)->save();
    }

    protected function normalizeFieldValue(string $name, mixed $value, Model $record): mixed
    {
        return $value;
    }

    protected function normalizeFormData(array $data, Model $record): array
    {
        return $data;
    }

    /** @param  array<int, mixed>  $rules */
    protected function hasRule(array $rules, string $prefix): bool
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, $prefix)) {
                return true;
            }
        }

        return false;
    }

    protected function uniqueSlug(string $source, Model $record): string
    {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $i = 2;
        while ($this->model::where('slug', $slug)->where('id', '!=', $record->id ?? 0)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Aturan unik slug yang mengabaikan record saat ini. */
    protected function slugRules(?Model $record, string $table): array
    {
        return ['nullable', 'alpha_dash', 'max:120', Rule::unique($table, 'slug')->ignore($record?->id)];
    }
}
