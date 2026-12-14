<?php

namespace App\Support;

use App\Services\StorageCleanupService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaAwareEloquentBuilder extends Builder
{
    public function update(array $values)
    {
        $specs = $this->normalizedFieldSpecs();
        if ($specs === [] || !$this->touchedMediaColumns($values, $specs)) {
            return parent::update($values);
        }

        $selectColumns = $this->selectColumnsForSpecs($specs);
        $rows = (clone $this)->get($selectColumns);

        $affected = parent::update($values);

        if ($affected > 0 && $rows->isNotEmpty()) {
            $targets = $this->collectUpdatedTargets($rows, $values, $specs);
            StorageCleanupService::scheduleDelete($targets);
        }

        return $affected;
    }

    public function delete()
    {
        $model = $this->getModel();

        // SoftDeletes sets deleted_at without removing the database row or child cascades.
        if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            return parent::delete();
        }

        $targets = $this->collectDeletionTargets();
        $affected = parent::delete();

        if ($affected > 0 && $targets !== []) {
            StorageCleanupService::scheduleDelete($targets);
        }

        return $affected;
    }

    public function forceDelete()
    {
        $targets = $this->collectDeletionTargets();
        $affected = parent::forceDelete();

        if ($affected > 0 && $targets !== []) {
            StorageCleanupService::scheduleDelete($targets);
        }

        return $affected;
    }

    /**
     * @return list<array{columns: list<string>, folder: string, multiple: bool, disk_column: ?string}>
     */
    private function normalizedFieldSpecs(): array
    {
        $model = $this->getModel();
        if (!method_exists($model, 'mediaFileFields')) {
            return [];
        }

        $specs = [];
        foreach ($model::mediaFileFields() as $key => $config) {
            if (is_string($key) && is_string($config)) {
                $specs[] = [
                    'columns' => [$key],
                    'folder' => $config,
                    'multiple' => false,
                    'disk_column' => null,
                ];
                continue;
            }

            if (is_array($config)) {
                $columns = $config['columns'] ?? (is_string($key) ? [$key] : []);
                $folder = (string) ($config['folder'] ?? '');
                if ($columns === [] || $folder === '') {
                    continue;
                }

                $specs[] = [
                    'columns' => array_values($columns),
                    'folder' => $folder,
                    'multiple' => (bool) ($config['multiple'] ?? false),
                    'disk_column' => isset($config['disk_column']) ? (string) $config['disk_column'] : null,
                ];
            }
        }

        return $specs;
    }

    private function touchedMediaColumns(array $values, array $specs): bool
    {
        $keys = array_keys($values);

        foreach ($specs as $spec) {
            if (array_intersect($keys, $spec['columns']) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function selectColumnsForSpecs(array $specs): array
    {
        $columns = [$this->getModel()->getKeyName()];

        foreach ($specs as $spec) {
            foreach ($spec['columns'] as $col) {
                $columns[] = $col;
            }
            if ($spec['disk_column'] !== null) {
                $columns[] = $spec['disk_column'];
            }
        }

        return array_values(array_unique($columns));
    }

    private function collectUpdatedTargets($rows, array $values, array $specs): array
    {
        $targets = [];

        foreach ($rows as $row) {
            foreach ($specs as $spec) {
                if (array_intersect(array_keys($values), $spec['columns']) === []) {
                    continue;
                }

                $oldDisk = $this->rawValue($row, $spec['disk_column']);

                if ($spec['multiple']) {
                    $col = $spec['columns'][0];
                    $oldList = $this->normalizeList(
                        StorageCleanupService::decodeFileList($this->rawValue($row, $col)),
                        $spec['folder']
                    );
                    $newList = $this->normalizeList(
                        StorageCleanupService::decodeFileList($values[$col]),
                        $spec['folder']
                    );

                    foreach (array_diff($oldList, $newList) as $removedPath) {
                        $targets[] = [
                            'path' => $removedPath,
                            'folder' => $spec['folder'],
                            'disk' => is_string($oldDisk) ? $oldDisk : null,
                        ];
                    }

                    continue;
                }

                $oldRaw = $this->firstNonEmptyRawValue($row, $spec['columns']);
                $oldNormalized = StorageCleanupService::normalizeAndValidatePath($oldRaw, $spec['folder']);
                if ($oldNormalized === null) {
                    continue;
                }

                $newRaw = null;
                foreach ($spec['columns'] as $col) {
                    $candidate = array_key_exists($col, $values)
                        ? $values[$col]
                        : $this->rawValue($row, $col);

                    if (is_string($candidate) && trim($candidate) !== '') {
                        $newRaw = $candidate;
                        break;
                    }
                }

                $newNormalized = StorageCleanupService::normalizeAndValidatePath($newRaw, $spec['folder']);

                if ($newNormalized !== $oldNormalized) {
                    $targets[] = [
                        'path' => $oldNormalized,
                        'folder' => $spec['folder'],
                        'disk' => is_string($oldDisk) ? $oldDisk : null,
                    ];
                }
            }
        }

        return $targets;
    }

    private function collectDeletionTargets(): array
    {
        $model = $this->getModel();
        $specs = $this->normalizedFieldSpecs();
        $hasCascade = method_exists($model, 'cascadeMediaTargetsForIds');

        if ($specs === [] && !$hasCascade) {
            return [];
        }

        $selectColumns = $this->selectColumnsForSpecs($specs);
        $rows = (clone $this)->get($selectColumns);

        if ($rows->isEmpty()) {
            return [];
        }

        $targets = [];

        foreach ($rows as $row) {
            foreach ($specs as $spec) {
                $disk = $this->rawValue($row, $spec['disk_column']);
                $diskStr = is_string($disk) ? $disk : null;

                if ($spec['multiple']) {
                    $col = $spec['columns'][0];
                    $items = StorageCleanupService::decodeFileList($this->rawValue($row, $col));
                    foreach ($items as $item) {
                        $targets[] = [
                            'path' => $item,
                            'folder' => $spec['folder'],
                            'disk' => $diskStr,
                        ];
                    }
                    continue;
                }

                $raw = $this->firstNonEmptyRawValue($row, $spec['columns']);
                if ($raw !== null) {
                    $targets[] = [
                        'path' => $raw,
                        'folder' => $spec['folder'],
                        'disk' => $diskStr,
                    ];
                }
            }
        }

        if ($hasCascade) {
            $ids = $rows->pluck($model->getKeyName())->all();
            foreach ($model::cascadeMediaTargetsForIds($ids) as $cascadeTarget) {
                $targets[] = $cascadeTarget;
            }
        }

        return $targets;
    }

    private function rawValue(Model $row, ?string $column): mixed
    {
        if ($column === null) {
            return null;
        }

        $raw = $row->getRawOriginal($column);

        return $raw !== null ? $raw : $row->getAttribute($column);
    }

    private function firstNonEmptyRawValue(Model $row, array $columns): ?string
    {
        foreach ($columns as $col) {
            $val = $this->rawValue($row, $col);
            if (is_string($val) && trim($val) !== '') {
                return $val;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $items
     * @return list<string>
     */
    private function normalizeList(array $items, string $folder): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $path = StorageCleanupService::normalizeAndValidatePath($item, $folder);
            if ($path !== null) {
                $normalized[] = $path;
            }
        }

        return array_values(array_unique($normalized));
    }
}
