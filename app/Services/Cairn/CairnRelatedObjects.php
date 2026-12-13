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
 * An application, a service, a module or a database also brings its application flows: each
 * flow it is the source or the destination of, followed by the object at the other end, so
 * that the flow can be drawn. A flow whose other end the user cannot see is left out.
 *
 * Only one level is returned. The object itself must be visible to the user, otherwise
 * nothing is returned; the related objects are filtered later by CairnSelectionResolver.
 */
final class CairnRelatedObjects
{
    /**
     * @return array{
     *     parents: list<array{type: string, id: int}>,
     *     children: list<array{type: string, id: int}>,
     *     flows: list<array{flow: array{type: string, id: int}, peer: array{type: string, id: int}}>
     * }
     */
    public function find(string $type, int $id): array
    {
        $none = ['parents' => [], 'children' => [], 'flows' => []];

        $modelClass = CairnSelection::TYPES[$type] ?? null;

        if ($modelClass === null || $id < 1) {
            return $none;
        }

        $object = Cartographer::scopedQueryByClass($modelClass)->find($id);

        if ($object === null) {
            return $none;
        }

        $related = match (true) {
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

        $related['flows'] = in_array($type, ['application', 'service', 'module', 'database'], true)
            ? $this->flowsOf($type, $id)
            : [];

        return $related;
    }

    /**
     * Visible flows the object is the source or the destination of, each with the object at its
     * other end (the object itself for a flow that loops on it). A flow whose other end is not
     * visible is left out: it could not be drawn.
     *
     * @return list<array{flow: array{type: string, id: int}, peer: array{type: string, id: int}}>
     */
    private function flowsOf(string $type, int $id): array
    {
        $flows = Cartographer::scopedQuery(ApplicationFlow::query())
            ->where(fn ($query) => $query->where($type.'_source_id', $id)->orWhere($type.'_dest_id', $id))
            ->get();

        $result = [];

        foreach ($flows as $flow) {
            $source = $this->flowEnd($flow, 'source');
            $dest = $this->flowEnd($flow, 'dest');

            if ($source === null || $dest === null) {
                continue;
            }

            $peer = $source === ['type' => $type, 'id' => $id] ? $dest : $source;

            if (! $this->isVisible($peer)) {
                continue;
            }

            $result[] = ['flow' => $this->item('flux', (int) $flow->id), 'peer' => $peer];
        }

        return $result;
    }

    /** @return array{type: string, id: int}|null */
    private function flowEnd(ApplicationFlow $flow, string $side): ?array
    {
        foreach (['application', 'service', 'module', 'database'] as $type) {
            $id = $flow->getAttribute($type.'_'.$side.'_id');

            if ($id) {
                return $this->item($type, (int) $id);
            }
        }

        return null;
    }

    /** @param  array{type: string, id: int}  $item */
    private function isVisible(array $item): bool
    {
        return Cartographer::scopedQueryByClass(CairnSelection::TYPES[$item['type']])->whereKey($item['id'])->exists();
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
