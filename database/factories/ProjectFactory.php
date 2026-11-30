<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $po = User::factory()->create(['role' => 'po']);

        return [
            'title'              => $this->faker->sentence(4),
            'description'        => $this->faker->paragraph(),
            'requirements'       => null,
            'budget'             => $this->faker->numberBetween(10_000_000, 500_000_000),
            'estimated_duration' => 30,
            'bidding_deadline'   => now()->addDays(7),
            'status'             => 'on_going',
            'po_id'              => $po->id,
            'pm_id'              => null,
            'template_id'        => null,
        ];
    }
}
