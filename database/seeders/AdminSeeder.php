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

        $admin = User::firstOrNew(['email' => $email]);
        $admin->fill([
            'nama' => 'Administrator',
            'password' => Hash::make('admin12345'),
            'peran' => 'admin',
            'email_verified_at' => now(),
        ]);
        if (! str_starts_with((string) $admin->kode_pengguna, User::roleCodePrefix($admin->peran).'-')) {
            $admin->kode_pengguna = User::generateKodePengguna('admin');
        }
        $admin->save();

        if ($admin->wasRecentlyCreated) {
            $this->command->info("✓ Akun admin baru dibuat: {$email}");
        } else {
            $this->command->info("✓ Akun admin sudah ada, data diperbarui: {$email}");
        }

        $this->command->warn('  Password Admin: admin12345');

        // Akun customer demo
        $customerEmail = 'customer@webstorebatik.com';
        $customer = User::firstOrNew(['email' => $customerEmail]);
        $customer->fill([
            'nama' => 'Budi Santoso',
            'password' => Hash::make('password123'),
            'peran' => 'customer',
            'no_telepon' => '081234567890',
            'email_verified_at' => now(),
        ]);
        if (! str_starts_with((string) $customer->kode_pengguna, User::roleCodePrefix($customer->peran).'-')) {
            $customer->kode_pengguna = User::generateKodePengguna('customer');
        }
        $customer->save();
        $this->command->info("✓ Akun customer demo disiapkan: {$customerEmail} (password: password123)");
    }
}
