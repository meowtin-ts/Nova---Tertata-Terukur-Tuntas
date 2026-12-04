<?php

namespace Database\Factories;

use App\Models\MinutesOfMeeting;
use Illuminate\Database\Eloquent\Factories\Factory;

class MinutesOfMeetingFactory extends Factory
{
    protected $model = MinutesOfMeeting::class;

    public function definition(): array
    {
        return [
            'project_id' => 1,
            'meeting_date' => now(),
            'meeting_time' => '10:00',
            'location' => $this->faker->city(),
            'topic' => $this->faker->sentence(),
            'participants' => [$this->faker->name(), $this->faker->name()],
            'discussion_result' => $this->faker->paragraph(),
            'developer_tasks' => [],
            'client_tasks' => [],
            'attachments' => [],
            'note' => $this->faker->sentence(),
            'created_by' => 1,
        ];
    }
}
