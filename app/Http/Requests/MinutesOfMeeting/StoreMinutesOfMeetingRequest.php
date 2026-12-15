<?php

namespace App\Http\Requests\MinutesOfMeeting;

class StoreMinutesOfMeetingRequest extends BaseMinutesOfMeetingRequest
{
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
