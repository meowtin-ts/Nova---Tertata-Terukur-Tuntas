<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'project_code' => 'PRJ-' . str_pad($this->faker->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'project_name' => $this->faker->sentence(3),
            'client_id' => 1,
            'description' => $this->faker->paragraph(),
            'start_date' => now(),
            'end_date' => now()->addMonths(3),
            'status' => 'planning',
            'phase' => 'pra',
            'priority' => 'medium',
            'progress' => 0,
            'created_by' => 1,
            'updated_by' => 1,
        ];
    }
}
