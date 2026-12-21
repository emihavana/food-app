<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /** Set ADMIN_NAME, ADMIN_PHONE and ADMIN_PASSWORD in .env, then: php artisan db:seed --class=AdminSeeder */
    public function run(): void
    {
        $phone = Phone::normalize(env('ADMIN_PHONE'));
        $password = env('ADMIN_PASSWORD');

        if (!$phone || !$password) {
            $this->command->error('Set ADMIN_PHONE and ADMIN_PASSWORD in .env first.');
            return;
        }

        $admin = User::firstOrNew(['phone' => $phone]);
        $admin->forceFill([
            'name' => env('ADMIN_NAME', 'Admin'),
            'password' => $password,   // hashed by the model cast
            'is_admin' => true,
        ])->save();

        $this->command->info("Admin ready: {$phone}");
    }
}
