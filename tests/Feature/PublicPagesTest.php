<?php

namespace Tests\Feature;

use App\Models\Article;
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
