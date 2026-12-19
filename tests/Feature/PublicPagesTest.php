<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\PromoVideo;
use App\Models\Setting;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_publik_dapat_dibuka(): void
    {
        foreach (['/', '/layanan', '/harga', '/portofolio', '/tentang', '/kontak', '/faq', '/blog', '/keranjang', '/status-pesanan', '/masuk', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_beranda_menampilkan_data_tenant(): void
    {
        $this->get('/')
            ->assertSee('Smart Printing', false)
            ->assertSee('Fotocopy', false)
            ->assertSee('og:image" content="'.asset('assets/images/logo/logo-mark.png').'"', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('data-skeleton', false);
    }

    public function test_banner_mendukung_gambar_penuh_dan_gambar_khusus_mobile(): void
    {
        Banner::create([
            'title' => 'Promo Gambar Penuh',
            'layout' => 'image',
            'background_color' => '#123456',
            'background_image' => 'storage/uploads/banner-latar.webp',
            'image' => 'storage/uploads/promo-desktop.png',
            'image_mobile' => 'storage/uploads/promo-mobile.png',
            'image_alt' => 'Promo cetak spesial',
            'image_link' => '/layanan',
            'mobile_mode' => 'custom',
            'mobile_layout' => 'image',
            'is_active' => true,
            'sort' => 99,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('banner-layout-image', false)
            ->assertSee('banner-mobile-layout-image', false)
            ->assertSee('--banner-background: #123456', false)
            ->assertSee('has-banner-background', false)
            ->assertSee('banner-latar.webp', false)
            ->assertSee('promo-mobile.png', false)
            ->assertSee('/layanan', false);
    }

    public function test_banner_teks_gambar_memakai_warna_latar_dan_teks_menyesuaikan(): void
    {
        Banner::query()->delete();
        $banner = Banner::create([
            'title' => 'Tema Natal', 'layout' => 'split', 'background_color' => '#ffffff',
            'image' => 'storage/uploads/natal.webp', 'is_active' => true, 'sort' => 1,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('--banner-background: #ffffff', false)
            ->assertSee('banner-has-background banner-bg-light', false);

        $banner->update(['background_color' => '#253b82']);
        $this->get('/')->assertOk()
            ->assertSee('--banner-background: #253b82', false)
            ->assertDontSee('banner-bg-light', false);
    }

    public function test_gambar_latar_banner_mengikuti_cara_tampil_skala_dan_transparansi(): void
    {
        Banner::query()->delete();
        $banner = Banner::create([
            'title' => 'Pola', 'layout' => 'split', 'image' => 'storage/uploads/a.webp',
            'background_image' => 'storage/uploads/pola.webp', 'background_mode' => 'repeat',
            'background_repeat' => 'x', 'background_scale' => 40, 'background_opacity' => 60,
            'is_active' => true, 'sort' => 1,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('has-banner-background banner-bg-repeat banner-bg-repeat-x', false)
            ->assertSee('--banner-bg-opacity: 0.6', false)
            ->assertSee('--banner-bg-scale: 40%', false);

        // Banner lama (nilai bawaan database) tetap tampil seperti sebelumnya: Fit tanpa transparansi.
        $banner->update(['background_mode' => 'fit', 'background_opacity' => 100]);
        $this->get('/')->assertOk()
            ->assertSee('has-banner-background banner-bg-fit', false)
            ->assertDontSee('--banner-bg-opacity', false)
            ->assertDontSee('--banner-bg-scale', false);
    }

    public function test_banner_memakai_media_dan_layout_per_perangkat(): void
    {
        Banner::query()->delete();
        $banner = Banner::create([
            'title' => 'Per Perangkat', 'layout' => 'split', 'media_type' => 'image',
            'image' => 'storage/uploads/desktop.webp', 'video' => 'storage/promo-videos/desktop.mp4',
            'tablet_mode' => 'custom', 'tablet_layout' => 'image', 'tablet_media_type' => 'video', 'tablet_video' => 'storage/promo-videos/tablet.mp4',
            'mobile_mode' => 'custom', 'mobile_layout' => 'split', 'mobile_media_type' => 'image', 'image_mobile' => 'storage/uploads/mobile.webp',
            'image_alt' => 'Promo per perangkat', 'is_active' => true, 'sort' => 1,
        ]);

        // Desktop memilih gambar: video desktop tidak dipakai; tablet memakai videonya sendiri.
        $this->get('/')->assertOk()
            ->assertSee('banner-layout-split banner-tablet-layout-image banner-mobile-layout-split', false)
            ->assertSee('banner-media-desktop-image banner-media-tablet-video banner-media-mobile-image', false)
            ->assertSee('srcset="'.asset('storage/uploads/mobile.webp').'"', false)
            ->assertSee('class="banner-video on-tablet" data-banner-video="'.asset('storage/promo-videos/tablet.mp4').'"', false)
            ->assertDontSee('desktop.mp4', false)
            ->assertSee('aria-label="Promo per perangkat"', false);

        // Tablet & mobile mengikuti desktop yang kini memakai video.
        $banner->update(['media_type' => 'video', 'tablet_mode' => 'inherit', 'mobile_mode' => 'inherit']);
        $this->get('/')->assertOk()
            ->assertSee('banner-media-desktop-video banner-media-tablet-video banner-media-mobile-video', false)
            ->assertSee('class="banner-video on-desktop on-tablet on-mobile"', false)
            ->assertDontSee('<picture>', false);
    }

    public function test_kategori_nonaktif_disembunyikan_dan_halaman_kategori_punya_seo(): void
    {
        $cat = \App\Models\Category::whereHas('services')->firstOrFail();
        $cat->update(['description' => 'Deskripsi kategori untuk pengujian.', 'seo_title' => null, 'seo_description' => null]);
        $url = route('services.index', ['kategori' => $cat->slug]);

        $this->get($url)->assertOk()
            ->assertSee('<h1 id="page-title">'.e($cat->name).'</h1>', false)
            ->assertSee('<link rel="canonical" href="'.e($url).'">', false)
            ->assertSee('<meta name="description" content="Deskripsi kategori untuk pengujian.">', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(e($url), false);

        $cat->update(['is_active' => false]);
        $this->get('/')->assertOk()->assertDontSee('kategori='.$cat->slug.'"', false);
        $this->get('/layanan')->assertOk()->assertDontSee('kategori='.$cat->slug.'"', false);
        $this->get('/harga')->assertOk()->assertDontSee('>'.e($cat->name).'<', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee(e($url), false);
        // Filter kategori nonaktif diabaikan: halaman layanan biasa.
        $this->get($url)->assertOk()->assertSee('<link rel="canonical" href="'.e(route('services.index')).'">', false);
    }

    public function test_beranda_menampilkan_story_video_promosi_dengan_beberapa_segmen(): void
    {
        $video = PromoVideo::create([
            'title' => 'Video Promosi Aktif',
            'description' => 'Proses cetak kami.',
            'link' => '/layanan/cetak-totebag',
            'poster' => 'storage/uploads/poster-promo.png',
            'is_active' => true,
            'sort' => 1,
        ]);
        $video->items()->createMany([
            [
                'caption' => 'Persiapan bahan',
                'poster' => 'storage/uploads/poster-promo.png',
                'video_desktop' => 'storage/promo-videos/promo-desktop.mp4',
                'video_mobile' => 'storage/promo-videos/promo-mobile.mp4',
                'sort' => 0,
            ],
            [
                'caption' => 'Proses cetak',
                'video_desktop' => 'storage/promo-videos/promo-kedua.mp4',
                'sort' => 1,
            ],
        ]);

        $off = PromoVideo::create([
            'title' => 'Video Promosi Nonaktif',
            'is_active' => false,
            'sort' => 2,
        ]);
        $off->items()->create([
            'video_desktop' => 'storage/promo-videos/promo-nonaktif.mp4',
            'sort' => 0,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('section--promo-video', false)
            ->assertSee('data-story-open', false)
            ->assertSee('data-story-index="0"', false)
            ->assertSee('data-video-preview', false)
            ->assertSee('promo-story', false)
            ->assertSee('data-story-video', false)
            ->assertSee('data-story-bars', false)
            ->assertSee('data-src-desktop="'.asset('storage/promo-videos/promo-desktop.mp4').'"', false)
            ->assertSee('data-src-mobile="'.asset('storage/promo-videos/promo-mobile.mp4').'"', false)
            ->assertSee('poster="'.asset('storage/uploads/poster-promo.png').'"', false)
            ->assertSee('href="'.url('/layanan/cetak-totebag').'"', false)
            ->assertSee('promo-video-caption is-link', false)
            ->assertSee('2 story', false)
            ->assertSee('Persiapan bahan', false)
            ->assertSee('Proses cetak', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('data-blur-img', false)
            ->assertSee('Video Promosi Aktif')
            ->assertDontSee('Video Promosi Nonaktif')
            ->assertDontSee('promo-nonaktif.mp4', false)
            ->assertDontSee('autoplay', false);
    }

    public function test_beranda_menampilkan_story_gambar_dan_menyembunyikan_story_nonaktif(): void
    {
        $video = PromoVideo::create([
            'title' => 'Story Gambar Aktif',
            'poster' => 'storage/uploads/poster-kartu.png',
            'is_active' => true,
            'sort' => 1,
        ]);
        $video->items()->createMany([
            [
                'caption' => 'Gambar promosi',
                'image' => 'storage/uploads/story-gambar.webp',
                'poster' => 'storage/uploads/story-gambar.webp',
                'sort' => 0,
            ],
            [
                'caption' => 'Story disembunyikan',
                'video_desktop' => 'storage/promo-videos/story-nonaktif.mp4',
                'is_active' => false,
                'sort' => 1,
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Story Gambar Aktif')
            ->assertSee('promo-video-card is-image', false)
            ->assertSee('data-story-image', false)
            ->assertSee('story-gambar.webp', false)
            ->assertSee('Gambar promosi', false)
            ->assertDontSee('Story disembunyikan')
            ->assertDontSee('story-nonaktif.mp4', false);
    }

    public function test_gambar_kategori_kustom_dipakai_di_beranda(): void
    {
        Category::firstOrFail()->update(['image' => 'storage/uploads/kategori-kustom.webp']);

        $this->get('/')
            ->assertOk()
            ->assertSee('kategori-kustom.webp', false);
    }

    public function test_layout_kategori_beranda_bisa_diganti_ke_kartu_sederhana(): void
    {
        $tenant = (array) setting('tenant', []);
        data_set($tenant, 'home.categoryLayout', 'simple');
        Setting::put('tenant', $tenant);

        $this->get('/')
            ->assertOk()
            ->assertSee('category-simple-grid', false)
            ->assertSee('category-simple-card', false);
    }

    public function test_layout_kategori_bulat_bisa_slider_atau_dua_baris(): void
    {
        $tenant = (array) setting('tenant', []);
        data_set($tenant, 'home.categoryLayout', 'round');
        data_set($tenant, 'home.categoryRoundMode', 'wrap');
        Setting::put('tenant', $tenant);

        $this->get('/')
            ->assertOk()
            ->assertSee('category-round is-wrap', false)
            ->assertSee('is-shape-round', false)
            ->assertSee('category-round-item', false)
            ->assertSee('category-round-media', false);

        $tenant = (array) setting('tenant', []);
        data_set($tenant, 'home.categoryRoundMode', 'slider');
        data_set($tenant, 'home.categoryShape', 'square');
        data_set($tenant, 'home.categoryBackground', 'transparent');
        Setting::put('tenant', $tenant);

        $this->get('/')
            ->assertOk()
            ->assertSee('category-round is-slider', false)
            ->assertSee('is-shape-square', false)
            ->assertSee('is-bg-transparent', false)
            ->assertSee('data-round-track', false)
            ->assertSee('data-round-next', false);
    }

    public function test_detail_layanan_dan_artikel(): void
    {
        $service = Service::firstOrFail();
        $this->get('/layanan/'.$service->slug)->assertOk()->assertSee($service->name);
        $article = Article::firstOrFail();
        $this->get('/blog/'.$article->slug)->assertOk()->assertSee($article->title);
        $this->get('/layanan/tidak-ada')->assertNotFound();
    }

    public function test_tombol_kartu_layanan_memakai_tautan_kustom(): void
    {
        $service = Service::firstOrFail();
        $service->forceFill(['link' => 'https://wa.me/6281234567890'])->save();

        $this->get('/layanan')
            ->assertOk()
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('Buka tautan pemesanan '.$service->name, false);

        $service->forceFill(['link' => '/layanan/cetak-totebag'])->save();
        $this->get('/layanan')
            ->assertOk()
            ->assertSee('href="'.url('/layanan/cetak-totebag').'"', false);
    }

    public function test_pencarian_layanan(): void
    {
        $this->get('/layanan?q=banner')->assertOk()->assertSee('Banner');
        $this->get('/layanan?q=zzzzzz')->assertOk()->assertSee('tidak ditemukan', false);
    }

    public function test_filter_kategori_menampilkan_jumlah_layanan(): void
    {
        $category = Category::has('services')->firstOrFail();
        $categoryCount = $category->services()->count();
        $total = Service::active()->count();

        $this->get('/layanan')
            ->assertOk()
            ->assertDontSee('search-bar-page', false)
            ->assertSee('Semua <span class="chip-count">'.$total.'</span>', false)
            ->assertSee(e($category->name).' <span class="chip-count">'.$categoryCount.'</span>', false);
    }

    public function test_sortir_layanan(): void
    {
        $ids = fn ($response) => collect($response->viewData('services'))->pluck('id')->all();

        $this->assertSame(
            Service::active()->orderBy('name')->pluck('id')->all(),
            $ids($this->get('/layanan?sort=nama-az')),
        );
        $this->assertSame(
            Service::active()->orderByDesc('name')->pluck('id')->all(),
            $ids($this->get('/layanan?sort=nama-za')),
        );
        $this->assertSame(
            Service::active()->orderBy('price_from')->orderBy('name')->pluck('id')->all(),
            $ids($this->get('/layanan?sort=harga-rendah')),
        );
        $this->assertSame(
            Service::active()->orderByDesc('price_from')->orderBy('name')->pluck('id')->all(),
            $ids($this->get('/layanan?sort=harga-tinggi')),
        );

        // Default "Paling populer": layanan dengan qty pesanan terbanyak tampil pertama.
        $popular = Service::active()->firstOrFail();
        $order = Order::create(['code' => 'SC-SORT-1', 'customer_name' => 'Uji', 'customer_phone' => '0812345678', 'total' => 0]);
        $order->items()->create([
            'service_id' => $popular->id,
            'name' => $popular->name,
            'qty' => 9999,
            'unit_price' => 0,
        ]);

        $response = $this->get('/layanan');
        $response->assertOk()->assertSee('Paling populer');
        $this->assertSame($popular->id, $ids($response)[0]);
    }

    public function test_formulir_kontak_menyimpan_pesan(): void
    {
        $this->post('/kontak', ['name' => 'Budi', 'message' => 'Halo'])->assertRedirect('/kontak');
        $this->assertDatabaseHas('contact_messages', ['name' => 'Budi']);
        $this->post('/kontak', ['name' => ''])->assertSessionHasErrors(['name', 'message']);
    }
}
