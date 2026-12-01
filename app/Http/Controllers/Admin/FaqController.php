<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use App\Models\FaqGroup;
use Illuminate\Database\Eloquent\Model;

class FaqController extends CrudController
{
    protected string $model = Faq::class;
    protected string $route = 'faqs';
    protected string $title = 'FAQ';
    protected string $singular = 'FAQ';
    protected string $orderBy = 'sort';
    protected array $columns = ['question' => 'Pertanyaan', 'group.name' => 'Grup', 'featured' => 'Di beranda', 'sort' => 'Urutan'];

    protected function with(): array
    {
        return ['group'];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'faq_group_id', 'label' => 'Grup', 'type' => 'select', 'rules' => ['required', 'exists:faq_groups,id'],
                'options' => FaqGroup::orderBy('sort')->pluck('name', 'id')->all()],
            ['name' => 'question', 'label' => 'Pertanyaan', 'type' => 'text', 'rules' => ['required', 'max:255']],
            ['name' => 'answer', 'label' => 'Jawaban', 'type' => 'textarea', 'rules' => ['required', 'max:3000']],
            ['name' => 'featured', 'label' => 'Tampilkan di beranda', 'type' => 'checkbox'],
            ['name' => 'sort', 'label' => 'Urutan', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }
}
