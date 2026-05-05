<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory pour le model Avis
 */
class AvisFactory extends Factory
{
    /**
     * Definit l'etat par defaut du model
     */
    public function definition(): array
    {
        return [
            'note' => $this->faker->numberBetween(1, 5),
            'commentaire' => $this->faker->optional(0.8)->paragraph(),
        ];
    }
}
