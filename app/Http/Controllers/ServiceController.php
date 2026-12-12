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

        $services = Service::active()->with('category')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('short', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->when($kategori !== '', fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $kategori)))
            ->orderBy('sort')->get();

        return view('pages.services', [
            'services' => $services,
            'categories' => Category::withCount(['allServices as services_count' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('sort')->get(),
            'totalServices' => Service::active()->count(),
            'q' => $q,
            'kategori' => $kategori,
            'seo' => [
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
                'title' => "{$service->name} di {$city} - Mulai ".rupiah($service->price_from)."/{$service->unit} | {$site}",
                'description' => ($service->short ?? '')." Mulai ".rupiah($service->price_from)." per {$service->unit}.",
                'image' => $service->image,
            ],
        ]);
    }
}
