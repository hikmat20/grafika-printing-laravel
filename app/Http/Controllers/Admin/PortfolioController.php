<?php

namespace App\Http\Controllers\Admin;

use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Model;

class PortfolioController extends CrudController
{
    protected string $model = PortfolioItem::class;
    protected string $route = 'portfolio';
    protected string $title = 'Portofolio';
    protected string $singular = 'Portofolio';
    protected string $orderBy = 'sort';
    protected ?string $slugFrom = 'title';
    protected array $columns = ['title' => 'Judul', 'category' => 'Kategori', 'client' => 'Klien', 'sort' => 'Urutan'];

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'rules' => ['required', 'max:150']],
            ['name' => 'slug', 'label' => 'Slug (kosongkan agar otomatis)', 'type' => 'text', 'rules' => $this->slugRules($record, 'portfolio_items')],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'text', 'rules' => ['nullable', 'max:80']],
            ['name' => 'client', 'label' => 'Klien', 'type' => 'text', 'rules' => ['nullable', 'max:120']],
            ['name' => 'image', 'label' => 'Gambar', 'type' => 'image', 'rules' => ['nullable', 'max:255']],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'max:1000']],
            ['name' => 'sort', 'label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }
}
