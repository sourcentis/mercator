<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Review of the migration of the free-text "responsible" columns to entities
 * (migration 2026_12_08_000001_migrate_responsible_text_to_entities).
 *
 * Lists, for each migrated column, the text values that do not match the referenced entity
 * (not migrated, or a pre-existing responsible entity kept on applications / databases), then
 * the entities created automatically by the migration, those created from
 * applications.responsible (often person names) being listed apart.
 */
class CheckResponsibleMigration extends Command
{
    /** Must match the migration's ENTITY_DESCRIPTION. */
    public const ENTITY_DESCRIPTION = 'Créée automatiquement lors de la migration du champ responsable';

    /** [table, deprecated text column, entity column] — same list as the migration. */
    public const MAPPINGS = [
        ['physical_servers', 'responsible', 'responsible_id'],
        ['peripherals', 'responsible', 'responsible_id'],
        ['subnetworks', 'responsible_exp', 'responsible_id'],
        ['networks', 'responsible', 'owner_id'],
        ['networks', 'responsible_sec', 'responsible_id'],
        ['applications', 'responsible', 'responsible_id'],
        ['databases', 'responsible', 'responsible_id'],
        ['application_blocks', 'responsible', 'responsible_id'],
    ];

    protected $signature = 'mercator:check-responsible-migration
                            {--all : Also list the rows whose text matches the referenced entity}';

    protected $description = 'List the remaining "responsible" text values and the entities created automatically by their migration';

    public function handle(): int
    {
        $this->info('Text values (deprecated columns, read-only)');

        $summary = [];
        $details = [];
        foreach (self::MAPPINGS as [$table, $textColumn, $entityColumn]) {
            if (! Schema::hasColumn($table, $textColumn) || ! Schema::hasColumn($table, $entityColumn)) {
                $summary[] = ["{$table}.{$textColumn}", $entityColumn, '-', '-', '-', '-'];

                continue;
            }

            $counts = ['matching' => 0, 'different' => 0, 'missing' => 0];
            $rows = DB::table($table)
                ->leftJoin('entities', 'entities.id', '=', "{$table}.{$entityColumn}")
                ->whereNotNull("{$table}.{$textColumn}")
                ->where("{$table}.{$textColumn}", '<>', '')
                ->whereNull("{$table}.deleted_at")
                ->orderBy("{$table}.id")
                ->get(["{$table}.id", "{$table}.name", "{$table}.{$textColumn} as text", 'entities.name as entity']);

            foreach ($rows as $row) {
                $first = self::firstValue($row->text);
                if ($row->entity === null) {
                    $status = 'missing';
                } elseif ($first !== null && mb_strtolower($first) === mb_strtolower(trim($row->entity))) {
                    $status = 'matching';
                } else {
                    $status = 'different';
                }
                $counts[$status]++;

                if ($status !== 'matching' || $this->option('all')) {
                    $details[] = ["{$table}.{$textColumn}", $row->id, $row->name, $row->text, $row->entity ?? '', $status];
                }
            }

            $summary[] = ["{$table}.{$textColumn}", $entityColumn, $rows->count(), $counts['matching'], $counts['different'], $counts['missing']];
        }

        $this->table(['Text column', 'Entity column', 'Rows with text', 'Matching', 'Different entity', 'No entity'], $summary);

        if ($details !== []) {
            $this->table(['Column', 'Id', 'Name', 'Text value', 'Entity', 'Status'], $details);
        }

        $created = DB::table('entities')
            ->where('description', self::ENTITY_DESCRIPTION)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'perimeter_id']);

        $this->newLine();
        $this->info("Entities created automatically by the migration: {$created->count()}");
        if ($created->isNotEmpty()) {
            $this->table(['Id', 'Name', 'Perimeter'], $created->map(fn ($e) => [$e->id, $e->name, $e->perimeter_id])->all());
        }

        $fromApplications = $created->isEmpty() || ! Schema::hasColumn('applications', 'responsible_id')
            ? collect()
            : $created->whereIn('id', DB::table('applications')
                ->whereIn('responsible_id', $created->pluck('id'))
                ->distinct()
                ->pluck('responsible_id')
                ->all());

        $this->newLine();
        $this->info("Of which referenced by applications (applications.responsible often holds person names, review them): {$fromApplications->count()}");
        if ($fromApplications->isNotEmpty()) {
            $this->table(['Id', 'Name', 'Perimeter'], $fromApplications->map(fn ($e) => [$e->id, $e->name, $e->perimeter_id])->values()->all());
        }

        return self::SUCCESS;
    }

    private static function firstValue(?string $text): ?string
    {
        foreach (preg_split('/[,;]/', (string) $text) as $value) {
            if (trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }
}
