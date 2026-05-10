<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CompetenceSeeder::class,
            LangueSeeder::class,
            CategorieSeeder::class,
            UserSeeder::class,
            ProfilSeeder::class,
            ServiceSeeder::class,
            ServiceFichierSeeder::class,
            PortefeuilleSeeder::class,
            TransactionSeeder::class,
            CommandeSeeder::class,
            AvisSeeder::class,
            ServiceStatsSeeder::class,
        ]);
    }
}
