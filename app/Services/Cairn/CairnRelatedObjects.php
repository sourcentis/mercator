<?php

namespace App\Services\Cairn;

use App\Models\Application;
use App\Models\ApplicationFlow;
use App\Models\ApplicationModule;
use App\Models\ApplicationService;
use App\Models\Cartographer;
use App\Models\Database;
use App\Models\Entity;

/**
 * Direct parents and children of a Cairn object, following the nesting the diagram draws:
 *
 *   entity       parent entity                  | child entities
 *   application  -                              | services, databases
 *   service      applications                   | modules
 *   module       services                       | -
 *   database     applications                   | -
 *   flux         source and destination objects | -
 *
 * Only one level is returned. The object itself must be visible to the user, otherwise
 * nothing is returned; the related objects are filtered later by CairnSelectionResolver.
 */
final class CairnRelatedObjects
{
    /**
     * @return array{parents: list<array{type: string, id: int}>, children: list<array{type: string, id: int}>}
     */
    public function find(string $type, int $id): array
    {
        $none = ['parents' => [], 'children' => []];

        $modelClass = CairnSelection::TYPES[$type] ?? null;

        if ($modelClass === null || $id < 1) {
            return $none;
        }

        $object = Cartographer::scopedQueryByClass($modelClass)->find($id);

        if ($object === null) {
            return $none;
        }

        return match (true) {
            $object instanceof Entity => [
                'parents' => $object->parent_entity_id ? [$this->item('entity', $object->parent_entity_id)] : [],
                'children' => $this->items('entity', $object->entities()->pluck('id')),
            ],
            $object instanceof Application => [
                'parents' => [],
                'children' => [
                    ...$this->items('service', $object->services()->pluck('application_services.id')),
                    ...$this->items('database', $object->databases()->pluck('databases.id')),
                ],
            ],
            $object instanceof ApplicationService => [
                'parents' => $this->items('application', $object->applications()->pluck('applications.id')),
                'children' => $this->items('module', $object->modules()->pluck('application_modules.id')),
            ],
            $object instanceof ApplicationModule => [
                'parents' => $this->items('service', $object->applicationServices()->pluck('application_services.id')),
                'children' => [],
            ],
            $object instanceof Database => [
                'parents' => $this->items('application', $object->applications()->pluck('applications.id')),
                'children' => [],
            ],
            $object instanceof ApplicationFlow => [
                'parents' => $this->flowEndpoints($object),
                'children' => [],
            ],
            default => $none,
        };
    }

    /**
     * Source then destination of a flow, deduplicated (a flow can loop on one object).
     *
     * @return list<array{type: string, id: int}>
     */
    private function flowEndpoints(ApplicationFlow $flow): array
    {
        $items = [];

        foreach (['source', 'dest'] as $side) {
            foreach (['application', 'service', 'module', 'database'] as $type) {
                $id = $flow->getAttribute($type.'_'.$side.'_id');

                if ($id) {
                    $items[$type.'#'.$id] = $this->item($type, (int) $id);
                }
            }
        }

        return array_values($items);
    }

    /**
     * @param  iterable<int|string>  $ids
     * @return list<array{type: string, id: int}>
     */
    private function items(string $type, iterable $ids): array
    {
        $items = [];

        foreach ($ids as $id) {
            $items[] = $this->item($type, (int) $id);
        }

        return $items;
    }

    /** @return array{type: string, id: int} */
    private function item(string $type, int $id): array
    {
        return ['type' => $type, 'id' => $id];
    }
}
