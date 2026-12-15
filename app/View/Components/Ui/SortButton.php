<?php

namespace App\View\Components\Ui;

use Illuminate\View\Component;
use Illuminate\View\View;

class SortButton extends Component
{
    public string $normalizedDir;

    public string $label;

    public function __construct(
        public string $id = 'novaSortBtn',
        string $dir = 'asc',
    ) {
        $this->normalizedDir = $dir === 'desc' ? 'desc' : 'asc';
        $this->label = $this->normalizedDir === 'asc' ? 'Lama → Baru' : 'Baru → Lama';
    }

    public function render(): View
    {
        return view('components.ui.sort-button');
    }
}
