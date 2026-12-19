<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Status pesanan berpindah otomatis mengikuti kejadian (bayar, proof, resi, bayar di toko). */
class OrderAutoStatusTest extends TestCase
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
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'payment_method' => 'transfer',
            'payment_status' => 'pending',
            'subtotal' => 2500,
            'shipping_cost' => 0,
            'total' => 2500,
            'price_confirmed_at' => now(),
            'delivery' => 'pickup',
        ], $over));
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_pembayaran_diverifikasi_mengubah_status_menjadi_dikerjakan(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.payment.update', $order), ['action' => 'verify'])
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'Sedang dikerjakan'));

        $order->refresh();
        $this->assertSame('diproses', $order->status);
        $log = $order->logs()->where('title', 'Status: Sedang dikerjakan')->firstOrFail();
        $this->assertSame('system', $log->actor);
    }

    public function test_tunggu_persetujuan_proof_sebelum_dikerjakan(): void
    {
        $order = $this->order(['proof_status' => 'pending']);

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.payment.update', $order), ['action' => 'verify']);
        $this->assertSame('diterima', $order->refresh()->status);

        // Pelanggan menyetujui proof: pesanan lunas langsung dikerjakan.
        $this->post(route('order.proof.respond', $order), ['token' => $order->tracking_token, 'action' => 'approve'])
            ->assertRedirect();
        $this->assertSame('diproses', $order->refresh()->status);
    }

    public function test_proof_disetujui_belum_lunas_tetap_diterima(): void
    {
        $order = $this->order(['proof_status' => 'pending', 'payment_status' => 'unpaid']);

        $this->post(route('order.proof.respond', $order), ['token' => $order->tracking_token, 'action' => 'approve']);

        $this->assertSame('diterima', $order->refresh()->status);
    }

    public function test_bayar_di_toko_dikerjakan_setelah_harga_dikonfirmasi_lalu_selesai_saat_lunas(): void
    {
        $order = $this->order(['payment_method' => 'cash', 'payment_status' => 'unpaid', 'price_confirmed_at' => null]);
        $this->actingAs($this->admin());

        $this->post(route('admin.orders.priceConfirm', $order));
        $this->assertSame('diproses', $order->refresh()->status);

        // Tombol "Tandai siap diambil".
        $this->get(route('admin.orders.show', $order))->assertSee('Tandai siap diambil');
        $this->patch(route('admin.orders.update', $order), ['status' => 'siap']);
        $this->assertSame('siap', $order->refresh()->status);

        // Dibayar tunai saat diambil → selesai.
        $this->patch(route('admin.orders.payment.update', $order), ['action' => 'verify']);
        $order->refresh();
        $this->assertSame('selesai', $order->status);
        $this->assertNotNull($order->completed_at);
    }

    public function test_resi_diisi_mengubah_status_menjadi_siap_dikirim(): void
    {
        $order = $this->order(['delivery' => 'ship', 'status' => 'diproses', 'payment_status' => 'paid']);
        $this->actingAs($this->admin());

        $this->get(route('admin.orders.show', $order))->assertDontSee('Tandai siap diambil');

        $this->patch(route('admin.orders.update', $order), ['status' => 'diproses', 'resi' => 'JNE-123'])
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'otomatis'));

        $order->refresh();
        $this->assertSame('siap', $order->status);
        $this->assertStringContainsString('JNE-123', $order->logs()->where('title', 'Status: Siap diambil / dikirim')->value('note'));
    }

    public function test_resi_tidak_menimpa_status_yang_dipilih_admin(): void
    {
        $order = $this->order(['delivery' => 'ship', 'status' => 'diproses', 'payment_status' => 'paid']);

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.update', $order), ['status' => 'selesai', 'resi' => 'JNE-456']);

        $this->assertSame('selesai', $order->refresh()->status);
    }

    public function test_status_selesai_dan_dibatalkan_terkunci(): void
    {
        $this->actingAs($this->admin());

        $done = $this->order(['status' => 'selesai', 'payment_status' => 'paid', 'completed_at' => now()]);
        $this->get(route('admin.orders.show', $done))->assertOk()
            ->assertSee('Status final: Selesai')
            ->assertDontSee('Simpan perubahan');
        $this->patch(route('admin.orders.update', $done), ['status' => 'diproses'])->assertSessionHasErrors('status');
        $this->assertSame('selesai', $done->refresh()->status);

        $cancelled = $this->order(['status' => 'dibatalkan', 'cancelled_at' => now()]);
        $this->get(route('admin.orders.show', $cancelled))->assertOk()->assertSee('Status final: Dibatalkan');
        $this->patch(route('admin.orders.update', $cancelled), ['status' => 'diterima'])->assertSessionHasErrors('status');
        $this->assertSame('dibatalkan', $cancelled->refresh()->status);
    }

    public function test_pesanan_batal_tidak_berubah_otomatis(): void
    {
        $order = $this->order(['status' => 'dibatalkan', 'cancelled_at' => now()]);

        $this->assertFalse($order->advanceStatus());
        $this->assertSame('dibatalkan', $order->refresh()->status);
    }
}
