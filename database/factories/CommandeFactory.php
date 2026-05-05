<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory pour le model Commande
 */
class CommandeFactory extends Factory
{
    /**
     * Definit l'etat par defaut du model
     */
    public function definition(): array
    {
        return [
            'montant' => $this->faker->randomFloat(2, 50, 5000),
            'statut' => $this->faker->randomElement([
                'en_attente',
                'en_cours',
                'livree',
                'en_revision',
                'terminee',
                'annulee',
            ]),
            'instructions' => $this->faker->optional(0.7)->paragraph(),
            'date_livraison' => $this->faker->dateTimeBetween('-3 months', '+1 month'),
        ];
    }
}
