<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('grafika.admin');

        User::updateOrCreate(
            ['email' => $cfg['email']],
            ['name' => $cfg['name'], 'password' => $cfg['password'], 'is_admin' => true],
        );
    }
}
