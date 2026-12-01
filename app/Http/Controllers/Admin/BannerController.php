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
    protected array $columns = ['title' => 'Judul', 'cta_label' => 'Tombol', 'is_active' => 'Aktif', 'sort' => 'Urutan'];

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'eyebrow', 'label' => 'Label kecil di atas judul', 'type' => 'text', 'rules' => ['nullable', 'max:80']],
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'rules' => ['required', 'max:150']],
            ['name' => 'text', 'label' => 'Teks', 'type' => 'textarea', 'rules' => ['nullable', 'max:500']],
            ['name' => 'image', 'label' => 'Gambar', 'type' => 'image', 'rules' => ['nullable', 'max:255']],
            ['name' => 'image_alt', 'label' => 'Teks alternatif gambar', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
            ['name' => 'cta_label', 'label' => 'Teks tombol', 'type' => 'text', 'rules' => ['nullable', 'max:60']],
            ['name' => 'cta_url', 'label' => 'Tautan tombol (mis. /layanan/cetak-banner)', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox'],
            ['name' => 'sort', 'label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }
}
