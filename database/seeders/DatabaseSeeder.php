<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Idempotent: each seeder only inserts when its table is empty,
     * so re-running never overwrites content edited in the admin dashboard.
     */
    public function run(): void
    {
        $this->call([
            TemplateSeeder::class,
            PortfolioContentSeeder::class,
            MenuSeeder::class,
            AskPedsSeeder::class,
        ]);

        // Optional env-driven admin bootstrap (for automated deploys).
        // Prefer: php artisan portfolio:create-admin you@example.com
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password && !User::where('email', $email)->exists()) {
            $user = new User(['username' => env('ADMIN_NAME', 'Administrator'), 'email' => $email, 'password' => Hash::make($password)]);
            $user->is_admin = true;
            $user->save();
            $this->command?->info("Admin created for {$email}. Remove ADMIN_PASSWORD from .env now.");
        }
    }
}
