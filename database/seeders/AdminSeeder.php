<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun admin default.
     * Jalankan dengan: php artisan db:seed --class=AdminSeeder
     *
     * Aman dijalankan berkali-kali — tidak akan duplikasi jika email sudah ada.
     */
    public function run(): void
    {
        $email = 'admin@webstorebatik.com';

        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'nama' => 'Administrator',
                'password' => Hash::make('admin12345'),
                'peran' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        if (blank($admin->kode_pengguna) || ! str_starts_with($admin->kode_pengguna, 'ADM-')) {
            $admin->update(['kode_pengguna' => User::generateKodePengguna('admin')]);
        }

        if ($admin->wasRecentlyCreated) {
            $this->command->info("✓ Akun admin baru dibuat: {$email}");
        } else {
            $this->command->info("✓ Akun admin sudah ada, data diperbarui: {$email}");
        }

        $this->command->warn('  Password Admin: admin12345');

        // Akun customer demo
        $customerEmail = 'customer@webstorebatik.com';
        User::updateOrCreate(
            ['email' => $customerEmail],
            [
                'nama' => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'peran' => 'customer',
                'no_telepon' => '081234567890',
                'kode_pengguna' => User::generateKodePengguna('customer'),
                'email_verified_at' => now(),
            ]
        );
        $this->command->info("✓ Akun customer demo disiapkan: {$customerEmail} (password: password123)");
    }
}
