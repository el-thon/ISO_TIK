<?php

namespace Database\Seeders;

use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Auth\ProductionUserSeeder;
use Database\Seeders\Auth\SystemRolesSeeder;
use Database\Seeders\System\SystemClausesSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SystemClausesSeeder::class,
            SystemRolesSeeder::class,
            ProductionUserSeeder::class,
        ]);

        if (config('app.env') !== 'production' && env('SEED_DEMO_DATA', true)) {
            $this->call(AdminUserSeeder::class);
        }
    }
}
