<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\PromoVideo;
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

    public function test_superadmin_dapat_membuat_staf_dengan_hak_akses_per_modul(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/users')->assertOk()->assertSee('Pengguna & Hak Akses', false);
        $this->post('/admin/users', [
            'name' => 'Staf Pesanan',
            'email' => 'staff@example.test',
            'password' => 'password123',
            'is_admin' => 1,
            'permissions' => ['orders'],
        ])->assertRedirect('/admin/users');

        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $this->assertTrue($staff->is_admin);
        $this->assertSame(['dashboard', 'orders'], $staff->admin_permissions);
        $this->actingAs($staff)->get('/admin/orders')->assertOk();
        $this->get('/admin/services')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_jumlah_pesan_belum_dibaca_muncul_di_sidebar_dan_dashboard(): void
    {
        ContactMessage::create([
            'name' => 'Pelanggan',
            'phone' => '081234567890',
            'email' => 'pelanggan@example.test',
            'subject' => 'Tanya cetak',
            'message' => 'Mohon info harga.',
            'is_read' => false,
        ]);

        $this->actingAs($this->admin());
        $this->get('/admin')->assertOk()
            ->assertSee('side-nav-unread-badge', false)
            ->assertSee('ops-unread-badge', false)
            ->assertSee('1 belum dibaca', false);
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

    public function test_ekspor_csv_pesanan_mengikuti_filter_pembayaran(): void
    {
        $paid = Order::create([
            'code' => Order::generateCode(), 'customer_name' => 'Sudah Bayar', 'customer_phone' => '081234567891',
            'status' => 'diproses', 'payment_status' => 'paid', 'paid_at' => now(), 'total' => 250000,
        ]);
        $unpaid = Order::create([
            'code' => Order::generateCode(), 'customer_name' => 'Belum Bayar', 'customer_phone' => '081234567892',
            'status' => 'diterima', 'payment_status' => 'unpaid', 'total' => 100000,
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/orders/export?payment=paid')->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Kode,Tanggal,Nama', $csv);
        $this->assertStringContainsString($paid->code, $csv);
        $this->assertStringNotContainsString($unpaid->code, $csv);
    }

    public function test_omzet_dasbor_hanya_menghitung_pesanan_lunas(): void
    {
        Order::create([
            'code' => Order::generateCode(),
            'customer_name' => 'Belum Bayar',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'payment_status' => 'unpaid',
            'total' => 100000,
        ]);
        Order::create([
            'code' => Order::generateCode(),
            'customer_name' => 'Sudah Bayar',
            'customer_phone' => '081234567891',
            'status' => 'diproses',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'total' => 250000,
        ]);

        $response = $this->actingAs($this->admin())->get('/admin')->assertOk();

        $this->assertSame(250000, (int) $response->viewData('revenue'));
    }

    public function test_lonceng_notifikasi_menampilkan_pesanan_dan_pesan_belum_dibaca(): void
    {
        Order::create([
            'code' => 'ORD-NOTIF-001',
            'customer_name' => 'Pelanggan Notif',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'total' => 150000,
        ]);
        ContactMessage::create([
            'name' => 'Pengirim Notif',
            'phone' => '081200000000',
            'subject' => 'Tanya notifikasi',
            'message' => 'Apakah pesanan saya sudah diproses?',
            'is_read' => false,
        ]);

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('data-notif-toggle', false)
            ->assertSee('Notifikasi (2 belum dibaca)', false)
            ->assertSee('Pesanan <span>1</span>', false)
            ->assertSee('Pesan <span>1</span>', false)
            ->assertSee('ORD-NOTIF-001', false)
            ->assertSee('Tanya notifikasi', false);
    }

    public function test_notifikasi_pesanan_dan_pesan_ditandai_dibaca_saat_dibuka(): void
    {
        $order = Order::create([
            'code' => 'ORD-NOTIF-002',
            'customer_name' => 'Pelanggan Notif 2',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'total' => 50000,
        ]);
        $message = ContactMessage::create([
            'name' => 'Pengirim Notif 2',
            'message' => 'Mohon dibalas.',
            'is_read' => false,
        ]);

        $this->actingAs($this->admin());

        $this->patch(route('admin.notifications.orders.read', $order))
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertNotNull($order->fresh()->read_at);

        $this->patch(route('admin.notifications.messages.read', $message))
            ->assertRedirect(route('admin.messages.index'));
        $this->assertTrue($message->fresh()->is_read);
    }

    public function test_tandai_semua_notifikasi_dibaca(): void
    {
        $order = Order::create([
            'code' => 'ORD-NOTIF-003',
            'customer_name' => 'Pelanggan Notif 3',
            'customer_phone' => '081234567890',
            'status' => 'diterima',
            'total' => 25000,
        ]);
        $message = ContactMessage::create([
            'name' => 'Pengirim Notif 3',
            'message' => 'Halo.',
            'is_read' => false,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.notifications.readAll'))
            ->assertRedirect();

        $this->assertNotNull($order->fresh()->read_at);
        $this->assertTrue($message->fresh()->is_read);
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
            '/admin/categories', '/admin/banners', '/admin/banners/create', '/admin/promo-videos', '/admin/promo-videos/create',
            '/admin/articles', '/admin/portfolio', '/admin/testimonials', '/admin/faqs'] as $url) {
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

    public function test_form_kategori_slug_teks_pemilih_ikon_status_dan_seo(): void
    {
        $this->actingAs($this->admin());
        $cat = Category::firstOrFail();

        $this->get('/admin/categories/'.$cat->id.'/edit')->assertOk()
            ->assertSee('data-slug-prefix="/layanan?kategori="', false)
            ->assertSee('/layanan?kategori='.$cat->slug, false)
            ->assertSee('data-slug-pencil', false)
            ->assertDontSee('data-slug-set="manual"', false)
            ->assertSee('data-icon-pick="printer"', false)
            ->assertSee('crud-field-square', false)
            ->assertSee('name="is_active"', false)
            ->assertSee('data-category-seo-card', false)
            ->assertSee('name="seo_title"', false);

        $this->get('/admin/categories/create')->assertOk()
            ->assertSee('value="layers"', false)
            ->assertSee('id="f-is_active" name="is_active" value="1" checked', false);

        $this->put('/admin/categories/'.$cat->id, ['name' => $cat->name, 'slug' => $cat->slug, 'icon' => 'Bukan Ikon!'])
            ->assertSessionHasErrors('icon');
        $this->put('/admin/categories/'.$cat->id, ['name' => $cat->name, 'slug' => $cat->slug, 'icon' => 'printer',
            'is_active' => 0, 'seo_title' => 'Judul SEO kategori'])->assertSessionHasNoErrors();
        $cat->refresh();
        $this->assertFalse($cat->is_active);
        $this->assertSame('Judul SEO kategori', $cat->seo_title);
    }

    public function test_urutan_konten_diatur_dengan_drag_dan_nomor_otomatis(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/categories/create')->assertOk()->assertDontSee('Urutan</label>', false);

        Category::create(['name' => 'Kategori A', 'slug' => 'kategori-a', 'icon' => 'layers', 'sort' => 50]);
        Category::create(['name' => 'Kategori B', 'slug' => 'kategori-b', 'icon' => 'layers', 'sort' => 51]);
        $ids = Category::query()->orderBy('sort')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->get('/admin/categories')->assertOk()->assertSee('data-crud-reorder', false);

        $ordered = array_reverse($ids);
        $this->patchJson('/admin/categories/reorder', ['ids' => $ordered])->assertOk()
            ->assertJson(['message' => 'Urutan berhasil disimpan.']);
        $this->assertSame($ordered, Category::query()->orderBy('sort')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all());

        $nextSort = (int) Category::max('sort') + 1;
        $this->post('/admin/categories', ['name' => 'Kategori Baru', 'icon' => 'layers'])->assertRedirect('/admin/categories');
        $this->assertSame($nextSort, (int) Category::where('slug', 'kategori-baru')->value('sort'));
    }

    public function test_daftar_layanan_mempunyai_kolom_kategori_dan_modal_detail(): void
    {
        $this->actingAs($this->admin());
        $service = Service::firstOrFail();

        $this->get('/admin/services')
            ->assertOk()
            ->assertSee('Kategori')
            ->assertSee('js-row-detail', false)
            ->assertSee('id="crud-detail-modal"', false)
            ->assertSee('id="crud-detail-data"', false)
            ->assertSee($service->category->name)
            ->assertSee($service->name);
    }

    public function test_pratinjau_layanan_nonaktif_tetap_terbuka_untuk_admin(): void
    {
        $service = Service::create([
            'name' => 'Layanan Nonaktif Uji',
            'slug' => 'layanan-nonaktif-uji',
            'category_id' => Category::first()->id,
            'price_from' => 1000,
            'unit' => 'pcs',
            'is_active' => false,
        ]);

        // Halaman publik tetap menolak layanan nonaktif.
        $this->get('/layanan/layanan-nonaktif-uji')->assertNotFound();
        // Tamu tidak bisa membuka pratinjau admin.
        $this->get('/admin/services/'.$service->id.'/preview')->assertRedirect('/masuk');

        $this->actingAs($this->admin());

        // Form ubah mengarahkan pratinjau ke rute admin, bukan halaman publik.
        $this->get('/admin/services/'.$service->id.'/edit')
            ->assertOk()
            ->assertSee('/admin/services/'.$service->id.'/preview', false)
            ->assertDontSee('data-preview-url="'.route('services.show', $service).'"', false);

        $this->get('/admin/services/'.$service->id.'/preview')
            ->assertOk()
            ->assertSee('Layanan Nonaktif Uji');
    }

    public function test_form_layanan_mempunyai_tombol_view_detail(): void
    {
        $this->actingAs($this->admin());
        $service = Service::firstOrFail();

        $this->get('/admin/services/create')
            ->assertOk()
            ->assertSee('data-open-detail', false)
            ->assertSee('Lihat detail')
            ->assertSee('id="crud-detail-modal"', false);

        $this->get('/admin/services/'.$service->id.'/edit')
            ->assertOk()
            ->assertSee('data-open-detail', false)
            ->assertSee('id="crud-detail-modal"', false);

        // Modal detail hanya untuk layanan, bukan CRUD lain.
        $this->get('/admin/categories/create')
            ->assertOk()
            ->assertDontSee('data-open-detail', false);
    }

    public function test_form_layanan_mempunyai_nama_dominan_slug_mode_kategori_search_dan_link_mode(): void
    {
        $this->actingAs($this->admin());
        $service = Service::firstOrFail();

        $this->get('/admin/services/'.$service->id.'/edit')
            ->assertOk()
            ->assertSee('crud-field-prominent', false)
            ->assertSee('crud-field-full', false)
            ->assertSee('crud-field-half', false)
            ->assertSee('data-slug-mode', false)
            ->assertSee('data-slug-pencil', false)
            ->assertSee('Otomatis')
            ->assertSee('data-combobox', false)
            ->assertSee('data-combo-input', false)
            ->assertSee('data-link-mode', false)
            ->assertSee('Link internal')
            ->assertSee('Tautan lain')
            ->assertSee('Halaman Harga')
            ->assertSee('https://wa.me/6281234567890', false);

        $content = $this->get('/admin/services/create')->assertOk()->getContent();
        $this->assertLessThan(
            strpos($content, 'Tautan pemesanan'),
            strpos($content, 'Deskripsi lengkap'),
            'Tautan pemesanan harus berada di bawah Deskripsi lengkap.'
        );
    }

    public function test_tautan_lain_hanya_menerima_https(): void
    {
        $this->actingAs($this->admin());
        $payload = [
            'name' => 'Layanan Tautan Uji', 'category_id' => Category::first()->id,
            'price_from' => 1000, 'unit' => 'pcs',
        ];

        $this->post('/admin/services', array_merge($payload, ['link' => 'http://contoh.com/banner']))
            ->assertSessionHasErrors('link');
        $this->post('/admin/services', array_merge($payload, ['link' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('link');

        $this->post('/admin/services', array_merge($payload, ['link' => '/harga']))
            ->assertRedirect('/admin/services');
        $this->assertDatabaseHas('services', ['slug' => 'layanan-tautan-uji', 'link' => '/harga']);

        $this->post('/admin/services', array_merge($payload, [
            'name' => 'Layanan Tautan HTTPS', 'link' => 'https://wa.me/6281234567890',
        ]))->assertRedirect('/admin/services');
        $this->assertDatabaseHas('services', ['slug' => 'layanan-tautan-https', 'link' => 'https://wa.me/6281234567890']);
    }

    public function test_tambah_layanan_dengan_json(): void
    {
        $this->actingAs($this->admin());
        $variants = json_encode([
            'dimensions' => [['label' => 'Ukuran', 'choices' => ['M']]],
            'combinations' => [['values' => ['Ukuran' => 'M'], 'price' => 40000, 'note' => '']],
        ]);
        $res = $this->post('/admin/services', [
            'name' => 'Stempel Kilat', 'category_id' => Category::first()->id, 'price_from' => 35000, 'unit' => 'pcs',
            'link' => 'https://wa.me/6281234567890', 'is_active' => 1, 'variants' => $variants,
        ]);
        $res->assertRedirect('/admin/services');
        $s = Service::where('slug', 'stempel-kilat')->firstOrFail();
        $this->assertSame('https://wa.me/6281234567890', $s->link);
        $this->assertSame(40000, $s->unitPrice(['Ukuran' => 'M']));
        $this->assertSame(40000, $s->price_from);
        $this->assertSame(40000, $s->priceRows()[0]['price']);
        $this->get('/admin/services/create')->assertOk()->assertSee('data-json-editor="variants"', false)
            ->assertSee('type="radio" name="artwork_mode" value="required"', false)
            ->assertDontSee('name="options"', false);
        $this->get('/layanan/'.$s->slug)->assertOk()->assertSee('Ukuran: M')->assertSee('Rp 40.000');
        $this->post('/admin/services', [
            'name' => 'X', 'category_id' => Category::first()->id, 'price_from' => 1, 'unit' => 'pcs', 'variants' => '{rusak',
        ])->assertSessionHasErrors('variants');
    }

    public function test_harga_mulai_mengikuti_varian_termurah_yang_sudah_berharga(): void
    {
        $this->actingAs($this->admin());
        $variants = json_encode([
            'dimensions' => [['label' => 'Ukuran', 'choices' => ['S', 'M', 'L']]],
            'combinations' => [
                ['values' => ['Ukuran' => 'S'], 'price' => 0, 'note' => ''],
                ['values' => ['Ukuran' => 'M'], 'price' => 25000, 'note' => ''],
                ['values' => ['Ukuran' => 'L'], 'price' => 18000, 'note' => ''],
            ],
        ]);
        $this->post('/admin/services', [
            'name' => 'Varian Sebagian', 'category_id' => Category::first()->id, 'price_from' => 99999, 'unit' => 'pcs',
            'is_active' => 1, 'variants' => $variants,
        ])->assertRedirect('/admin/services');

        // Angka yang diketik diabaikan; Rp 0 tidak dihitung.
        $this->assertSame(18000, Service::where('slug', 'varian-sebagian')->value('price_from'));
    }

    public function test_dashboard_pintasan_urut_alur_pesanan_dan_pesanan_baru_berdenyut(): void
    {
        $this->actingAs($this->admin());
        Order::query()->delete();

        $html = $this->get('/admin')->assertOk()->assertDontSee('is-pulse', false)->getContent();
        $titles = ['Pesanan baru', 'Menunggu pembayaran', 'Sedang dikerjakan', 'Siap dikirim/diambil'];
        $positions = array_map(fn ($t) => strpos($html, '<strong>'.$t.'</strong>'), $titles);
        $this->assertNotContains(false, $positions);
        $sorted = $positions; sort($sorted);
        $this->assertSame($sorted, $positions);
        $this->assertStringNotContainsString('<strong>Pengaturan situs</strong>', $html);

        Order::create(['code' => 'SC-TEST-0100', 'customer_name' => 'A', 'customer_phone' => '0812345678', 'total' => 1000,
            'status' => 'diterima', 'payment_status' => 'pending']);
        $this->get('/admin')->assertOk()
            ->assertSee('is-new is-pulse', false)
            ->assertSee('1 bukti bayar perlu diverifikasi');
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
        $this->put('/admin/settings', [
            'name' => 'Toko Baru',
            'whatsapp' => '+62 812-0000-1111',
            'home_categoryLayout' => 'simple',
        ])->assertRedirect();
        $this->assertSame('Toko Baru', setting('tenant.name'));
        $this->assertSame('6281200001111', setting('tenant.whatsapp'));
        $this->assertSame('simple', setting('tenant.home.categoryLayout'));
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

    public function test_banner_menyimpan_cara_tampil_gambar_latar(): void
    {
        $this->actingAs($this->admin());
        $isian = ['title' => 'Banner Pola', 'layout' => 'split', 'image_position' => 'right',
            'is_active' => 1];

        $this->get('/admin/banners/create')->assertOk()
            ->assertSee('name="background_mode"', false)
            ->assertSee('type="range" id="f-background_opacity"', false)
            ->assertSee('data-show-when', false);

        // Tanpa isian baru, nilai bawaan dipakai.
        $this->post('/admin/banners', $isian)->assertRedirect('/admin/banners');
        $banner = \App\Models\Banner::where('title', 'Banner Pola')->firstOrFail();
        $this->assertSame(['fit', 'both', 50, 100], [$banner->background_mode, $banner->background_repeat, $banner->background_scale, $banner->background_opacity]);

        $this->put('/admin/banners/'.$banner->id, $isian + ['background_mode' => 'repeat', 'background_repeat' => 'y',
            'background_scale' => 25, 'background_opacity' => 35])->assertSessionHasNoErrors();
        $banner->refresh();
        $this->assertSame(['repeat', 'y', 25, 35], [$banner->background_mode, $banner->background_repeat, $banner->background_scale, $banner->background_opacity]);

        $this->put('/admin/banners/'.$banner->id, $isian + ['background_mode' => 'tile', 'background_opacity' => 150])
            ->assertSessionHasErrors(['background_mode', 'background_opacity']);
    }

    public function test_form_banner_memakai_tab_perangkat_dan_pengaturan_seo(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/banners/create')->assertOk()
            ->assertSee('data-tab-btn="desktop"', false)
            ->assertSee('data-tab-btn="tablet"', false)
            ->assertSee('data-tab-btn="mobile"', false)
            ->assertSee('type="radio" name="media_type" value="video"', false)
            ->assertSee('type="radio" name="tablet_mode" value="custom"', false)
            ->assertSee('name="tablet_video_file"', false)
            ->assertSee('name="seo_keyword"', false)
            ->assertSee('data-banner-seo-card', false);

        $this->post('/admin/banners', ['title' => 'Banner Perangkat', 'layout' => 'split', 'image_position' => 'right',
            'media_type' => 'image', 'tablet_mode' => 'custom', 'tablet_layout' => 'image', 'tablet_media_type' => 'video',
            'mobile_mode' => 'inherit', 'seo_keyword' => 'cetak spanduk', 'image_alt' => 'Promo cetak spanduk', 'is_active' => 1])
            ->assertRedirect('/admin/banners');
        $banner = \App\Models\Banner::where('title', 'Banner Perangkat')->firstOrFail();
        $this->assertSame(['custom', 'image', 'video', 'inherit', 'cetak spanduk'],
            [$banner->tablet_mode, $banner->tablet_layout, $banner->tablet_media_type, $banner->mobile_mode, $banner->seo_keyword]);

        $this->post('/admin/banners', ['title' => 'Salah', 'layout' => 'split', 'image_position' => 'right',
            'media_type' => 'gif', 'tablet_mode' => 'auto'])->assertSessionHasErrors(['media_type', 'tablet_mode']);
    }

    public function test_banner_bisa_memakai_video_dan_dihapus(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $isian = ['title' => 'Banner Video', 'layout' => 'split', 'image_position' => 'right',
            'media_type' => 'video', 'is_active' => 1];

        $this->get('/admin/banners/create')->assertOk()->assertSee('name="video_file"', false);

        $this->post('/admin/banners', $isian + ['media_type' => 'video', 'video_file' => UploadedFile::fake()->create('promo.mp4', 4096, 'video/mp4')])
            ->assertRedirect('/admin/banners');
        $banner = \App\Models\Banner::where('title', 'Banner Video')->firstOrFail();
        $this->assertStringStartsWith('storage/', $banner->video);
        Storage::disk('public')->assertExists(substr($banner->video, strlen('storage/')));
        $this->get('/')->assertOk()->assertSee('data-banner-video="'.asset($banner->video).'"', false);

        // Terlalu besar atau bukan video ditolak; video lama tetap tersimpan.
        $this->put('/admin/banners/'.$banner->id, $isian + ['video' => $banner->video, 'video_file' => UploadedFile::fake()->create('besar.mp4', 15361, 'video/mp4')])
            ->assertSessionHasErrors('video_file');
        $this->put('/admin/banners/'.$banner->id, $isian + ['video' => $banner->video, 'video_file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('video_file');
        $this->put('/admin/banners/'.$banner->id, $isian + ['video' => $banner->video])->assertSessionHasNoErrors();
        $this->assertSame($banner->video, $banner->fresh()->video);

        $this->put('/admin/banners/'.$banner->id, $isian + ['video' => ''])->assertSessionHasNoErrors();
        $this->assertNull($banner->fresh()->video);
        $this->get('/')->assertOk()->assertDontSee('data-banner-video', false);
    }

    public function test_crud_video_promosi_story_dengan_beberapa_segmen(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/admin/promo-videos', [
            'title' => 'Video Promosi Toko',
            'description' => 'Lihat proses cetak kami.',
            'link' => '/layanan/cetak-totebag',
            'poster_file' => UploadedFile::fake()->image('poster-promo.png', 1280, 720),
            'story_items_submitted' => 1,
            'story_items' => [
                '0' => [
                    'caption' => 'Persiapan bahan',
                    'poster_file' => UploadedFile::fake()->image('segmen-1.png', 1280, 720),
                    'desktop_file' => UploadedFile::fake()->create('segmen-1.mp4', 1024, 'video/mp4'),
                    'mobile_file' => UploadedFile::fake()->create('segmen-1-mobile.webm', 1024, 'video/webm'),
                ],
                'n1' => [
                    'caption' => 'Proses cetak',
                    'desktop_file' => UploadedFile::fake()->create('segmen-2.mp4', 1024, 'video/mp4'),
                ],
            ],
            'is_active' => 1,
        ])->assertRedirect('/admin/promo-videos');

        $video = PromoVideo::with('items')->where('title', 'Video Promosi Toko')->firstOrFail();
        $this->assertSame('/layanan/cetak-totebag', $video->link);
        $this->assertStringStartsWith('storage/uploads/', $video->poster);
        $this->assertCount(2, $video->items);
        $this->assertSame(2, $video->fresh()->items_count);
        $this->assertSame('Persiapan bahan', $video->items[0]->caption);
        $this->assertSame('Proses cetak', $video->items[1]->caption);
        $this->assertTrue($video->is_active);
        foreach ($video->items as $item) {
            $this->assertStringStartsWith('storage/promo-videos/', $item->video_desktop);
            $this->assertTrue(Storage::disk('public')->exists(Str::after($item->video_desktop, 'storage/')));
        }
        $this->assertStringStartsWith('storage/uploads/', $video->items[0]->poster);
        $this->assertStringStartsWith('storage/promo-videos/', $video->items[0]->video_mobile);

        $this->get('/admin/promo-videos')->assertOk()
            ->assertSee('Jumlah story')
            ->assertSee('Video Promosi Toko');

        $this->get('/admin/promo-videos/'.$video->id.'/edit')->assertOk()
            ->assertSee('Persiapan bahan')
            ->assertSee($video->items[0]->video_desktop, false)
            ->assertSee($video->items[0]->video_mobile, false);

        $desktopPath = $video->items[0]->video_desktop;
        $this->put('/admin/promo-videos/'.$video->id, [
            'title' => 'Video Promosi Terbaru',
            'description' => 'Deskripsi baru.',
            'poster' => $video->poster,
            'story_items_submitted' => 1,
            'story_items' => $video->items->map(fn ($item) => [
                'id' => $item->id,
                'caption' => $item->caption,
                'poster' => $item->poster,
                'video_desktop' => $item->video_desktop,
                'video_mobile' => $item->video_mobile,
            ])->all(),
        ])->assertRedirect('/admin/promo-videos');

        $video->refresh();
        $this->assertSame('Video Promosi Terbaru', $video->title);
        $this->assertCount(2, $video->items);
        $this->assertSame($desktopPath, $video->items[0]->video_desktop);
        $this->assertFalse($video->is_active);

        $this->delete('/admin/promo-videos/'.$video->id)->assertRedirect('/admin/promo-videos');
        $this->assertDatabaseMissing('promo_videos', ['id' => $video->id]);
        $this->assertDatabaseMissing('promo_video_items', ['promo_video_id' => $video->id]);
    }

    public function test_crud_story_gambar_dengan_status_per_story(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/admin/promo-videos', [
            'title' => 'Story Gambar',
            'story_items_submitted' => 1,
            'story_items' => [
                '0' => [
                    'caption' => 'Poster promo',
                    'is_active' => '1',
                    'media_file' => UploadedFile::fake()->image('story-promo.png', 900, 1200),
                ],
                '1' => [
                    'caption' => 'Arsip lama',
                    'is_active' => '0',
                    'media_file' => UploadedFile::fake()->create('story-lama.mp4', 512, 'video/mp4'),
                ],
            ],
            'is_active' => 1,
        ])->assertRedirect('/admin/promo-videos');

        $video = PromoVideo::with('items')->where('title', 'Story Gambar')->firstOrFail();
        $this->assertCount(2, $video->items);

        $image = $video->items[0];
        $this->assertSame('image', $image->media_type);
        $this->assertStringStartsWith('storage/uploads/', $image->image);
        $this->assertSame($image->image, $image->poster);
        $this->assertTrue($image->is_active);

        $hidden = $video->items[1];
        $this->assertSame('video', $hidden->media_type);
        $this->assertStringStartsWith('storage/promo-videos/', $hidden->video_desktop);
        $this->assertFalse($hidden->is_active);

        // Poster kartu otomatis memakai gambar story pertama.
        $this->assertSame($image->image, $video->fresh()->poster);

        $this->get('/admin/promo-videos/'.$video->id.'/edit')->assertOk()
            ->assertSee('Poster promo')
            ->assertSee('Tidak tampil');

        $this->get('/')->assertOk()
            ->assertSee('Poster promo')
            ->assertDontSee('Arsip lama');
    }

    public function test_poster_kartu_bisa_dihapus_tanpa_diisi_ulang_dari_story(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $video = PromoVideo::create([
            'title' => 'Video Dengan Poster',
            'poster' => 'storage/uploads/poster-lama.webp',
            'is_active' => true,
            'sort' => 1,
        ]);
        $item = $video->items()->create([
            'caption' => 'Story pertama',
            'image' => 'storage/uploads/story-pertama.webp',
            'poster' => 'storage/uploads/story-pertama.webp',
            'sort' => 0,
        ]);

        $this->put('/admin/promo-videos/'.$video->id, [
            'title' => 'Video Dengan Poster',
            'poster' => '',
            'story_items_submitted' => 1,
            'story_items' => [
                [
                    'id' => $item->id,
                    'caption' => $item->caption,
                    'image' => $item->image,
                    'poster' => $item->poster,
                    'is_active' => '1',
                ],
            ],
            'is_active' => 1,
        ])->assertRedirect('/admin/promo-videos');

        $this->assertNull($video->fresh()->poster);
    }

    public function test_validasi_form_video_promosi(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/promo-videos', [
            'title' => '',
            'link' => 'javascript:alert(1)',
            'story_items_submitted' => 1,
        ])->assertSessionHasErrors(['title', 'link']);

        $this->post('/admin/promo-videos', [
            'title' => 'Video Valid',
            'story_items_submitted' => 1,
            'story_items' => [
                ['desktop_file' => UploadedFile::fake()->create('naskah.txt', 4, 'text/plain')],
            ],
        ])->assertSessionHasErrors(['story_items.0.desktop_file']);
    }

    public function test_izin_modul_video_promosi(): void
    {
        $staff = User::create([
            'name' => 'Staf Video', 'email' => 'video@example.test',
            'password' => 'password123', 'is_admin' => true,
        ]);
        $staff->forceFill(['admin_permissions' => ['dashboard', 'promo_videos']])->save();

        $this->actingAs($staff);
        $this->get('/admin/promo-videos')->assertOk();
        $this->get('/admin/services')->assertForbidden();
    }
}
