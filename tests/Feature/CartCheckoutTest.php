<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_harga_dihitung_dari_opsi(): void
    {
        $s = Service::where('slug', 'fotocopy')->firstOrFail();
        $this->assertSame(250, $s->unitPrice($s->normalizeSelection([])));
        $this->assertSame(1000, $s->unitPrice($s->normalizeSelection(['Ukuran' => 'A3'])));
        // pilihan tidak valid jatuh ke pilihan pertama
        $this->assertSame(250, $s->unitPrice($s->normalizeSelection(['Ukuran' => 'Z9'])));
    }

    public function test_tambah_ubah_hapus_keranjang(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 2, 'options' => ['Ukuran' => 'F4']])->assertRedirect();
        $this->get('/keranjang')->assertOk()->assertSee('Rp 600', false); // 2 x 300

        $key = array_key_first(session('cart'));
        $this->patch('/keranjang/'.$key, ['qty' => 3])->assertRedirect('/keranjang');
        $this->get('/keranjang')->assertSee('Rp 900', false);

        $this->delete('/keranjang/'.$key)->assertRedirect('/keranjang');
        $this->get('/keranjang')->assertSee('Keranjang masih kosong', false);
    }

    public function test_tambah_keranjang_mendukung_respons_ajax_dan_beli_sekarang(): void
    {
        $this->postJson('/keranjang', ['slug' => 'fotocopy', 'qty' => 2, 'options' => ['Ukuran' => 'F4']])
            ->assertOk()
            ->assertJsonPath('message', 'Layanan berhasil ditambahkan ke keranjang.')
            ->assertJsonPath('count', 2)
            ->assertJsonPath('total', 600)
            ->assertJsonPath('redirect', null);

        $this->postJson('/keranjang', ['slug' => 'fotocopy', 'qty' => 1, 'go' => 1, 'options' => ['Ukuran' => 'A3']])
            ->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('total', 1600)
            ->assertJsonPath('redirect', route('cart.index'));
    }

    public function test_slug_tidak_valid_ditolak(): void
    {
        $this->post('/keranjang', ['slug' => 'tidak-ada'])->assertSessionHasErrors('slug');
    }

    public function test_checkout_membuat_pesanan_dan_membuka_whatsapp(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);

        $res = $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890', 'note' => 'Jilid spiral']);
        $res->assertRedirectContains('https://wa.me/');

        $order = Order::with('items')->firstOrFail();
        $this->assertSame(2500, (int) $order->total);
        $this->assertSame('diterima', $order->status);
        $this->assertCount(1, $order->items);
        $this->assertNull(session('cart'));

        $this->get('/status-pesanan?kode='.$order->code.'&hp=7890')->assertOk()->assertSee($order->code)->assertSee('Siti');
    }

    public function test_checkout_lewat_fetch_mengembalikan_kode_dan_tautan_whatsapp(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 2]);

        $res = $this->postJson('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890'])
            ->assertCreated()
            ->assertJsonStructure(['message', 'code', 'whatsapp_url', 'status_url']);

        $order = Order::firstOrFail();
        $this->assertSame($order->code, $res->json('code'));
        $this->assertStringStartsWith('https://wa.me/', $res->json('whatsapp_url'));
        $this->assertStringContainsString('token='.$order->tracking_token, $res->json('status_url'));
        $this->assertNull(session('cart'));

        // Tab checkout dimuat ulang: keranjang kosong (tanpa form) dan info pesanan tampil sekali.
        $this->get('/keranjang')->assertOk()
            ->assertSee('Pesanan '.$order->code.' berhasil dibuat')
            ->assertDontSee('id="checkout-form"', false);
        $this->get('/keranjang')->assertOk()->assertDontSee('berhasil dibuat');

        // Isian tidak valid: 422, tidak ada pesanan baru.
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 1]);
        $this->postJson('/checkout', ['customer_name' => ''])->assertStatus(422);
        $this->assertSame(1, Order::count());
    }

    public function test_keranjang_menampilkan_pilihan_metode_pembayaran(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 1]);

        $this->get('/keranjang')
            ->assertOk()
            ->assertSee('Metode pembayaran')
            ->assertSee('name="payment_method"', false)
            ->assertSee('value="transfer"', false)
            ->assertSee('value="qris"', false)
            ->assertSee('value="cash"', false);
    }

    public function test_checkout_keranjang_kosong_ditolak(): void
    {
        $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890'])
            ->assertRedirect('/keranjang')->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_kode_pesanan_tidak_ditemukan(): void
    {
        $this->get('/status-pesanan?kode=XX-000')->assertOk()->assertSee('tidak ditemukan', false);
    }
}
