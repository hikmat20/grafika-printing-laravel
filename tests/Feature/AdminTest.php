<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        foreach (['/admin', '/admin/orders', '/admin/messages', '/admin/settings', '/admin/services', '/admin/services/create',
            '/admin/categories', '/admin/banners', '/admin/articles', '/admin/portfolio', '/admin/testimonials', '/admin/faqs'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/services/'.Service::first()->id.'/edit')->assertOk();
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
}
