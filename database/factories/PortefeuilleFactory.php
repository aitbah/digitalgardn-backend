<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory pour le model Portefeuille
 */
class PortefeuilleFactory extends Factory
{
    /**
     * Definit l'etat par defaut du model
     */
    public function definition(): array
    {
        return [
            'solde_disponible' => $this->faker->randomFloat(2, 0, 5000),
            'solde_en_attente' => $this->faker->randomFloat(2, 0, 1000),
            'devise' => 'MAD',
        ];
    }
}
