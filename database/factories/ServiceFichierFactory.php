<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ServiceFichier>
 */
class ServiceFichierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chemin' => "",
            'type' => 'image',
            'ordre' => $this->faker->numberBetween(0, 5),
            'est_principale' => false,
        ];
    }
}
