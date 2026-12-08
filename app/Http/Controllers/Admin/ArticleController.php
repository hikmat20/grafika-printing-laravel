<?php

namespace App\Http\Controllers\Admin;

use App\Models\Article;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class ArticleController extends CrudController
{
    protected string $model = Article::class;
    protected string $route = 'articles';
    protected string $title = 'Artikel';
    protected string $singular = 'Artikel';
    protected string $orderBy = 'published_at';
    protected ?string $slugFrom = 'title';
    protected array $columns = ['title' => 'Judul', 'category' => 'Kategori', 'published_at' => 'Terbit', 'is_published' => 'Terbit?'];

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'rules' => ['required', 'max:200']],
            ['name' => 'slug', 'label' => 'Slug (kosongkan agar otomatis)', 'type' => 'text', 'rules' => $this->slugRules($record, 'articles')],
            ['name' => 'category', 'label' => 'Kategori artikel', 'type' => 'text', 'rules' => ['nullable', 'max:80']],
            ['name' => 'published_at', 'label' => 'Tanggal terbit', 'type' => 'date', 'rules' => ['nullable', 'date']],
            ['name' => 'author', 'label' => 'Penulis', 'type' => 'text', 'rules' => ['nullable', 'max:100']],
            ['name' => 'read_time', 'label' => 'Waktu baca (menit)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:120']],
            ['name' => 'image', 'label' => 'Gambar', 'type' => 'image', 'rules' => ['nullable', 'max:255']],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
            ['name' => 'excerpt', 'label' => 'Ringkasan', 'type' => 'textarea', 'rules' => ['nullable', 'max:600']],
            ['name' => 'body', 'label' => 'Isi artikel', 'type' => 'json', 'editor' => 'article-body',
                'help' => 'Susun artikel per blok. Untuk daftar poin, tulis satu poin per baris.'],
            ['name' => 'services', 'label' => 'Layanan terkait', 'type' => 'json', 'editor' => 'service-list',
                'options' => Service::query()->orderBy('name')->get()->mapWithKeys(fn (Service $service) => [$service->slug => $service->name.' — '.$service->slug])->all(),
                'help' => 'Pilih layanan yang ingin ditautkan pada artikel ini.'],
            ['name' => 'is_published', 'label' => 'Terbitkan', 'type' => 'checkbox'],
        ];
    }
}
