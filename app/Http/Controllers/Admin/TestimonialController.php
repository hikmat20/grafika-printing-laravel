<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

class TestimonialController extends CrudController
{
    protected string $model = Testimonial::class;
    protected string $route = 'testimonials';
    protected string $title = 'Testimoni';
    protected string $singular = 'Testimoni';
    protected string $orderBy = 'sort';
    protected array $columns = ['name' => 'Nama', 'role' => 'Peran', 'rating' => 'Rating', 'sort' => 'Urutan'];

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'max:100']],
            ['name' => 'role', 'label' => 'Peran (mis. Mahasiswa Akhir)', 'type' => 'text', 'rules' => ['nullable', 'max:100']],
            ['name' => 'rating', 'label' => 'Rating (1-5)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:5']],
            ['name' => 'text', 'label' => 'Isi testimoni', 'type' => 'textarea', 'rules' => ['required', 'max:1000']],
            ['name' => 'sort', 'label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }
}
