<?php

namespace Database\Factories;

use App\Models\ProjectTask;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectTaskFactory extends Factory
{
    protected $model = ProjectTask::class;

    public function definition(): array
    {
        return [
            'project_id' => 1,
            'nama' => $this->faker->sentence(4),
            'note' => $this->faker->sentence(),
            'status' => $this->faker->randomElement(['planning', 'running', 'completed']),
            'deadline' => now()->addDays(7),
            'phase' => 'pra',
            'user_id' => 1,
            'updated_by' => 1,
        ];
    }
}
