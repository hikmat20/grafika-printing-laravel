<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', '');
        // Kategori nonaktif/tidak dikenal diabaikan: tampilkan semua layanan.
        $activeCategory = $kategori !== '' ? Category::active()->where('slug', $kategori)->first() : null;
        $kategori = $activeCategory ? $kategori : '';

        $sortOptions = [
            'populer' => 'Paling populer',
            'nama-az' => 'Nama A-Z',
            'nama-za' => 'Nama Z-A',
            'harga-rendah' => 'Harga Terendah',
            'harga-tinggi' => 'Harga Tertinggi',
        ];
        $sort = (string) $request->query('sort', 'populer');
        if (! array_key_exists($sort, $sortOptions)) {
            $sort = 'populer';
        }

        $services = Service::active()->with('category')
            ->withSum('orderItems', 'qty')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('short', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->when($kategori !== '', fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $kategori)))
            ->when($sort === 'populer', fn ($query) => $query->orderByDesc('order_items_sum_qty')->orderBy('sort')->orderBy('name'))
            ->when($sort === 'nama-az', fn ($query) => $query->orderBy('name'))
            ->when($sort === 'nama-za', fn ($query) => $query->orderByDesc('name'))
            ->when($sort === 'harga-rendah', fn ($query) => $query->orderBy('price_from')->orderBy('name'))
            ->when($sort === 'harga-tinggi', fn ($query) => $query->orderByDesc('price_from')->orderBy('name'))
            ->get();

        return view('pages.services', [
            'services' => $services,
            'categories' => Category::active()->withCount(['allServices as services_count' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('sort')->get(),
            'totalServices' => Service::active()->count(),
            'q' => $q,
            'kategori' => $kategori,
            'sort' => $sort,
            'sortOptions' => $sortOptions,
            'activeCategory' => $activeCategory,
            'seo' => $activeCategory
                // Halaman kategori: judul/deskripsi sendiri dan canonical ke URL kategori (bukan /layanan).
                ? [
                    'title' => $activeCategory->seoTitle(setting('tenant.city', ''), setting('tenant.name', config('app.name'))),
                    'description' => $activeCategory->seoDescription(setting('tenant.name', config('app.name'))),
                    'canonical' => route('services.index', ['kategori' => $activeCategory->slug]),
                    'image' => $activeCategory->image,
                ]
                : [
                    'title' => setting('tenant.seo.pages.services.title'),
                    'description' => setting('tenant.seo.pages.services.description'),
                ],
        ]);
    }

    public function show(Service $service): View
    {
        abort_unless($service->is_active, 404);

        $related = Service::active()->with('category')->whereIn('slug', $service->related ?? [])->get();
        if ($related->isEmpty()) {
            $related = Service::active()->with('category')->where('category_id', $service->category_id)
                ->where('id', '!=', $service->id)->limit(3)->get();
        }

        $city = setting('tenant.city', '');
        $site = setting('tenant.name', config('app.name'));

        return view('pages.service', [
            'service' => $service->load('category'),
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
}
