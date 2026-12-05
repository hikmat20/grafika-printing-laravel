<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'avatar', 'password', 'is_admin'];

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
        ];
    }
}
