<?php

namespace App\Services\Cairn;

use App\Models\Cartographer;

/**
 * Resolves a stored CairnSelection into displayable items (name and type label), restricted to
 * the objects the current user can see. Deleted or invisible objects are silently skipped: only
 * their count is exposed (hiddenCount), never their name.
 */
final class CairnSelectionResolver
{
    /** Translation keys of the type labels, same as the options of admin/cairn/applications. */
    private const TYPE_LABEL_KEYS = [
        'entity' => 'cruds.entity.title',
        'application' => 'cruds.application.title',
        'service' => 'cruds.applicationService.title',
        'module' => 'cruds.applicationModule.title',
        'database' => 'cruds.database.title',
        'flux' => 'cruds.applicationFlow.title',
    ];

    /**
     * @return list<array{type: string, id: int, text: string, typeLabel: string}>
     */
    public function resolve(CairnSelection $selection): array
    {
        $idsByType = [];
        foreach ($selection->items() as $item) {
            $idsByType[$item['type']][] = $item['id'];
        }

        // One query per type present, scoped to what the user can see.
        $names = [];
        foreach ($idsByType as $type => $ids) {
            $names[$type] = Cartographer::scopedQueryByClass(CairnSelection::TYPES[$type])
                ->select(['id', 'name'])
                ->whereIn('id', $ids)
                ->pluck('name', 'id')
                ->all();
        }

        $resolved = [];
        foreach ($selection->items() as $item) {
            if (! array_key_exists($item['id'], $names[$item['type']] ?? [])) {
                continue;
            }

            $resolved[] = [
                'type' => $item['type'],
                'id' => $item['id'],
                'text' => (string) $names[$item['type']][$item['id']],
                'typeLabel' => trans(self::TYPE_LABEL_KEYS[$item['type']]),
            ];
        }

        return $resolved;
    }

    /**
     * Number of selected objects that are deleted or no longer visible to the current user.
     * Pass the result of resolve() as $resolved to avoid querying twice.
     *
     * @param  list<array{type: string, id: int, text: string, typeLabel: string}>|null  $resolved
     */
    public function hiddenCount(CairnSelection $selection, ?array $resolved = null): int
    {
        $resolved ??= $this->resolve($selection);

        return count($selection->items()) - count($resolved);
    }
}
