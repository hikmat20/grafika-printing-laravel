<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        // Konten contoh hanya diisi sekali, agar perubahan dari panel admin tidak tertimpa saat seed ulang.
        if (Category::count() === 0) {
            $this->call(SmartPrintingSeeder::class);
        }
    }
}
