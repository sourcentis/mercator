<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cairn diagrams are now governed by the graph permissions (graph_*), like maps and
     * BPMN diagrams: the dedicated cairn_access permission and its role grants are removed.
     */
    public function up(): void
    {
        $cairnId = DB::table('permissions')->where('title', 'cairn_access')->value('id');

        if (! $cairnId) {
            return;
        }

        DB::table('permission_role')->where('permission_id', $cairnId)->delete();
        DB::table('permissions')->where('id', $cairnId)->delete();
    }

    public function down(): void
    {
        if (DB::table('permissions')->where('title', 'cairn_access')->exists()) {
            return;
        }

        $cairnId = DB::table('permissions')->insertGetId(['title' => 'cairn_access']);
        $graphId = DB::table('permissions')->where('title', 'graph_access')->value('id');

        if (! $graphId) {
            return;
        }

        DB::table('permission_role')->insert(
            DB::table('permission_role')->where('permission_id', $graphId)->pluck('role_id')
                ->map(fn ($roleId) => ['role_id' => $roleId, 'permission_id' => $cairnId])
                ->all()
        );
    }
};
