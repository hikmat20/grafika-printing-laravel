<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function service(array $overrides = []): Service
    {
        return Service::create(array_merge([
            'name' => 'Cetak Stiker Uji',
            'slug' => 'cetak-stiker-uji',
            'category_id' => Category::first()->id,
            'short' => 'Stiker vinyl tahan air dengan potong sesuai bentuk dan warna tajam untuk kemasan produk.',
            'description' => 'Cetak stiker vinyl custom ukuran bebas.',
            'price_from' => 5000,
            'unit' => 'pcs',
            'is_active' => true,
            'faqs' => [['q' => 'Bisa potong sesuai bentuk?', 'a' => 'Bisa, kirim file bentuknya.']],
        ], $overrides));
    }

    public function test_detail_layanan_mempunyai_meta_produk_dan_structured_data(): void
    {
        $this->service();

        $this->get('/layanan/cetak-stiker-uji')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta property="product:price:currency" content="IDR">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Service"', false)
            ->assertSee('"priceCurrency":"IDR"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_judul_dan_deskripsi_seo_kustom_dipakai_di_halaman_publik(): void
    {
        $this->service([
            'seo_title' => 'Cetak Stiker Custom Murah & Cepat',
            'seo_description' => 'Deskripsi SEO khusus yang ditulis admin untuk halaman ini di hasil pencarian.',
        ]);

        $this->get('/layanan/cetak-stiker-uji')
            ->assertOk()
            ->assertSee('<title>Cetak Stiker Custom Murah &amp; Cepat</title>', false)
            ->assertSee('Deskripsi SEO khusus yang ditulis admin', false)
            ->assertDontSee('Mulai Rp 5.000/pcs |', false);
    }

    public function test_sitemap_mencantumkan_lastmod_layanan_aktif(): void
    {
        $service = $this->service();
        $this->service(['slug' => 'nonaktif-uji', 'name' => 'Nonaktif Uji', 'is_active' => false]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString(route('services.show', $service), $xml);
        $this->assertStringContainsString('<lastmod>'.$service->fresh()->updated_at->toDateString().'</lastmod>', $xml);
        $this->assertStringNotContainsString('nonaktif-uji', $xml);
    }

    public function test_deskripsi_layanan_dirender_per_paragraf_dengan_aman(): void
    {
        $this->service([
            'description' => "Paragraf pertama baris satu.\nBaris kedua paragraf pertama.\n\nParagraf kedua setelah baris kosong.\n\n<script>alert(1)</script>",
        ]);

        $response = $this->get('/layanan/cetak-stiker-uji')->assertOk();
        $html = $response->getContent();

        $this->assertSame(3, substr_count($html, '<p class="text-muted-x">'));
        $response->assertSee('Paragraf pertama baris satu.<br />', false);
        $response->assertSee('Paragraf kedua setelah baris kosong.', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_form_layanan_mempunyai_field_seo_dan_card_indikator(): void
    {
        $this->actingAs(User::where('is_admin', true)->firstOrFail());
        $service = Service::firstOrFail();

        $this->get('/admin/services/'.$service->id.'/edit')
            ->assertOk()
            ->assertSee('name="seo_title"', false)
            ->assertSee('name="seo_description"', false)
            ->assertSee('data-seo-card', false)
            ->assertSee('Indikator SEO')
            ->assertSee('data-seo-snippet-title', false)
            ->assertDontSee('crud-side-preview', false)
            ->assertDontSee('Lihat hasil sebelum simpan')
            ->assertSee('data-price-alert', false);
    }
}
