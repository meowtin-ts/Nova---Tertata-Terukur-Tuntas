<?php

namespace App\View\Components\Ui;

use Illuminate\View\Component;

class ParticipantTagger extends Component
{
    public function __construct(
        public string $name = 'participant_ids',
        public ?string $id = null,
        public string $placeholder = '-- Pilih Peserta --',
        public mixed $users = [],
        public array $selectedIds = [],
    ) {}

    public function render()
    {
        $selectedIds = array_map('intval', $this->selectedIds);

        $options = collect($this->users)
            ->map(fn ($user) => [
                'id' => $user->id,
                'label' => $user->name . ' (' . ($user->role_label ?? ucfirst((string) ($user->role ?? 'staff'))) . ')',
                'selected' => in_array((int) $user->id, $selectedIds, true),
            ])
            ->values();

        return view('components.ui.participant-tagger', [
            'options' => $options,
        ]);
    }
}
