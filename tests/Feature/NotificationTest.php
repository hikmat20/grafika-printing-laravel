<?php

namespace Tests\Feature;

use App\Mail\AdminAlertMail;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\User;
use App\Support\Notifier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function enableChannels(): void
    {
        config([
            'grafika.notify.email' => 'admin@toko.test',
            'grafika.notify.whatsapp' => '081200001111',
            'services.telegram.token' => 'TKN',
            'services.telegram.chat_id' => '-100123',
            'services.fonnte.token' => 'FTOKEN',
        ]);
    }

    public function test_normalisasi_nomor(): void
    {
        $this->assertSame('6281234567890', Notifier::normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', Notifier::normalizePhone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', Notifier::normalizePhone('81234567890'));
        $this->assertNull(Notifier::normalizePhone('123'));
        $this->assertNull(Notifier::normalizePhone(null));
    }

    public function test_checkout_mengirim_notifikasi_ke_semua_saluran(): void
    {
        Mail::fake();
        Http::fake();
        $this->enableChannels();

        $this->post('/keranjang', ['slug' => 'fotocopy', 'qty' => 2]);
        $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890'])->assertRedirectContains('wa.me');

        Mail::assertSent(AdminAlertMail::class, fn ($m) => $m->hasTo('admin@toko.test') && str_contains($m->body, 'Siti'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'api.telegram.org/botTKN/sendMessage') && str_contains($r['text'], 'Siti'));
        Http::assertSent(fn ($r) => $r->url() === 'https://api.fonnte.com/send' && $r['target'] === '6281200001111' && $r->hasHeader('Authorization', 'FTOKEN'));
    }

    public function test_notifikasi_tercatat_dan_gagal_bisa_dikirim_ulang(): void
    {
        Mail::fake();
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);
        $this->enableChannels();

        Notifier::newOrder(Order::create([
            'code' => 'SC-NOTIF-LOG',
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'total' => 10000,
        ]));

        $this->assertDatabaseHas('notification_logs', ['channel' => 'whatsapp', 'status' => 'sent']);
        $this->assertDatabaseHas('notification_logs', ['channel' => 'email', 'status' => 'sent']);

        $failed = NotificationLog::create([
            'channel' => 'whatsapp',
            'target' => '6281234567890',
            'body' => 'Pesan uji',
            'status' => 'failed',
            'error' => 'Gagal sementara',
        ]);

        $this->artisan('notifications:retry')->assertExitCode(0);

        $failed->refresh();
        $this->assertSame('sent', $failed->status);
        $this->assertSame(1, $failed->attempts);
        $this->assertNull($failed->error);
    }

    public function test_konfirmasi_pesanan_dikirim_ke_email_pelanggan(): void
    {
        Mail::fake();
        Http::fake();
        $this->enableChannels();

        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->post('/checkout', [
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
            'customer_email' => 'pembeli@example.test',
        ])->assertRedirectContains('wa.me');

        Mail::assertSent(AdminAlertMail::class, fn ($m) => $m->hasTo('pembeli@example.test'));
    }

    public function test_admin_bisa_mengirim_ulang_notifikasi_gagal(): void
    {
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);
        config(['services.fonnte.token' => 'FTOKEN']);

        $log = NotificationLog::create([
            'channel' => 'whatsapp', 'target' => '6281234567890', 'body' => 'Pesan uji',
            'status' => 'failed', 'error' => 'Gagal sementara',
        ]);

        $this->actingAs(User::where('is_admin', true)->firstOrFail())
            ->patch(route('admin.notifications.retry', $log))
            ->assertRedirect();

        $log->refresh();
        $this->assertSame('sent', $log->status);
        $this->assertSame(1, $log->attempts);
    }

    public function test_tanpa_konfigurasi_tidak_ada_permintaan_keluar(): void
    {
        Mail::fake();
        Http::fake();

        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890'])->assertRedirectContains('wa.me');

        Mail::assertNothingSent();
        Http::assertNothingSent();
        $this->assertSame(1, Order::count());
    }

    public function test_kegagalan_saluran_tidak_menggagalkan_checkout(): void
    {
        Mail::fake();
        Http::fake(['*' => Http::response('error', 500)]);
        $this->enableChannels();

        $this->post('/keranjang', ['slug' => 'fotocopy']);
        $this->post('/checkout', ['customer_name' => 'Siti', 'customer_phone' => '081234567890'])->assertRedirectContains('wa.me');
        $this->assertSame(1, Order::count());
    }

    public function test_pesan_kontak_memberi_notifikasi(): void
    {
        Mail::fake();
        Http::fake();
        $this->enableChannels();

        $this->post('/kontak', ['name' => 'Budi', 'message' => 'Tanya harga banner'])->assertRedirect('/kontak');
        Mail::assertSent(AdminAlertMail::class, fn ($m) => str_contains($m->body, 'Tanya harga banner'));
    }

    public function test_ubah_status_mengabari_pelanggan(): void
    {
        Mail::fake();
        Http::fake();
        $this->enableChannels();
        $order = Order::create(['code' => 'SC-T-1', 'customer_name' => 'Ani', 'customer_phone' => '0813-0000-2222', 'total' => 5000]);
        $this->actingAs(User::where('is_admin', true)->firstOrFail());

        $this->patch('/admin/orders/'.$order->code, ['status' => 'siap'])->assertRedirect();
        Http::assertSent(fn ($r) => $r->url() === 'https://api.fonnte.com/send' && $r['target'] === '6281300002222' && str_contains($r['message'], 'Siap diambil'));

        // status sama: tidak kirim lagi
        Http::fake();
        $this->patch('/admin/orders/'.$order->code, ['status' => 'siap'])->assertRedirect();
        Http::assertNothingSent();
    }

    public function test_notifikasi_pelanggan_bisa_dimatikan(): void
    {
        Http::fake();
        $this->enableChannels();
        $order = Order::create(['code' => 'SC-T-2', 'customer_name' => 'Ani', 'customer_phone' => '081300002222', 'total' => 5000]);
        $admin = User::where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)->put('/admin/settings', ['name' => 'Toko', 'notify_customer_status' => '0', 'notify_email' => 'a@b.test'])->assertRedirect();
        $this->assertSame('a@b.test', setting('notify.email'));

        $this->patch('/admin/orders/'.$order->code, ['status' => 'diproses'])->assertRedirect();
        Http::assertNothingSent();
    }
}
