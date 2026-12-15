<?php

namespace App\View\Components\Ui;

use Illuminate\View\Component;
use Illuminate\View\View;

class FilterBar extends Component
{
    public array $filterList;

    public int $filterCount;

    public function __construct(
        public string $searchId = 'novaSearchInput',
        public string $searchValue = '',
        public string $searchPlaceholder = 'Cari data...',
        public ?string $searchPlaceholderI18n = null,
        public string $sortId = 'novaSortBtn',
        public string $sortDir = 'asc',
        public string $resetId = 'novaResetFilterBtn',
        mixed $filters = [],
    ) {
        $rawList = is_array($filters) ? $filters : [];
        $this->filterList = array_map(function (array $filter): array {
            $options = array_map(function (array $opt): array {
                $val = (string) ($opt['value'] ?? '');

                return [
                    'value' => $val,
                    'label' => $opt['label'] ?? $val,
                    'i18n' => $opt['i18n'] ?? null,
                ];
            }, $filter['options'] ?? []);

            return [
                'type' => $filter['type'] ?? 'select',
                'id' => $filter['id'] ?? null,
                'name' => $filter['name'] ?? '',
                'placeholder' => $filter['placeholder'] ?? 'Semua',
                'placeholderI18n' => $filter['placeholderI18n'] ?? null,
                'searchPlaceholder' => $filter['searchPlaceholder'] ?? 'Cari opsi...',
                'searchPlaceholderI18n' => $filter['searchPlaceholderI18n'] ?? 'common.search_option',
                'value' => (string) ($filter['value'] ?? ''),
                'options' => $options,
            ];
        }, $rawList);

        $this->filterCount = count($this->filterList);
    }

    public function render(): View
    {
        return view('components.ui.filter-bar');
    }
}
