<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // default seeder
        $this->call([
            PerimetersTableSeeder::class,
            PermissionsTableSeeder::class,
            RolesTableSeeder::class,
            PermissionRoleTableSeeder::class,
            UsersTableSeeder::class,
            RoleUserTableSeeder::class,
        ]);
        // Test data seeder
        if (env('USE_DEMO_DATA', false)) { // @phpstan-ignore-line
            // Entities first: application blocks and peripherals reference them (responsible_id)
            $this->call(DemoEntitiesTableSeeder::class);
            $this->call(DemoApplicationBlocksTableSeeder::class);
            $this->call(DemoOperationsTableSeeder::class);
            $this->call(DemoActorsTableSeeder::class);
            $this->call(DemoActorOperationTableSeeder::class);
            $this->call(DemoZoneAdminsTableSeeder::class);
            $this->call(DemoAnnuairesTableSeeder::class);
            $this->call(DemoApplicationServicesTableSeeder::class);
            $this->call(DemoApplicationModulesTableSeeder::class);
            $this->call(DemoAuditLogsTableSeeder::class);
            $this->call(DemoSitesTableSeeder::class);
            $this->call(DemoBuildingsTableSeeder::class);
            $this->call(DemoBaysTableSeeder::class);
            $this->call(DemoDhcpServersTableSeeder::class);
            $this->call(DemoApplicationFlowsTableSeeder::class);
            $this->call(DemoForestAdsTableSeeder::class);
            $this->call(DemoLansTableSeeder::class);
            $this->call(DemoGatewaysTableSeeder::class);
            $this->call(DemoMansTableSeeder::class);
            $this->call(DemoMediaTableSeeder::class);
            $this->call(DemoLogicalServersTableSeeder::class);
            $this->call(DemoNetworkSwitchesTableSeeder::class);
            $this->call(DemoPeripheralsTableSeeder::class);
            $this->call(DemoNetworksTableSeeder::class);
            $this->call(DemoPhysicalSecurityDevicesTableSeeder::class);
            $this->call(DemoRoutersTableSeeder::class);
            $this->call(DemoRelationsTableSeeder::class);
            $this->call(DemoTasksTableSeeder::class);
            $this->call(DemoVlansTableSeeder::class);
            $this->call(DemoWansTableSeeder::class);
            $this->call(DemoMacroProcessusesTableSeeder::class);
            $this->call(DemoProcessesTableSeeder::class);
            $this->call(DemoCertificatesTableSeeder::class);
            $this->call(DemoApplicationsTableSeeder::class);
            $this->call(DemoInformationTableSeeder::class);
            $this->call(DemoDatabasesTableSeeder::class);
            $this->call(DemoSubnetworksTableSeeder::class);
            $this->call(DemoDnsserversTableSeeder::class);
            $this->call(DemoExternalConnectedEntitiesTableSeeder::class);
            $this->call(DemoWorkstationsTableSeeder::class);
            $this->call(DemoActivitiesTableSeeder::class);
            $this->call(DemoPhysicalServersTableSeeder::class);
            $this->call(DemoStorageDevicesTableSeeder::class);
            $this->call(DemoDataProcessingTableSeeder::class);
            $this->call(DemoSecurityControlsTableSeeder::class);
            $this->call(DemoPhysicalSwitchesTableSeeder::class);
            $this->call(DemoPhysicalRoutersTableSeeder::class);
            $this->call(DemoWifiTerminalsTableSeeder::class);
            $this->call(DemoPhonesTableSeeder::class);
            $this->call(DemoSecurityDevicesTableSeeder::class);
            $this->call(DemoPhysicalLinksTableSeeder::class);
            $this->call(DemoApplicationModuleApplicationServiceTableSeeder::class);
            $this->call(DemoApplicationServiceApplicationTableSeeder::class);
            $this->call(DemoBayWifiTerminalTableSeeder::class);
            $this->call(DemoDatabaseInformationTableSeeder::class);
            $this->call(DemoDatabaseApplicationTableSeeder::class);
            $this->call(DemoEntityApplicationTableSeeder::class);
            $this->call(DemoDomainsTableSeeder::class);
            $this->call(DemoEntityProcessTableSeeder::class);
            $this->call(DemoInformationProcessTableSeeder::class);
            $this->call(DemoLanWanTableSeeder::class);
            $this->call(DemoLogicalServerPhysicalServerTableSeeder::class);
            $this->call(DemoApplicationProcessTableSeeder::class);
            $this->call(DemoManWanTableSeeder::class);
            $this->call(DemoOperationTaskTableSeeder::class);
            $this->call(DemoPhysicalRouterVlanTableSeeder::class);
            $this->call(DemoActivityOperationTableSeeder::class);
            $this->call(DemoDatabaseEntityTableSeeder::class);
            $this->call(DemoDomainForestAdTableSeeder::class);
            $this->call(DemoLanManTableSeeder::class);
            $this->call(DemoLogicalServerApplicationTableSeeder::class);
            $this->call(DemoCertificateApplicationTableSeeder::class);
            $this->call(DemoCertificateLogicalServerTableSeeder::class);
            $this->call(DemoApplicationEventsTableSeeder::class);
            $this->call(DemoApplicationWorkstationTableSeeder::class);
            $this->call(DemoDatabaseLogicalServerTableSeeder::class);
            $this->call(DemoActivityProcessTableSeeder::class);
            $this->call(DemoActivityDocumentTableSeeder::class);
            $this->call(DemoDocumentsTableSeeder::class);
            $this->call(DemoEntityDocumentTableSeeder::class);
            $this->call(DemoCpeVersionsTableSeeder::class);
            $this->call(DemoSecurityControlProcessTableSeeder::class);
            $this->call(DemoSecurityControlApplicationTableSeeder::class);
            $this->call(DemoDataProcessingInformationTableSeeder::class);
            $this->call(DemoDataProcessingApplicationTableSeeder::class);
            $this->call(DemoDataProcessingProcessTableSeeder::class);
            $this->call(DemoClustersTableSeeder::class);
        }

        $this->resetPostgresSequences();
    }

    /**
     * Les seeders insèrent des id explicites (périmètre par défaut, rôles,
     * permissions, données de démo). Sous PostgreSQL, cela ne fait pas avancer
     * la séquence associée : le nextval() suivant renverrait un id déjà pris
     * (duplicate key sur *_pkey). MySQL/MariaDB/SQLite recalent leur
     * auto-increment d'eux-mêmes, d'où la restriction à pgsql.
     */
    private function resetPostgresSequences(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = DB::select(
            "SELECT table_name FROM information_schema.columns
             WHERE table_schema = current_schema() AND column_name = 'id'
               AND data_type IN ('smallint', 'integer', 'bigint')"
        );

        foreach ($tables as $row) {
            $table = '"'.str_replace('"', '""', $row->table_name).'"';
            $sequence = DB::selectOne('SELECT pg_get_serial_sequence(?, ?) AS seq', [$table, 'id'])?->seq;
            if ($sequence === null) {
                continue;
            }
            // Table vide : prochain id = 1 ; sinon prochain id = MAX(id) + 1.
            DB::statement(
                "SELECT setval(?, COALESCE((SELECT MAX(id) FROM {$table}), 1), (SELECT MAX(id) FROM {$table}) IS NOT NULL)",
                [$sequence]
            );
        }
    }
}
