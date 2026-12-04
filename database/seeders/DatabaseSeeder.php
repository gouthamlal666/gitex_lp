<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Creates (or updates) the admin login from ADMIN_* in .env */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env to create the admin login.');

            return;
        }

        User::updateOrCreate(['email' => $email], ['name' => config('admin.name'), 'password' => $password]);
        $this->command?->info("Admin login ready: {$email}");
    }
}
