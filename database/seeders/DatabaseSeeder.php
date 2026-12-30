<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Jika tabel legacy `legacy_kost` tersedia (database kost_trini hasil
        // import kost_trini_real.sql), gunakan data real. Jika tidak (SQLite
        // demo/test), gunakan seeder dummy yang lama.
        if (Schema::hasTable('legacy_kost')) {
            $this->call(ImportKostTriniRealSeeder::class);

            return;
        }

        User::firstOrCreate(
            ['email' => 'pengguna@kosdedor.test'],
            [
                'name' => 'Pengguna Kosdedor',
                'password' => Hash::make('password123'),
                'role' => 'pengguna',
            ]
        );

        User::firstOrCreate(
            ['email' => 'pemilik@kosdedor.test'],
            [
                'name' => 'Bu Sri',
                'password' => Hash::make('password123'),
                'role' => 'pemilik',
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@kosdedor.test'],
            [
                'name' => 'Admin RT 07',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        $this->call([
            KosdedorSeeder::class,
        ]);
    }
}
