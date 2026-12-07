<?php

namespace Database\Factories;

use App\Models\Artist;
use Illuminate\Database\Eloquent\Factories\Factory;

class ArtistFactory extends Factory
{
    protected $model = Artist::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->name(), 'bio' => fake()->optional()->paragraph(), 'image_url' => null];
    }
}
