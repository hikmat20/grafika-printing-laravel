<?php

namespace App\Http\Controllers\Admin;

use App\Models\Region;
use Illuminate\Database\Eloquent\Model;

class RegionController extends CrudController
{
    protected string $model = Region::class;
    protected string $route = 'regions';
    protected string $title = 'Wilayah Tujuan Kirim';
    protected string $singular = 'Wilayah';
    protected string $orderBy = 'sort';
    protected ?string $slugFrom = 'city';
    protected array $columns = ['city' => 'Kota/Kabupaten', 'province' => 'Provinsi', 'group' => 'Zona tarif'];

    protected function fields(?Model $record = null): array
    {
        $groups = collect((array) setting('shipping.groups', []))->map(fn ($g, $k) => ($g['label'] ?? $k).' ('.$k.')')->all();

        return [
            ['name' => 'city', 'label' => 'Kota / Kabupaten', 'type' => 'text', 'rules' => ['required', 'max:120']],
            ['name' => 'province', 'label' => 'Provinsi', 'type' => 'text', 'rules' => ['required', 'max:120']],
            ['name' => 'group', 'label' => 'Zona tarif', 'type' => 'select', 'rules' => ['required', 'string', 'max:40'], 'options' => $groups],
            ['name' => 'slug', 'label' => 'Slug (kosongkan agar otomatis)', 'type' => 'text', 'rules' => $this->slugRules($record, 'regions')],
            ['name' => 'sort', 'label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }
}
