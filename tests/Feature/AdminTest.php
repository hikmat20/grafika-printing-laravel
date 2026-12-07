<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/masuk');
    }

    public function test_pengguna_biasa_ditolak(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'u@example.com', 'password' => 'secret123', 'is_admin' => false]);
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_login_admin(): void
    {
        $this->post('/masuk', ['email' => config('grafika.admin.email'), 'password' => config('grafika.admin.password')])
            ->assertRedirect('/admin');
        $this->post('/keluar')->assertRedirect('/');
    }

    public function test_login_salah(): void
    {
        $this->post('/masuk', ['email' => 'x@example.com', 'password' => 'salah'])->assertSessionHasErrors('email');
    }

    public function test_halaman_admin_terbuka(): void
    {
        $this->actingAs($this->admin());
        foreach (['/admin', '/admin/orders', '/admin/messages', '/admin/settings', '/admin/profile', '/admin/services', '/admin/services/create',
            '/admin/categories', '/admin/banners', '/admin/articles', '/admin/portfolio', '/admin/testimonials', '/admin/faqs'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/services/'.Service::first()->id.'/edit')->assertOk();
    }

    public function test_jumlah_pesanan_baru_muncul_di_menu_sidebar(): void
    {
        Order::create([
            'code' => 'ORD-SIDEBAR-001',
            'customer_name' => 'Pelanggan Baru',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'total' => 150000,
        ]);

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('1 pesanan baru', false);
    }

    public function test_crud_kategori(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/categories', ['name' => 'Merchandise', 'icon' => 'gift', 'sort' => 9])->assertRedirect('/admin/categories');
        $cat = Category::where('slug', 'merchandise')->firstOrFail();
        $this->put('/admin/categories/'.$cat->id, ['name' => 'Merch', 'slug' => 'merchandise', 'icon' => 'gift'])->assertRedirect();
        $this->assertSame('Merch', $cat->fresh()->name);
        $this->delete('/admin/categories/'.$cat->id)->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);
    }

    public function test_tambah_layanan_dengan_json(): void
    {
        $this->actingAs($this->admin());
        $res = $this->post('/admin/services', [
            'name' => 'Stempel Kilat', 'category_id' => Category::first()->id, 'price_from' => 35000, 'unit' => 'pcs',
            'is_active' => 1, 'options' => '[{"label":"Ukuran","choices":["S","M"],"prices":{"M":5000}}]',
        ]);
        $res->assertRedirect('/admin/services');
        $s = Service::where('slug', 'stempel-kilat')->firstOrFail();
        $this->assertSame(40000, $s->unitPrice(['Ukuran' => 'M']));
        $this->post('/admin/services', ['name' => 'X', 'category_id' => Category::first()->id, 'price_from' => 1, 'unit' => 'pcs', 'options' => '{rusak'])
            ->assertSessionHasErrors('options');
    }

    public function test_ubah_status_pesanan(): void
    {
        $order = Order::create(['code' => 'SC-TEST-0001', 'customer_name' => 'A', 'customer_phone' => '0812345678', 'total' => 1000]);
        $this->actingAs($this->admin());
        $this->patch('/admin/orders/'.$order->code, ['status' => 'siap'])->assertRedirect();
        $this->assertSame('siap', $order->fresh()->status);
        $this->patch('/admin/orders/'.$order->code, ['status' => 'ngawur'])->assertSessionHasErrors('status');
    }

    public function test_simpan_pengaturan(): void
    {
        $this->actingAs($this->admin());
        $this->put('/admin/settings', ['name' => 'Toko Baru', 'whatsapp' => '+62 812-0000-1111'])->assertRedirect();
        $this->assertSame('Toko Baru', setting('tenant.name'));
        $this->assertSame('6281200001111', setting('tenant.whatsapp'));
    }

    public function test_unggah_dan_hapus_logo_brand(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->put('/admin/settings', [
            'name' => 'Toko Logo',
            'logo_file' => UploadedFile::fake()->image('brand.png', 256, 256),
        ])->assertRedirect();

        $path = setting('tenant.logo');
        $this->assertStringStartsWith('storage/branding/', $path);
        $this->assertTrue(Storage::disk('public')->exists(Str::after($path, 'storage/')));
        $this->get('/')->assertOk()->assertSee($path);
        $this->get('/admin')->assertOk()->assertSee($path);

        $this->put('/admin/settings', [
            'name' => 'Toko Logo',
            'remove_logo' => '1',
        ])->assertRedirect();

        $this->assertNull(setting('tenant.logo'));
        $this->assertFalse(Storage::disk('public')->exists(Str::after($path, 'storage/')));
    }

    public function test_pengaturan_akun_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->get('/admin/profile')->assertOk()->assertSee('Pengaturan Akun');

        $this->put('/admin/profile', [
            'name' => 'Admin Utama',
            'email' => 'admin-utama@example.com',
            'current_password' => config('grafika.admin.password'),
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertSame('Admin Utama', $admin->name);
        $this->assertSame('admin-utama@example.com', $admin->email);
        $this->assertTrue(password_verify('sandi-baru-123', $admin->password));

        $this->put('/admin/profile', [
            'name' => 'Admin Utama',
            'email' => 'admin-utama@example.com',
            'password' => 'sandi-lain-456',
            'password_confirmation' => 'sandi-lain-456',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_unggah_avatar_admin(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put('/admin/profile', [
            'name' => $admin->name,
            'email' => $admin->email,
            'avatar_file' => UploadedFile::fake()->image('avatar.png', 128, 128),
        ])->assertRedirect();

        $path = $admin->fresh()->avatar;
        $this->assertStringStartsWith('storage/avatars/', $path);
        $this->assertTrue(Storage::disk('public')->exists(Str::after($path, 'storage/')));
    }
}
