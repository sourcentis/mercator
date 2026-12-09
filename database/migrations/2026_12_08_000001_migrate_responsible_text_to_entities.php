<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrates the free-text "responsible" columns to entity references.
     *
     * For each non-empty value: split on "," and ";", the first value becomes the referenced
     * entity (looked up by name — case and edge spaces ignored — in the object's perimeter,
     * deleted entities excluded; created otherwise), the other values are appended to the
     * object's description ("Responsables d'origine : …") so nothing is lost.
     *
     * applications / databases already had a responsible entity (entity_resp_id, renamed
     * responsible_id by the previous migration): when it is set it is kept and the text
     * values that differ from its name are appended to the description.
     *
     * Query Builder only (no Eloquent: no observers, no audit log flood). Idempotent: rows
     * whose target is already set are not re-resolved and an appended line is never
     * duplicated. The text columns are kept (read-only, deprecated) for one release.
     */
    private const MAPPINGS = [
        ['physical_servers', 'responsible', 'responsible_id'],
        ['peripherals', 'responsible', 'responsible_id'],
        ['subnetworks', 'responsible_exp', 'responsible_id'],
        ['networks', 'responsible', 'owner_id'],
        ['networks', 'responsible_sec', 'responsible_id'],
        ['applications', 'responsible', 'responsible_id'],
        ['databases', 'responsible', 'responsible_id'],
        ['application_blocks', 'responsible', 'responsible_id'],
    ];

    public const ENTITY_DESCRIPTION = 'Créée automatiquement lors de la migration du champ responsable';

    public const DESCRIPTION_PREFIX = "Responsables d'origine : ";

    /** "perimeter|normalized name" => entity id */
    private array $entities = [];

    private array $stats = [];

    public function up(): void
    {
        $this->loadEntities();

        foreach (self::MAPPINGS as [$tableName, $textColumn, $targetColumn]) {
            if (! Schema::hasColumn($tableName, $textColumn) || ! Schema::hasColumn($tableName, $targetColumn)) {
                continue;
            }
            $key = "{$tableName}.{$textColumn}";
            $this->stats[$key] = ['rows' => 0, 'found' => 0, 'created' => 0, 'kept' => 0, 'multiple' => 0];

            DB::table($tableName)
                ->select(['id', 'perimeter_id', 'description', $textColumn, $targetColumn])
                ->whereNotNull($textColumn)
                ->where($textColumn, '<>', '')
                ->chunkById(500, function ($rows) use ($tableName, $textColumn, $targetColumn, $key) {
                    foreach ($rows as $row) {
                        $this->migrateRow($tableName, $textColumn, $targetColumn, $key, $row);
                    }
                });
        }

        $this->log();
    }

    public function down(): void
    {
        foreach (self::MAPPINGS as [$tableName, $textColumn, $targetColumn]) {
            if (! Schema::hasColumn($tableName, $textColumn) || ! Schema::hasColumn($tableName, $targetColumn)) {
                continue;
            }

            DB::table($tableName)
                ->select(['id', 'description', $textColumn, $targetColumn])
                ->chunkById(500, function ($rows) use ($tableName, $textColumn, $targetColumn) {
                    foreach ($rows as $row) {
                        $update = [];

                        // applications / databases keep their entity column (renamed back to
                        // entity_resp_id): their text column, never modified by up(), is left as is.
                        if (! in_array($tableName, ['applications', 'databases'], true)
                            && $row->{$targetColumn} !== null
                            && trim((string) $row->{$textColumn}) === '') {
                            $name = DB::table('entities')->where('id', $row->{$targetColumn})->value('name');
                            if ($name !== null) {
                                $update[$textColumn] = $name;
                            }
                        }

                        $escapedPrefix = htmlspecialchars(self::DESCRIPTION_PREFIX, ENT_QUOTES);
                        if ($row->description !== null && str_contains($row->description, $escapedPrefix)) {
                            $stripped = preg_replace(
                                '/\n?<p>'.preg_quote($escapedPrefix, '/').'[^<]*<\/p>/u',
                                '',
                                $row->description
                            );
                            if ($stripped !== $row->description) {
                                $update['description'] = $stripped;
                            }
                        }

                        if ($update !== []) {
                            DB::table($tableName)->where('id', $row->id)->update($update);
                        }
                    }
                });
        }
    }

    /**
     * @return list<string> trimmed, non-empty, case-insensitively unique values, in input order
     */
    public static function splitValues(?string $text): array
    {
        $values = [];
        foreach (preg_split('/[,;]/', (string) $text) as $value) {
            $value = trim($value);
            if ($value !== '' && ! isset($values[self::normalize($value)])) {
                $values[self::normalize($value)] = $value;
            }
        }

        return array_values($values);
    }

    public static function normalize(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    private function migrateRow(string $tableName, string $textColumn, string $targetColumn, string $key, object $row): void
    {
        $values = self::splitValues($row->{$textColumn});
        if ($values === []) {
            return;
        }

        $update = [];
        $targetId = $row->{$targetColumn};

        if ($targetId === null) {
            $targetId = $this->resolveEntity((int) $row->perimeter_id, $values[0], $key);
            $update[$targetColumn] = $targetId;
            $this->stats[$key]['rows']++;
            $extras = array_slice($values, 1);
        } else {
            // Already set: a pre-existing responsible entity (applications / databases) or a
            // previous run. Keep it, preserve the text values that differ from its name.
            $this->stats[$key]['kept']++;
            $targetName = DB::table('entities')->where('id', $targetId)->value('name');
            $extras = array_values(array_filter(
                $values,
                fn (string $value) => $targetName === null || self::normalize($value) !== self::normalize($targetName)
            ));
        }

        if ($extras !== []) {
            $line = '<p>'.htmlspecialchars(self::DESCRIPTION_PREFIX.implode(', ', $extras), ENT_QUOTES).'</p>';
            $description = (string) $row->description;
            if (! str_contains($description, $line)) {
                $update['description'] = $description === '' ? $line : $description."\n".$line;
                $this->stats[$key]['multiple']++;
            }
        }

        if ($update !== []) {
            DB::table($tableName)->where('id', $row->id)->update($update);
        }
    }

    private function resolveEntity(int $perimeterId, string $name, string $key): int
    {
        $cacheKey = $perimeterId.'|'.self::normalize($name);
        if (isset($this->entities[$cacheKey])) {
            $this->stats[$key]['found']++;

            return $this->entities[$cacheKey];
        }

        $now = now();
        $id = (int) DB::table('entities')->insertGetId([
            'name' => $name,
            'perimeter_id' => $perimeterId,
            'description' => self::ENTITY_DESCRIPTION,
            'attributes' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->stats[$key]['created']++;

        return $this->entities[$cacheKey] = $id;
    }

    private function loadEntities(): void
    {
        DB::table('entities')
            ->select(['id', 'name', 'perimeter_id'])
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunkById(1000, function ($entities) {
                foreach ($entities as $entity) {
                    // First (oldest) entity wins when names collide in a perimeter.
                    $this->entities[$entity->perimeter_id.'|'.self::normalize($entity->name)] ??= (int) $entity->id;
                }
            });
    }

    private function log(): void
    {
        try {
            $logger = Log::build([
                'driver' => 'single',
                'path' => storage_path('logs/responsible-migration.log'),
            ]);
            foreach ($this->stats as $column => $stat) {
                $logger->info(sprintf(
                    '%s: %d migrated rows, %d entities found, %d entities created, %d already set, %d with extra values in description',
                    $column, $stat['rows'], $stat['found'], $stat['created'], $stat['kept'], $stat['multiple']
                ));
            }
        } catch (Throwable) {
            // Logging must never make the migration fail.
        }
    }
};
