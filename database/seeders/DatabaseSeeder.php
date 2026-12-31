<?php

namespace Database\Seeders;

use App\Services\CatalogCache;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(CatalogCache $catalogCache): void
    {
        $this->call([
            CategorySeeder::class,
            DemoSeeder::class,
        ]);

        $catalogCache->forget();
    }
}
