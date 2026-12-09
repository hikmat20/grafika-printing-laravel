<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'avatar', 'password', 'is_admin'];

    public const ADMIN_MODULES = [
        'dashboard' => ['label' => 'Dasbor', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard'],
        'orders' => ['label' => 'Pesanan', 'route' => 'admin.orders.index', 'icon' => 'receipt-text'],
        'messages' => ['label' => 'Pesan Kontak', 'route' => 'admin.messages.index', 'icon' => 'mail'],
        'services' => ['label' => 'Layanan', 'route' => 'admin.services.index', 'icon' => 'printer'],
        'categories' => ['label' => 'Kategori', 'route' => 'admin.categories.index', 'icon' => 'layers'],
        'banners' => ['label' => 'Banner', 'route' => 'admin.banners.index', 'icon' => 'megaphone'],
        'promo_videos' => ['label' => 'Video Promosi', 'route' => 'admin.promo-videos.index', 'icon' => 'clapperboard'],
        'articles' => ['label' => 'Artikel', 'route' => 'admin.articles.index', 'icon' => 'book-open-check'],
        'portfolio' => ['label' => 'Portofolio', 'route' => 'admin.portfolio.index', 'icon' => 'palette'],
        'testimonials' => ['label' => 'Testimoni', 'route' => 'admin.testimonials.index', 'icon' => 'star'],
        'faqs' => ['label' => 'FAQ', 'route' => 'admin.faqs.index', 'icon' => 'circle-help'],
        'shipping' => ['label' => 'Ongkir', 'route' => 'admin.shipping.edit', 'icon' => 'truck'],
        'regions' => ['label' => 'Wilayah Kirim', 'route' => 'admin.regions.index', 'icon' => 'map-pin'],
        'settings' => ['label' => 'Pengaturan Situs', 'route' => 'admin.settings.edit', 'icon' => 'settings'],
    ];

    protected $hidden = ['password', 'remember_token'];

    /** URL gambar profil: unggahan pengguna atau avatar bawaan. */
    public function avatarUrl(): string
    {
        return img($this->avatar ?: 'assets/images/general/avatar-default.svg');
    }

    /** Inisial nama untuk fallback teks. */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(mb_substr($words[0] ?? 'A', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
            'admin_permissions' => 'array',
        ];
    }

    public function canAccessAdminModule(string $module): bool
    {
        return $this->is_admin && ($this->is_super_admin || in_array($module, $this->admin_permissions ?? [], true));
    }
}
