<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function order(array $over = []): Order
    {
        return Order::create(array_merge([
            'code' => Order::generateCode(),
            'customer_name' => 'ZZ Pelanggan Rahasia',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'payment_method' => 'transfer',
            'payment_status' => 'unpaid',
            'subtotal' => 2500,
            'shipping_cost' => 0,
            'total' => 2500,
            'delivery' => 'pickup',
        ], $over));
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_checkout_menyimpan_metode_pembayaran_dan_token_lacak(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);

        $this->post('/checkout', [
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
            'payment_method' => 'qris',
        ])->assertRedirectContains('https://wa.me/');

        $order = Order::firstOrFail();
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNotNull($order->tracking_token);
    }

    public function test_bayar_di_toko_ditolak_untuk_pengiriman(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);

        $this->post('/checkout', [
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
            'delivery' => 'ship',
            'region' => 'bekasi',
            'address' => 'Jl. Mawar No. 5 RT 01/02, Kranji',
            'postal' => '17135',
            'courier' => 'jnt:ez',
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_halaman_lacak_memerlukan_kode_dan_verifikasi(): void
    {
        $order = $this->order();

        $this->get('/status-pesanan?kode='.$order->code)
            ->assertOk()
            ->assertDontSee($order->customer_name)
            ->assertSee('tidak cocok', false);

        $this->get('/status-pesanan?kode='.$order->code.'&hp=9999')
            ->assertOk()
            ->assertDontSee($order->customer_name);

        $this->get('/status-pesanan?kode='.$order->code.'&hp=7890')
            ->assertOk()
            ->assertSee($order->customer_name);

        $this->get('/status-pesanan?kode='.$order->code.'&token='.$order->tracking_token)
            ->assertOk()
            ->assertSee($order->customer_name);
    }

    public function test_unggah_bukti_pembayaran_lalu_diverifikasi_admin(): void
    {
        Storage::fake('public');
        $order = $this->order();

        $this->post(route('order.paymentProof', $order), [
            'token' => $order->tracking_token,
            'payment_reference' => 'TRX-123',
            'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('TRX-123', $order->payment_reference);
        $this->assertNotNull($order->payment_proof);
        Storage::disk('public')->assertExists(Str::after($order->payment_proof, 'storage/'));

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.payment.update', $order), ['action' => 'verify'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_bukti_pembayaran_tanpa_akses_ditolak(): void
    {
        $order = $this->order();

        $this->post(route('order.paymentProof', $order), [
            'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertForbidden();

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_admin_membatalkan_pesanan(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.cancel', $order), ['cancel_reason' => 'Stok kertas habis'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('dibatalkan', $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame('Stok kertas habis', $order->cancel_reason);

        $this->get('/status-pesanan?kode='.$order->code.'&hp=7890')
            ->assertOk()
            ->assertSee('dibatalkan', false)
            ->assertSee('Stok kertas habis');
    }
}
