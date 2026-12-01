<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Dasar CRUD admin berbasis konfigurasi field. Turunannya cukup mendefinisikan
 * model, nama rute, kolom tabel, dan daftar field formulir.
 *
 * Tipe field: text, textarea, number, checkbox, date, select, json, image.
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

    /** Field slug yang dibuat otomatis dari field ini bila dikosongkan. */
    protected ?string $slugFrom = null;

    protected string $orderBy = 'id';

    /** @return array<int, array<string, mixed>> */
    abstract protected function fields(?Model $record = null): array;

    public function index(): View
    {
        $rows = $this->model::query()->with($this->with())->orderBy($this->orderBy)->paginate(20);

        return view('admin.crud.index', [
            'rows' => $rows, 'columns' => $this->columns, 'route' => $this->route,
            'title' => $this->title, 'singular' => $this->singular,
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

    protected function with(): array
    {
        return [];
    }

    protected function form(Model $record): View
    {
        return view('admin.crud.form', [
            'record' => $record, 'fields' => $this->fields($record), 'route' => $this->route,
            'title' => $this->title, 'singular' => $this->singular,
        ]);
    }

    protected function save(Request $request, Model $record): void
    {
        $fields = $this->fields($record);
        $rules = [];
        foreach ($fields as $f) {
            $rules[$f['name']] = $f['rules'] ?? ['nullable'];
            if ($f['type'] === 'json') {
                $rules[$f['name']] = array_merge((array) $rules[$f['name']], ['json']);
            }
            if ($f['type'] === 'image') {
                $rules[$f['name'].'_file'] = ['nullable', 'image', 'max:4096'];
            }
            if ($f['type'] === 'checkbox') {
                $rules[$f['name']] = ['nullable', 'boolean'];
            }
        }

        $validated = $request->validate($rules);
        $data = [];

        foreach ($fields as $f) {
            $name = $f['name'];
            $value = $validated[$name] ?? null;

            $data[$name] = match ($f['type']) {
                'checkbox' => $request->boolean($name),
                'json' => $value === null || $value === '' ? [] : json_decode($value, true),
                'number' => $value === null || $value === '' ? 0 : (int) $value,
                'image' => $request->hasFile($name.'_file')
                    ? 'storage/'.$request->file($name.'_file')->store('uploads', 'public')
                    : $value,
                default => $value === '' ? null : $value,
            };
        }

        if ($this->slugFrom && empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug((string) ($data[$this->slugFrom] ?? 'item'), $record);
        }

        $record->fill($data)->save();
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
