<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\FaqGroup;
use App\Models\PortfolioItem;
use App\Models\PromoVideo;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $categories = Category::active()->withCount(['services'])->orderBy('sort')->get();
        $featured = Service::active()->with('category')->where('featured', true)
            ->orderBy('sort')->limit((int) config('grafika.home_featured_limit', 8))->get();
        $latest = Service::active()->with('category')->orderByDesc('id')->limit(8)->get();
        $catshow = Category::active()->with(['services' => fn ($q) => $q->limit(6)->with('category')])->orderBy('sort')->get()
            ->filter(fn ($c) => $c->services->isNotEmpty())->values();

        return view('pages.home', [
            'banners' => Banner::where('is_active', true)->orderBy('sort')->get(),
            'promoVideos' => PromoVideo::with(['items' => fn ($query) => $query->where('is_active', true)])
                ->where('is_active', true)->orderBy('sort')->get(),
            'categories' => $categories,
            'featured' => $featured,
            'latest' => $latest,
            'catshow' => $catshow,
            'testimonials' => Testimonial::orderBy('sort')->get(),
            'articles' => Article::published()->limit(3)->get(),
            'seo' => $this->seo('home'),
        ]);
    }

    public function pricing(): View
    {
        return view('pages.pricing', [
            'categories' => Category::active()->with('services')->orderBy('sort')->get(),
            'seo' => $this->seo('pricing'),
        ]);
    }

    public function portfolio(): View
    {
        return view('pages.portfolio', [
            'items' => PortfolioItem::orderBy('sort')->get(),
            'seo' => $this->seo('portfolio'),
        ]);
    }

    public function about(): View
    {
        return view('pages.about', ['seo' => $this->seo('about')]);
    }

    public function contact(): View
    {
        return view('pages.contact', ['seo' => $this->seo('contact')]);
    }

    public function contactSend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        Notifier::newMessage(ContactMessage::create($data));

        return redirect()->route('contact')->with('status', 'Terima kasih, pesan Anda sudah kami terima. Kami balas secepatnya.');
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'groups' => FaqGroup::with('faqs')->orderBy('sort')->get(),
            'seo' => $this->seo('faq'),
        ]);
    }

    public function sitemap(): Response
    {
        $urls = collect([route('home'), route('services.index'), route('pricing'), route('portfolio'), route('about'), route('contact'), route('faq'), route('blog.index')])
            ->merge(Service::active()->get(['slug', 'updated_at'])->map(fn (Service $s) => [
                'loc' => route('services.show', $s),
                'lastmod' => $s->updated_at?->toDateString(),
            ]))
            ->merge(Article::published()->pluck('slug')->map(fn ($s) => route('blog.show', $s)))
            // Halaman kategori aktif yang punya layanan aktif.
            ->merge(Category::active()->whereHas('services')->get(['slug', 'updated_at'])->map(fn (Category $c) => [
                'loc' => route('services.index', ['kategori' => $c->slug]),
                'lastmod' => $c->updated_at?->toDateString(),
            ]));

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    /** Judul & deskripsi SEO halaman dari pengaturan tenant. */
    protected function seo(string $page): array
    {
        return [
            'title' => setting("tenant.seo.pages.$page.title"),
            'description' => setting("tenant.seo.pages.$page.description"),
        ];
    }
}
