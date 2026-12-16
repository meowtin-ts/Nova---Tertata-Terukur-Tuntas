<?php

namespace App\Http\Requests\MinutesOfMeeting;

use App\Http\Requests\LocalizedFormRequest;

abstract class BaseMinutesOfMeetingRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function sharedRules(): array
    {
        $rules = [
            'project_id' => ['required', 'exists:projects,id'],
            'topic' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'in:notulensi,berita_acara,surat,lainnya'],
            'participant_ids' => ['nullable', 'array'],
            'participant_ids.*' => ['integer', 'exists:users,id'],
        ];

        if ($this->filled('meeting_datetime')) {
            $rules['meeting_datetime'] = ['required', 'date'];
        } else {
            $rules['meeting_date'] = ['required', 'date'];
            $rules['meeting_time'] = ['nullable', 'string'];
        }

        return $rules;
    }
}
