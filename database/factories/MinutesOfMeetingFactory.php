<?php

namespace Database\Factories;

use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MinutesOfMeetingFactory extends Factory
{
    protected $model = MinutesOfMeeting::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'meeting_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'meeting_time' => $this->faker->time('H:i'),
            'location' => $this->faker->randomElement(['Office A', 'Online - Zoom', 'Client Site']),
            'topic' => $this->faker->sentence(),
            'participants' => [
                $this->faker->name(),
                $this->faker->name(),
            ],
            'discussion_result' => $this->faker->paragraph(),
            'developer_tasks' => [
                ['task' => 'Implement feature X', 'deadline' => $this->faker->date()],
            ],
            'client_tasks' => [
                ['task' => 'Provide requirements', 'deadline' => $this->faker->date()],
            ],
            'attachments' => [],
            'note' => $this->faker->optional()->text(),
            'created_by' => User::factory(),
        ];
    }
}
