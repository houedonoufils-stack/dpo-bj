<?php

namespace Database\Factories;

use App\Enums\StatutValidation;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            // Suffixe au hasard : deux noms différents (« Sauvage SAS », « Sauvage S.A.S. ») donnaient parfois
            // la même adresse et faisaient échouer un test au hasard.
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'is_personal' => false,
            // Les tests partent d'une organisation déjà acceptée par l'équipe dpo.bj
            'validation' => StatutValidation::Acceptee->value,
        ];
    }

    /** Une organisation qui attend la vérification de l'équipe dpo.bj. */
    public function enAttente(): static
    {
        return $this->state(fn (array $attributes) => [
            'validation' => StatutValidation::EnAttente->value,
        ]);
    }

    /**
     * Indicate that the team is a personal team.
     */
    public function personal(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_personal' => true,
        ]);
    }

    /**
     * Indicate that the team has been deleted.
     */
    public function trashed(): static
    {
        return $this->state(fn (array $attributes) => [
            'deleted_at' => now(),
        ]);
    }
}
