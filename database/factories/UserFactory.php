<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Mot de passe partagé par défaut pour les comptes de développement.
     */
    protected static ?string $password = null;

    /**
     * Définition des attributs par défaut.
     *
     * Champs conformes à la migration de la table users.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('SIGED@2026'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Créer un utilisateur dont l'adresse email n'est pas vérifiée.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
