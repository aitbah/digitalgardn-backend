<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceFichier;
use Illuminate\Database\Seeder;

class ServiceFichierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Service::all()->each(function (Service $service) {
            $count = fake()->numberBetween(5, 10);

            for ($i = 0; $i < $count; $i++) {
                ServiceFichier::create([
                    'service_id' => $service->id,
                    'chemin' => SeedImageGenerator::serviceImage($service->titre),
                    'type' => 'image',
                    'ordre' => $i,
                    'est_principale' => $i === 0,
                ]);
            }
        });
    }
}
