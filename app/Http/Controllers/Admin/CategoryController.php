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
    protected array $columns = ['image' => 'Gambar', 'name' => 'Nama', 'slug' => 'Slug', 'icon' => 'Ikon'];

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'rules' => ['required', 'max:120']],
            ['name' => 'slug', 'label' => 'Slug (kosongkan agar otomatis)', 'type' => 'text', 'rules' => $this->slugRules($record, 'categories')],
            ['name' => 'icon', 'label' => 'Ikon (nama Lucide, mis. layers, printer)', 'type' => 'text', 'rules' => ['required', 'max:60']],
            ['name' => 'image', 'label' => 'Gambar kategori', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Opsional. Jika dikosongkan, beranda memakai gambar dari layanan pertama di kategori ini. Format JPG, PNG, WEBP, atau GIF; maksimal 4 MB.'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'max:1000']],
        ];
    }
}
