<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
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

    public function test_beranda_menampilkan_video_promosi_aktif_dengan_poster(): void
    {
        PromoVideo::create([
            'title' => 'Video Promosi Aktif',
            'description' => 'Proses cetak kami.',
            'link' => '/layanan/cetak-totebag',
            'poster' => 'storage/uploads/poster-promo.png',
            'video_desktop' => 'storage/promo-videos/promo-desktop.mp4',
            'video_mobile' => 'storage/promo-videos/promo-mobile.mp4',
            'is_active' => true,
            'sort' => 1,
        ]);
        PromoVideo::create([
            'title' => 'Video Promosi Nonaktif',
            'video_desktop' => 'storage/promo-videos/promo-nonaktif.mp4',
            'is_active' => false,
            'sort' => 2,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('section--promo-video', false)
            ->assertSee('data-video-open', false)
            ->assertSee('data-video-preview', false)
            ->assertSee('promo-video-modal', false)
            ->assertSee('data-video-player', false)
            ->assertSee('data-src-desktop="'.asset('storage/promo-videos/promo-desktop.mp4').'"', false)
            ->assertSee('data-src-mobile="'.asset('storage/promo-videos/promo-mobile.mp4').'"', false)
            ->assertSee('data-poster="'.asset('storage/uploads/poster-promo.png').'"', false)
            ->assertSee('href="'.url('/layanan/cetak-totebag').'"', false)
            ->assertSee('promo-video-caption is-link', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('data-blur-img', false)
            ->assertSee('controls', false)
            ->assertSee('Video Promosi Aktif')
            ->assertDontSee('Video Promosi Nonaktif')
            ->assertDontSee('promo-nonaktif.mp4', false)
            ->assertDontSee('autoplay', false);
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

    public function test_pencarian_layanan(): void
    {
        $this->get('/layanan?q=banner')->assertOk()->assertSee('Banner');
        $this->get('/layanan?q=zzzzzz')->assertOk()->assertSee('tidak ditemukan', false);
    }

    public function test_formulir_kontak_menyimpan_pesan(): void
    {
        $this->post('/kontak', ['name' => 'Budi', 'message' => 'Halo'])->assertRedirect('/kontak');
        $this->assertDatabaseHas('contact_messages', ['name' => 'Budi']);
        $this->post('/kontak', ['name' => ''])->assertSessionHasErrors(['name', 'message']);
    }
}
