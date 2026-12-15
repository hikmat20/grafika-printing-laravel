<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Support\DevDummy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevDummyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function enable(string $driver): void
    {
        config([
            'services.dev_dummy.enabled' => true,
            'services.dev_dummy.payment_driver' => $driver === 'payment' ? 'dummy' : 'manual',
            'services.dev_dummy.courier_driver' => $driver === 'courier' ? 'dummy' : 'manual',
        ]);
    }

    private function order(): Order
    {
        return Order::create([
            'code' => Order::generateCode(),
            'customer_name' => 'Uji Dummy',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'payment_method' => 'transfer',
            'payment_status' => 'unpaid',
            'subtotal' => 2500,
            'total' => 2500,
            'price_confirmed_at' => now(),
            'delivery' => 'pickup',
        ]);
    }

    public function test_dummy_nonaktif_secara_bawaan(): void
    {
        $this->assertFalse(DevDummy::enabled());
        $this->assertFalse(DevDummy::payment());
        $this->assertFalse(DevDummy::courier());
    }

    public function test_dummy_ongkir_menghasilkan_tarif_simulasi(): void
    {
        $this->enable('courier');
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]); // 1 kg ditagih

        $this->getJson('/ongkir?region=bekasi')
            ->assertOk()
            ->assertJsonPath('quotes.0.id', 'dummy:reg')
            ->assertJsonPath('quotes.0.cost', 13000)
            ->assertJsonPath('quotes.1.id', 'dummy:instant')
            ->assertJsonPath('quotes.1.cost', 22000);
    }

    public function test_dummy_pembayaran_menandai_pesanan_lunas(): void
    {
        $this->enable('payment');
        $order = $this->order();

        $this->post(route('order.dummyPayment', $order), ['token' => $order->tracking_token])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertStringStartsWith('DUMMY-', (string) $order->payment_reference);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'title' => 'Pembayaran dummy diterima']);
    }

    public function test_dummy_pembayaran_tidak_tersedia_bila_nonaktif(): void
    {
        $order = $this->order();

        $this->post(route('order.dummyPayment', $order), ['token' => $order->tracking_token])->assertNotFound();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }
}
