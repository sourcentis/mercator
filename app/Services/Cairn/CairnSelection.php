<?php

namespace App\Services\Cairn;

use App\Models\Application;
use App\Models\ApplicationFlow;
use App\Models\ApplicationModule;
use App\Models\ApplicationService;
use App\Models\Database;
use App\Models\Entity;

/**
 * Selection of Mercator objects a Cairn diagram (application view) is built from, as stored in
 * `graphs.content` for class 3 graphs:
 *
 *     {"version":1,"view":"application","selection":[{"type":"application","id":12}]}
 *
 * Only `type` and `id` are kept: labels are resolved at display time (CairnSelectionResolver),
 * so a renamed object is never frozen and the name of an object that became invisible never leaks.
 */
final class CairnSelection
{
    public const VERSION = 1;

    public const VIEW = 'application';

    // Kept low on purpose: Cairn lays the diagram out in the browser, and a few hundred
    // objects take minutes to render.
    public const MAX_ITEMS = 50;

    /** @var array<string, class-string> */
    public const TYPES = [
        'entity' => Entity::class,
        'application' => Application::class,
        'service' => ApplicationService::class,
        'module' => ApplicationModule::class,
        'database' => Database::class,
        'flux' => ApplicationFlow::class,
    ];

    /**
     * @param  list<array{type: string, id: int}>  $items
     */
    private function __construct(private readonly array $items) {}

    /**
     * Keeps only known types and positive integer ids, drops duplicates (type#id), keeps order.
     *
     * @param  array<mixed>  $items
     */
    public static function fromArray(array $items): self
    {
        $seen = [];
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $type = $item['type'] ?? null;
            $id = $item['id'] ?? null;

            if (! is_string($type) || ! array_key_exists($type, self::TYPES)) {
                continue;
            }

            if (is_string($id) && ctype_digit($id)) {
                $id = (int) $id;
            }

            if (! is_int($id) || $id <= 0) {
                continue;
            }

            $key = $type.'#'.$id;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $normalized[] = ['type' => $type, 'id' => $id];
        }

        return new self($normalized);
    }

    /**
     * Decodes `graphs.content`. Never throws: invalid JSON, another version or another view
     * give an empty selection.
     */
    public static function fromContent(?string $json): self
    {
        if ($json === null || $json === '') {
            return new self([]);
        }

        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new self([]);
        }

        if (! is_array($data)
            || ($data['version'] ?? null) !== self::VERSION
            || ($data['view'] ?? null) !== self::VIEW
            || ! is_array($data['selection'] ?? null)) {
            return new self([]);
        }

        return self::fromArray($data['selection']);
    }

    public function toContent(): string
    {
        return json_encode([
            'version' => self::VERSION,
            'view' => self::VIEW,
            'selection' => $this->items,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<array{type: string, id: int}>
     */
    public function items(): array
    {
        return $this->items;
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
