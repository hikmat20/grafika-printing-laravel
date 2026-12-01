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

        $this->get('/status-pesanan?kode='.$order->code)->assertOk()->assertSee($order->code)->assertSee('Siti');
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
