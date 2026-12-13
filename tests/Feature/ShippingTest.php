<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function ship(array $over = []): array
    {
        return array_merge([
            'customer_name' => 'Siti', 'customer_phone' => '081234567890', 'delivery' => 'ship',
            'region' => 'bekasi', 'address' => 'Jl. Mawar No. 5 RT 01/02, Kranji', 'postal' => '17135', 'courier' => 'jnt:ez',
        ], $over);
    }

    public function test_wilayah_dan_tarif_terisi(): void
    {
        $this->assertSame(30, Region::count());
        $this->assertEquals(1, setting('shipping.groups.jabodetabek.factor'));
    }

    public function test_kuotasi_ongkir_jabodetabek_termurah_dulu(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]); // 50 g -> ditagih 1 kg
        $res = $this->getJson('/ongkir?region=bekasi')->assertOk();
        $res->assertJsonPath('bill_kg', 1)->assertJsonPath('quotes.0.id', 'jnt:ez')->assertJsonPath('quotes.0.cost', 11000);
        $ids = collect($res->json('quotes'))->pluck('id');
        $this->assertTrue($ids->contains('gosend:instant'));
        $this->assertTrue($ids->contains('jne:yes'));
    }

    public function test_zona_luar_jawa_tanpa_layanan_terbatas(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);
        $res = $this->getJson('/ongkir?region=medan')->assertOk();
        $ids = collect($res->json('quotes'))->pluck('id');
        $this->assertFalse($ids->contains('gosend:instant'));
        $this->assertFalse($ids->contains('jne:yes'));
        $res->assertJsonPath('quotes.0.cost', 24000); // 10800 x 2,2 dibulatkan 500
    }

    public function test_berat_dibulatkan_per_kg(): void
    {
        $this->post('/keranjang', ['slug' => 'cetak-banner', 'qty' => 5]); // 5 x 450 g = 2,25 kg -> 3 kg
        $this->getJson('/ongkir?region=bekasi')->assertJsonPath('bill_kg', 3);
    }

    public function test_keranjang_kosong_atau_wilayah_salah_tanpa_kuotasi(): void
    {
        $this->getJson('/ongkir?region=bekasi')->assertOk()->assertJsonPath('quotes', []);
        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->getJson('/ongkir?region=ngawur')->assertOk()->assertJsonPath('quotes', []);
    }

    public function test_checkout_kirim_menyimpan_ongkir_dari_server(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]); // subtotal 2500
        $res = $this->post('/checkout', $this->ship());
        $res->assertRedirectContains('https://wa.me/');
        $this->assertStringContainsString(rawurlencode('Jl. Mawar'), $res->headers->get('Location'));

        $o = Order::firstOrFail();
        $this->assertSame('ship', $o->delivery);
        $this->assertSame(2500, (int) $o->subtotal);
        $this->assertSame(11000, (int) $o->shipping_cost);
        $this->assertSame(13500, (int) $o->total);
        $this->assertSame('J&T EZ', $o->courier);
        $this->assertSame(50, (int) $o->weight_gram);
        $this->assertSame('bekasi', $o->region->slug);

        $this->get('/status-pesanan?kode='.$o->code.'&hp=7890')->assertOk()->assertSee('J&amp;T EZ', false)->assertSee('Jl. Mawar', false);
    }

    public function test_ongkir_dari_klien_diabaikan_dan_kurir_tidak_valid_ditolak(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy']);
        // YES hanya untuk Jabodetabek/Jawa -> tidak tersedia ke Medan
        $this->post('/checkout', $this->ship(['region' => 'medan', 'courier' => 'jne:yes', 'shipping_cost' => 1]))
            ->assertSessionHasErrors('courier');
        $this->post('/checkout', $this->ship(['courier' => 'abc:xyz']))->assertSessionHasErrors('courier');
        $this->assertSame(0, Order::count());
    }

    public function test_alamat_wajib_untuk_pengiriman(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->post('/checkout', $this->ship(['address' => '', 'region' => '', 'courier' => '']))
            ->assertSessionHasErrors(['address', 'region', 'courier']);
        $this->post('/checkout', $this->ship(['postal' => '12']))->assertSessionHasErrors('postal');
    }

    public function test_ambil_di_toko_gratis(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);
        $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890', 'delivery' => 'pickup',
            'courier' => 'jnt:ez', 'region' => 'bekasi'])->assertRedirectContains('wa.me');
        $o = Order::firstOrFail();
        $this->assertSame(0, (int) $o->shipping_cost);
        $this->assertSame(2500, (int) $o->total);
        $this->assertNull($o->courier);
    }

    public function test_pickup_dimatikan_admin(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $s = (array) setting('shipping');
        $this->actingAs($admin)->put('/admin/shipping', [
            'defaultWeightGram' => 100, 'pickup_enabled' => '0', 'pickup_label' => 'Ambil',
            'groups' => json_encode($s['groups']), 'couriers' => json_encode($s['couriers']),
        ])->assertRedirect();
        $this->assertFalse((bool) setting('shipping.pickup.enabled'));

        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890', 'delivery' => 'pickup'])
            ->assertSessionHasErrors('delivery');
    }

    public function test_admin_ongkir_validasi_json(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $base = ['defaultWeightGram' => 100, 'groups' => '{"x":{"label":"X"}}', 'couriers' => '[]'];
        $this->actingAs($admin)->put('/admin/shipping', $base)->assertSessionHasErrors('groups');
        $this->put('/admin/shipping', ['groups' => '{rusak', 'couriers' => '[]', 'defaultWeightGram' => 100])->assertSessionHasErrors('groups');
        $this->get('/admin/shipping')->assertOk();
        $this->get('/admin/regions')->assertOk();
    }

    public function test_resi_dikabarkan_ke_pelanggan(): void
    {
        config(['services.fonnte.token' => 'T']);
        Http::fake();
        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->post('/checkout', $this->ship());
        $o = Order::firstOrFail();
        Http::fake();

        $this->actingAs(User::where('is_admin', true)->firstOrFail())
            ->patch('/admin/orders/'.$o->code, ['status' => 'siap', 'resi' => 'JP1234567890'])->assertRedirect();
        $this->assertSame('JP1234567890', $o->fresh()->resi);
        Http::assertSent(fn ($r) => str_contains($r['message'], 'JP1234567890'));
        $this->get('/admin/orders/'.$o->code)->assertOk()->assertSee('JP1234567890', false);
    }

    public function test_halaman_keranjang_menampilkan_form_alamat(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->get('/keranjang')->assertOk()->assertSee('Kota tujuan')->assertSee('Jakarta Timur')->assertSee('id="checkout-form"', false);
    }
}
