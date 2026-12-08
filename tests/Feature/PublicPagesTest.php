<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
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
        $this->get('/')->assertSee('Sinar Copy', false)->assertSee('Fotocopy', false);
    }

    public function test_banner_mendukung_gambar_penuh_dan_gambar_khusus_mobile(): void
    {
        Banner::create([
            'title' => 'Promo Gambar Penuh',
            'layout' => 'image',
            'background_color' => '#123456',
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
            ->assertSee('promo-mobile.png', false)
            ->assertSee('/layanan', false);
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
