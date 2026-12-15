<?php

namespace App\Http\Requests\MinutesOfMeeting;

use App\Support\MediaStorage;

class UpdateMinutesOfMeetingRequest extends BaseMinutesOfMeetingRequest
{
    public function rules(): array
    {
        return array_merge($this->sharedRules(), [
            'attachment' => ['nullable', 'file', 'mimes:' . MediaStorage::MEETING_ATTACHMENT_EXTENSIONS, 'max:10240'],
        ]);
    }
}
