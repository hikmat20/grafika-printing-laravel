<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\Courier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            'price_confirmed_at' => now(),
            'delivery' => 'pickup',
        ], $over));
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_checkout_mengunggah_file_desain(): void
    {
        Storage::fake('local');

        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 1]);
        $key = array_key_first(session('cart'));
        $this->post('/checkout', [
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
            'artwork_note' => [$key => 'Warna biru Pantone 286'],
            'artwork' => [$key => [
                UploadedFile::fake()->create('desain.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->image('logo.png'),
            ]],
        ])->assertRedirectContains('https://wa.me/');

        $order = Order::with('files', 'items')->firstOrFail();
        $this->assertCount(2, $order->files);
        $this->assertSame($order->items->first()->id, $order->files->first()->order_item_id);
        $this->assertSame('artwork', $order->files->first()->type);
        $this->assertSame('Warna biru Pantone 286', $order->files->first()->note);
        Storage::disk('local')->assertExists($order->files->first()->path);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'title' => 'File desain diunggah']);
    }

    public function test_checkout_hanya_barang_terpilih_dan_file_desain_wajib_per_layanan(): void
    {
        Storage::fake('local');
        $wajib = \App\Models\Service::where('slug', 'fotocopy')->firstOrFail();
        $wajib->update(['artwork_mode' => 'required']);
        $tanpa = \App\Models\Service::active()->where('id', '!=', $wajib->id)->firstOrFail();
        $tanpa->update(['artwork_mode' => 'none']);

        $this->post('/keranjang', ['slug' => $wajib->slug, 'qty' => 2]);
        $this->post('/keranjang', ['slug' => $tanpa->slug, 'qty' => 1]);
        [$keyWajib, $keyTanpa] = array_keys(session('cart'));
        $isian = ['customer_name' => 'Siti', 'customer_phone' => '081234567890', 'delivery' => 'pickup'];

        // Halaman keranjang: dua langkah, centang per barang, input group jumlah, file desain hanya untuk layanan yang memerlukan.
        $this->get('/keranjang')->assertOk()
            ->assertSee('data-step-indicator="2"', false)
            ->assertSee('data-step-indicator="3"', false)
            ->assertSee('data-step="3"', false)
            ->assertSee('name="items[]" value="'.$keyWajib.'"', false)
            ->assertSee('class="qty-group"', false)
            ->assertSee('name="artwork['.$keyWajib.'][]"', false)
            ->assertDontSee('name="artwork['.$keyTanpa.'][]"', false);

        // File wajib belum diunggah: ditolak.
        $this->post('/checkout', $isian + ['items' => [$keyWajib]])->assertSessionHasErrors('artwork.'.$keyWajib);
        // Tanpa barang terpilih: ditolak.
        $this->post('/checkout', $isian + ['items' => ['tidak-ada']])->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());

        // Hanya barang kedua yang di-checkout; file untuk layanan tanpa file desain diabaikan.
        $this->post('/checkout', $isian + ['items' => [$keyTanpa], 'artwork' => [$keyTanpa => [UploadedFile::fake()->image('x.png')]]])
            ->assertRedirectContains('https://wa.me/');
        $order = Order::with('items', 'files')->firstOrFail();
        $this->assertSame([$tanpa->name], $order->items->pluck('name')->all());
        $this->assertCount(0, $order->files);
        $this->assertSame([$keyWajib], array_keys(session('cart'))); // barang lain tetap di keranjang
    }

    public function test_jumlah_keranjang_diubah_tanpa_muat_ulang(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 1]);
        $key = array_key_first(session('cart'));

        $this->patchJson('/keranjang/'.$key, ['qty' => 4])->assertOk()
            ->assertJson(['removed' => false, 'qty' => 4, 'count' => 4]);
        $this->patchJson('/keranjang/'.$key, ['qty' => 0])->assertOk()->assertJson(['removed' => true]);
    }

    public function test_admin_mengirim_proof_lalu_pelanggan_menyetujui(): void
    {
        Storage::fake('local');
        $order = $this->order();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.orders.proof.store', $order), [
            'proof_file' => UploadedFile::fake()->image('proof.png'),
            'proof_note' => 'Mohon cek warna',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('pending', $order->proof_status);
        $proof = $order->files()->where('type', 'proof')->firstOrFail();
        Storage::disk('local')->assertExists($proof->path);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Persetujuan desain')
            ->assertSee('Kirim proof baru');

        $this->get('/status-pesanan?kode='.$order->code.'&token='.$order->tracking_token)
            ->assertOk()
            ->assertSee('Persetujuan desain')
            ->assertSee('Setujui proof');

        $this->get(route('order.files.show', ['order' => $order, 'file' => $proof, 'token' => $order->tracking_token]))->assertOk();

        $this->post(route('order.proof.respond', $order), [
            'token' => $order->tracking_token,
            'action' => 'approve',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('approved', $order->proof_status);
        $this->assertNotNull($order->proof_approved_at);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'title' => 'Proof disetujui pelanggan']);
    }

    public function test_pelanggan_meminta_revisi_proof(): void
    {
        Storage::fake('local');
        $order = $this->order(['proof_status' => 'pending']);
        $order->files()->create([
            'uploaded_by' => 'admin', 'type' => 'proof', 'path' => 'order-files/proof.pdf',
            'original_name' => 'proof.pdf', 'mime' => 'application/pdf', 'size' => 10,
        ]);
        Storage::disk('local')->put('order-files/proof.pdf', 'x');

        $this->post(route('order.proof.respond', $order), [
            'token' => $order->tracking_token,
            'action' => 'revision',
            'note' => 'Warna terlalu gelap',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('revision', $order->proof_status);
        $this->assertSame('Warna terlalu gelap', $order->proof_note);
    }

    public function test_berkas_pesanan_tidak_bisa_diakses_tanpa_verifikasi(): void
    {
        Storage::fake('local');
        $order = $this->order();
        $file = $order->files()->create([
            'uploaded_by' => 'customer', 'type' => 'artwork', 'path' => 'order-files/a.pdf',
            'original_name' => 'a.pdf', 'mime' => 'application/pdf', 'size' => 10,
        ]);
        Storage::disk('local')->put('order-files/a.pdf', 'x');

        $this->get(route('order.files.show', ['order' => $order, 'file' => $file]))->assertForbidden();
        $this->get(route('order.files.show', ['order' => $order, 'file' => $file, 'hp' => '7890']))->assertOk();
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

    public function test_checkout_menghitung_pajak_bila_diaktifkan(): void
    {
        $tenant = setting('tenant');
        $tenant['payment'] = array_merge((array) ($tenant['payment'] ?? []), [
            'taxEnabled' => '1', 'taxRate' => '11', 'taxLabel' => 'PPN',
        ]);
        Setting::put('tenant', $tenant);

        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);
        $this->post('/checkout', [
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
        ])->assertRedirectContains('https://wa.me/');

        $order = Order::firstOrFail();
        $this->assertSame(2500, (int) $order->subtotal);
        $this->assertSame(11.0, (float) $order->tax_rate);
        $this->assertSame(275, (int) $order->tax_amount);
        $this->assertSame('PPN', $order->tax_label);
        $this->assertSame(2775, (int) $order->total);

        $this->get('/status-pesanan?kode='.$order->code.'&hp=7890')
            ->assertOk()
            ->assertSee('PPN')
            ->assertSee('Rp 275', false);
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
        $other = $this->order();

        $this->get('/status-pesanan?kode='.$order->code)
            ->assertOk()
            ->assertDontSee($order->customer_name)
            ->assertSee('tidak cocok', false);

        $this->get('/status-pesanan?kode='.$order->code.'&hp=9999')
            ->assertOk()
            ->assertDontSee($order->customer_name);

        $this->get('/status-pesanan?kode='.$order->code.'&hp=7890')
            ->assertOk()
            ->assertSee($order->customer_name)
            ->assertSee($other->code);

        $this->get('/status-pesanan?kode='.$order->code.'&token='.$order->tracking_token)
            ->assertOk()
            ->assertSee($order->customer_name);
    }

    public function test_unggah_bukti_pembayaran_lalu_diverifikasi_admin(): void
    {
        Storage::fake('local');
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
        Storage::disk('local')->assertExists($order->payment_proof);

        $this->get(route('order.paymentProofFile', ['order' => $order, 'token' => $order->tracking_token]))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.orders.paymentProof', $order))->assertOk();

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.payment.update', $order), ['action' => 'verify'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_pembayaran_terkunci_sampai_admin_mengonfirmasi_harga_final(): void
    {
        Storage::fake('local');
        $order = $this->order(['price_confirmed_at' => null]);

        // Halaman lacak belum menampilkan instruksi bayar sebelum harga dikonfirmasi.
        $this->get('/status-pesanan?kode='.$order->code.'&token='.$order->tracking_token)
            ->assertOk()
            ->assertSee('Harga masih estimasi')
            ->assertSee('Estimasi total')
            ->assertDontSee('Unggah bukti pembayaran');

        // Upload bukti ditolak server.
        $this->post(route('order.paymentProof', $order), [
            'token' => $order->tracking_token,
            'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertSessionHasErrors('proof');
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // Admin mengonfirmasi harga final apa adanya.
        $this->actingAs($this->admin())
            ->post(route('admin.orders.priceConfirm', $order))
            ->assertRedirect();
        $order->refresh();
        $this->assertNotNull($order->price_confirmed_at);

        // Setelah itu bukti pembayaran diterima.
        $this->post(route('order.paymentProof', $order), [
            'token' => $order->tracking_token,
            'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_menyesuaikan_harga_sekaligus_mengonfirmasi_harga_final(): void
    {
        $order = $this->order(['price_confirmed_at' => null]);

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.adjustment', $order), [
                'price_adjustment' => 5000,
                'price_adjustment_reason' => 'Tambahan laminasi',
            ])->assertRedirect();

        $order->refresh();
        $this->assertNotNull($order->price_confirmed_at);
        $this->assertSame(7500, $order->total);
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

    public function test_checkout_mencatat_riwayat_dan_invoice_butuh_akses(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 10]);
        $this->post('/checkout', [
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
        ])->assertRedirectContains('https://wa.me/');

        $order = Order::with('logs')->firstOrFail();
        $this->assertTrue($order->logs->contains('title', 'Pesanan dibuat'));

        $this->get(route('order.invoice', $order))->assertForbidden();
        $this->get(route('order.invoice', ['order' => $order, 'token' => $order->tracking_token]))
            ->assertOk()
            ->assertSee('Invoice', false)
            ->assertSee($order->code)
            ->assertSee(rupiah($order->total));
    }

    public function test_admin_menyesuaikan_total_dan_riwayatnya_tercatat(): void
    {
        $order = $this->order();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.orders.adjustment', $order), [
                'price_adjustment' => 5000,
                'price_adjustment_reason' => 'Tambahan tinta warna',
            ])->assertRedirect();

        $order->refresh();
        $this->assertSame(5000, $order->price_adjustment);
        $this->assertSame(7500, (int) $order->total);
        $this->assertSame('Tambahan tinta warna', $order->price_adjustment_reason);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'title' => 'Harga final disesuaikan',
        ]);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Jejak pesanan')
            ->assertSee('Log pengiriman');

        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($admin)
            ->patch(route('admin.orders.adjustment', $order), [
                'price_adjustment' => -1000,
                'price_adjustment_reason' => 'Diskon',
            ])->assertSessionHasErrors('price_adjustment');
        $this->assertSame(7500, (int) $order->fresh()->total);
    }

    public function test_admin_mencatat_catatan_saat_mengubah_status(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.update', $order), [
                'status' => 'diproses',
                'admin_note' => 'Menunggu bahan dari supplier',
            ])->assertRedirect();

        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'title' => 'Status: Sedang dikerjakan',
            'note' => 'Menunggu bahan dari supplier',
            'actor' => 'admin',
        ]);
    }

    public function test_pelanggan_mengonfirmasi_pesanan_diterima(): void
    {
        $order = $this->order(['status' => 'siap']);

        $this->post(route('order.confirmReceived', $order), ['token' => $order->tracking_token])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('selesai', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertNotNull($order->customer_confirmed_at);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'title' => 'Pesanan diterima pelanggan',
            'actor' => 'customer',
        ]);
    }

    public function test_perintah_auto_complete_menyelesaikan_pesanan_lama(): void
    {
        $order = $this->order(['status' => 'siap', 'payment_status' => 'paid', 'paid_at' => now()]);
        Order::whereKey($order->id)->update(['updated_at' => now()->subDays(10)]);

        $this->artisan('orders:auto-complete')->assertExitCode(0);

        $order->refresh();
        $this->assertSame('selesai', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'title' => 'Pesanan selesai otomatis',
        ]);
    }

    public function test_perintah_membatalkan_pesanan_belum_dibayar(): void
    {
        $unpaid = $this->order(['payment_method' => 'transfer']);
        $cash = $this->order(['payment_method' => 'cash']);
        Order::whereKey($unpaid->id)->update(['created_at' => now()->subHours(30)]);
        Order::whereKey($cash->id)->update(['created_at' => now()->subHours(30)]);

        $this->artisan('orders:cancel-unpaid')->assertExitCode(0);

        $this->assertSame('dibatalkan', $unpaid->fresh()->status);
        $this->assertSame('diterima', $cash->fresh()->status);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $unpaid->id,
            'title' => 'Pesanan dibatalkan otomatis',
        ]);
    }

    public function test_keranjang_menyediakan_fallback_kurir_tanpa_javascript(): void
    {
        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 1]);

        $this->get('/keranjang')
            ->assertOk()
            ->assertSee('courier-fallback', false)
            ->assertSee('name="courier"', false);
    }

    public function test_tautan_pelacakan_kurir(): void
    {
        $this->assertSame('https://www.jet.co.id/track', Courier::trackingUrl('jnt:ez', 'JP123'));
        $this->assertNull(Courier::trackingUrl('jnt:ez', null));
        $this->assertNull(Courier::trackingUrl('kurir-tidak-dikenal', 'JP123'));
    }
}
