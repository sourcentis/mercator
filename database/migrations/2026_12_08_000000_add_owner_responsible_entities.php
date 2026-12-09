<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Owner (owner_id) and responsible (responsible_id) entities on infrastructure objects,
     * applications, databases and application blocks.
     *
     * Columns that already carried this meaning are renamed (breaking API change, accepted):
     *   workstations.entity_id        -> owner_id
     *   applications.entity_resp_id   -> responsible_id
     *   databases.entity_resp_id      -> responsible_id
     *
     * The text columns (responsible, responsible_exp, responsible_sec) are migrated by the
     * next migration and kept, read-only, for one release.
     */
    public const TABLES = [
        'sites', 'buildings', 'bays',
        'physical_servers', 'physical_switches', 'physical_routers', 'physical_security_devices',
        'storage_devices', 'wifi_terminals', 'peripherals', 'phones', 'workstations', 'physical_links',
        'clusters', 'logical_servers', 'subnetworks', 'vlans', 'networks', 'wans', 'mans', 'lans',
        'applications', 'databases', 'application_blocks',
    ];

    /** table => [old column, new column] */
    private const RENAMES = [
        'workstations' => ['entity_id', 'owner_id'],
        'applications' => ['entity_resp_id', 'responsible_id'],
        'databases' => ['entity_resp_id', 'responsible_id'],
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $tableName => [$old, $new]) {
            if (Schema::hasColumn($tableName, $old) && ! Schema::hasColumn($tableName, $new)) {
                $this->renameForeignColumn($tableName, $old, $new);
            }
        }

        foreach (self::TABLES as $tableName) {
            foreach (['owner_id', 'responsible_id'] as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    continue;
                }
                Schema::table($tableName, function (Blueprint $table) use ($tableName, $column) {
                    $col = $table->unsignedInteger($column)->nullable();
                    if (Schema::hasColumn($tableName, 'description')) {
                        $col->after('description');
                    }
                    $table->index($column, "{$tableName}_{$column}_index");
                    $table->foreign($column, "{$tableName}_{$column}_fk")
                        ->references('id')->on('entities')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            foreach (['owner_id', 'responsible_id'] as $column) {
                if (! Schema::hasColumn($tableName, $column)) {
                    continue;
                }
                if (isset(self::RENAMES[$tableName]) && self::RENAMES[$tableName][1] === $column) {
                    continue;
                }
                $this->dropForeignOn($tableName, $column);
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        foreach (self::RENAMES as $tableName => [$old, $new]) {
            if (Schema::hasColumn($tableName, $new) && ! Schema::hasColumn($tableName, $old)) {
                $this->renameForeignColumn($tableName, $new, $old);
            }
        }
    }

    private function renameForeignColumn(string $tableName, string $from, string $to): void
    {
        $this->dropForeignOn($tableName, $from);
        $this->dropIndexesOn($tableName, $from);

        Schema::table($tableName, fn (Blueprint $table) => $table->renameColumn($from, $to));

        Schema::table($tableName, function (Blueprint $table) use ($tableName, $to) {
            $table->index($to, "{$tableName}_{$to}_index");
            $table->foreign($to, "{$tableName}_{$to}_fk")
                ->references('id')->on('entities')->nullOnDelete();
        });
    }

    private function dropForeignOn(string $tableName, string $column): void
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if ($foreignKey['columns'] !== [$column]) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($foreignKey, $column) {
                // SQLite foreign keys are unnamed: Laravel matches them by column.
                Schema::getConnection()->getDriverName() === 'sqlite'
                    ? $table->dropForeign([$column])
                    : $table->dropForeign($foreignKey['name']);
            });
        }
        $this->dropIndexesOn($tableName, $column);
    }

    private function dropIndexesOn(string $tableName, string $column): void
    {
        foreach (Schema::getIndexes($tableName) as $index) {
            if ($index['columns'] === [$column] && ! $index['primary'] && ! $index['unique']) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex($index['name']));
            }
        }
    }
};
