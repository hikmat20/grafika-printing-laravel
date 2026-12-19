<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FaqGroup;
use App\Models\PortfolioItem;
use App\Models\Region;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Mengisi konten contoh dari tenant dummy "Smart Printing"
 * (database/seeders/data/smart-printing.json, hasil ekspor dari mockup).
 * Aman dijalankan ulang: data dicocokkan lewat slug / key.
 */
class SmartPrintingSeeder extends Seeder
{
    public function run(): void
    {
        $d = json_decode(file_get_contents(__DIR__.'/data/smart-printing.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->settings($d);
        $this->regions();
        $this->catalog($d);
        $this->content($d);

        Setting::flush();
    }

    private function settings(array $d): void
    {
        // Paket "shop" (Grafika) menimpa teks bawaan: promo bar, hero, teks halaman, teks beranda.
        $shop = $d['packageText']['shop'] ?? [];
        $tenant = array_replace_recursive($d['tenant'], $shop['tenant'] ?? []);
        $pageText = array_replace_recursive($d['pageText'], $shop['pageText'] ?? []);
        $homeText = array_replace_recursive($d['homeText'], $shop['homeText'] ?? []);

        $pairs = [
            'tenant' => $tenant,
            'pageText' => $pageText,
            'homeText' => $homeText,
            'trust' => $d['trust'],
            'why' => $d['why'],
            'steps' => $d['steps'],
            'clients' => $d['clients'],
            'facilities' => $d['facilities'],
            'orderStatus' => $d['orderStatus'],
            'shipping' => Arr::except($d['shipping'], ['weightGram']),
        ];

        foreach ($pairs as $key => $value) {
            // Jangan timpa pengaturan yang sudah diubah admin bila seeder dijalankan ulang.
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function regions(): void
    {
        $rows = json_decode(file_get_contents(__DIR__.'/data/regions.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $r) {
            Region::firstOrCreate(['slug' => $r['slug']], Arr::only($r, ['province', 'city', 'group', 'sort']));
        }
    }

    private function catalog(array $d): void
    {
        $catIds = [];
        foreach ($d['categories'] as $i => $c) {
            $cat = Category::updateOrCreate(['slug' => $c['slug']], [
                'name' => $c['name'],
                'icon' => $c['icon'],
                'description' => $c['description'] ?? null,
                'sort' => $i,
            ]);
            $catIds[$c['slug']] = $cat->id;
        }

        foreach ($d['services'] as $i => $s) {
            Service::updateOrCreate(['slug' => $s['slug']], [
                'category_id' => $catIds[$s['category']],
                'name' => $s['name'],
                'featured' => (bool) ($s['featured'] ?? false),
                'image' => $s['image'] ?? null,
                'image_alt' => $s['imageAlt'] ?? null,
                'short' => $s['short'] ?? null,
                'description' => $s['description'] ?? null,
                'price_from' => (int) $s['priceFrom'],
                'unit' => $s['unit'],
                'eta' => $s['eta'] ?? null,
                'weight_gram' => $d['shipping']['weightGram'][$s['slug']] ?? null,
                'specs' => $s['specs'] ?? [],
                'options' => $s['options'] ?? [],
                'pricing' => $s['pricing'] ?? [],
                'faqs' => $s['faqs'] ?? [],
                'related' => $s['related'] ?? [],
                'sort' => $i,
            ]);
        }
    }

    private function content(array $d): void
    {
        foreach ($d['portfolio'] as $i => $p) {
            PortfolioItem::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'],
                'category' => $p['category'] ?? null,
                'image' => $p['image'] ?? null,
                'image_alt' => $p['imageAlt'] ?? null,
                'description' => $p['description'] ?? null,
                'client' => $p['client'] ?? null,
                'sort' => $i,
            ]);
        }

        if (Testimonial::count() === 0) {
            foreach ($d['testimonials'] as $i => $t) {
                Testimonial::create([
                    'name' => $t['name'], 'role' => $t['role'] ?? null,
                    'rating' => $t['rating'] ?? 5, 'text' => $t['text'], 'sort' => $i,
                ]);
            }
        }

        $groupIds = [];
        foreach ($d['faqGroups'] as $i => $g) {
            $groupIds[$g['slug']] = FaqGroup::updateOrCreate(['slug' => $g['slug']], [
                'name' => $g['name'], 'icon' => $g['icon'] ?? 'circle-help', 'sort' => $i,
            ])->id;
        }
        if (Faq::count() === 0) {
            foreach ($d['faqs'] as $i => $f) {
                Faq::create([
                    'faq_group_id' => $groupIds[$f['group']],
                    'question' => $f['q'],
                    'answer' => Arr::get($f, 'byPackage.shop.a', $f['a']),
                    'featured' => (bool) ($f['featured'] ?? false),
                    'sort' => $i,
                ]);
            }
        }

        foreach ($d['articles'] as $a) {
            Article::updateOrCreate(['slug' => $a['slug']], [
                'title' => $a['title'],
                'category' => $a['category'] ?? null,
                'published_at' => $a['date'] ?? now(),
                'author' => $a['author'] ?? null,
                'read_time' => $a['readTime'] ?? 3,
                'image' => $this->ext($a['image'] ?? null),
                'image_alt' => $a['imageAlt'] ?? null,
                'excerpt' => $a['excerpt'] ?? null,
                'body' => array_map(fn ($b) => Arr::only($b, ['type', 'text', 'items']), $a['body'] ?? []),
                'services' => $a['services'] ?? [],
            ]);
        }

        if (Banner::count() === 0) {
            foreach ($d['banners'] as $i => $b) {
                $slug = $b['cta']['slug'] ?? null;
                $route = $b['cta']['route'] ?? 'services';
                $url = $route === 'service' && $slug ? '/layanan/'.$slug : '/layanan';
                Banner::create([
                    'eyebrow' => $b['eyebrow'] ?? null,
                    'title' => $b['title'],
                    'text' => $b['text'] ?? null,
                    'layout' => $b['layout'] ?? 'split',
                    'background_color' => $b['backgroundColor'] ?? null,
                    'image_position' => $b['imagePosition'] ?? 'right',
                    'image' => $b['image'] ?? null,
                    'image_mobile' => $b['imageMobile'] ?? null,
                    'image_alt' => $b['imageAlt'] ?? null,
                    'image_link' => $b['imageLink'] ?? null,
                    'mobile_mode' => (($b['mobileLayout'] ?? 'inherit') !== 'inherit' || ! empty($b['imageMobile'])) ? 'custom' : 'inherit',
                    'mobile_layout' => in_array($b['mobileLayout'] ?? null, ['split', 'image'], true) ? $b['mobileLayout'] : ($b['layout'] ?? 'split'),
                    'mobile_image_position' => $b['mobileImagePosition'] ?? 'right',
                    'cta_label' => $b['cta']['label'] ?? 'Lihat Layanan',
                    'cta_url' => $url,
                    'is_active' => $b['isActive'] ?? true,
                    'sort' => $i,
                ]);
            }
        }
    }

    /** Path gambar di data mockup kadang tanpa ekstensi; semua gambar demo berformat SVG. */
    private function ext(?string $path): ?string
    {
        if ($path && ! preg_match('/\.(svg|png|jpe?g|webp)$/i', $path)) {
            return $path.'.svg';
        }

        return $path;
    }
}
