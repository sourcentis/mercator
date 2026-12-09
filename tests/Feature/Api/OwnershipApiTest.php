<?php

// owner_id / responsible_id (entities) on infrastructure objects, applications, databases and
// application blocks; renamed columns workstations.entity_id -> owner_id and
// applications/databases.entity_resp_id -> responsible_id.

use App\Models\Application;
use App\Models\Cartographer;
use App\Models\Database;
use App\Models\Entity;
use App\Models\Network;
use App\Models\Perimeter;
use App\Models\Permission;
use App\Models\PhysicalServer;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use App\Models\Workstation;
use App\Support\PerimeterSettings;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        PermissionsTableSeeder::class,
        RolesTableSeeder::class,
        PermissionRoleTableSeeder::class,
        UsersTableSeeder::class,
        RoleUserTableSeeder::class,
    ]);
    $this->user = User::query()->where('login', 'admin@admin.com')->first();
    Passport::actingAs($this->user);

    $this->owner = Entity::factory()->create(['name' => 'Owner entity']);
    $this->responsible = Entity::factory()->create(['name' => 'Responsible entity']);
});

/** endpoint => table */
dataset('ownership endpoints', [
    'sites' => ['sites', 'sites'],
    'buildings' => ['buildings', 'buildings'],
    'bays' => ['bays', 'bays'],
    'physical-servers' => ['physical-servers', 'physical_servers'],
    'physical-switches' => ['physical-switches', 'physical_switches'],
    'physical-routers' => ['physical-routers', 'physical_routers'],
    'physical-security-devices' => ['physical-security-devices', 'physical_security_devices'],
    'storage-devices' => ['storage-devices', 'storage_devices'],
    'wifi-terminals' => ['wifi-terminals', 'wifi_terminals'],
    'peripherals' => ['peripherals', 'peripherals'],
    'phones' => ['phones', 'phones'],
    'workstations' => ['workstations', 'workstations'],
    'physical-links' => ['physical-links', 'physical_links'],
    'clusters' => ['clusters', 'clusters'],
    'logical-servers' => ['logical-servers', 'logical_servers'],
    'subnetworks' => ['subnetworks', 'subnetworks'],
    'vlans' => ['vlans', 'vlans'],
    'networks' => ['networks', 'networks'],
    'wans' => ['wans', 'wans'],
    'mans' => ['mans', 'mans'],
    'lans' => ['lans', 'lans'],
    'applications' => ['applications', 'applications'],
    'databases' => ['databases', 'databases'],
    'application-blocks' => ['application-blocks', 'application_blocks'],
]);

function ownershipPayload(string $endpoint, array $extra = []): array
{
    if ($endpoint === 'physical-links') {
        $payload = [
            'physical_server_src_id' => PhysicalServer::factory()->create()->id,
            'physical_server_dest_id' => PhysicalServer::factory()->create()->id,
        ];
    } else {
        $payload = ['name' => 'Obj-'.Str::lower(Str::random(8))];
    }

    return array_merge($payload, $extra);
}

it('creates an object with owner_id and responsible_id', function (string $endpoint, string $table) {
    $response = $this->postJson("/api/{$endpoint}", ownershipPayload($endpoint, [
        'owner_id' => $this->owner->id,
        'responsible_id' => $this->responsible->id,
    ]));

    $response->assertCreated();
    $id = $response->json('id') ?? $response->json('data.id');

    $this->assertDatabaseHas($table, [
        'id' => $id,
        'owner_id' => $this->owner->id,
        'responsible_id' => $this->responsible->id,
    ]);
})->with('ownership endpoints');

it('updates owner_id and responsible_id', function (string $endpoint, string $table) {
    $id = $this->postJson("/api/{$endpoint}", ownershipPayload($endpoint))->assertCreated()->json('id');

    $this->putJson("/api/{$endpoint}/{$id}", ownershipPayload($endpoint, [
        'owner_id' => $this->responsible->id,
        'responsible_id' => $this->owner->id,
    ]))->assertOk();

    $this->assertDatabaseHas($table, [
        'id' => $id,
        'owner_id' => $this->responsible->id,
        'responsible_id' => $this->owner->id,
    ]);
})->with('ownership endpoints');

it('rejects an unknown entity', function (string $endpoint) {
    $this->postJson("/api/{$endpoint}", ownershipPayload($endpoint, ['owner_id' => 999999]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['owner_id']);

    $this->postJson("/api/{$endpoint}", ownershipPayload($endpoint, ['responsible_id' => 999999]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['responsible_id']);
})->with('ownership endpoints');

it('rejects a deleted entity', function () {
    $this->owner->delete();

    $this->postJson('/api/sites', ownershipPayload('sites', ['owner_id' => $this->owner->id]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['owner_id']);
});

it('filters on owner_id and responsible_id', function () {
    Site::factory()->create(['name' => 'Owned site', 'owner_id' => $this->owner->id]);
    Site::factory()->create(['name' => 'Administered site', 'responsible_id' => $this->responsible->id]);
    Site::factory()->create(['name' => 'Other site']);

    $data = $this->getJson("/api/sites?filter[owner_id]={$this->owner->id}")->assertOk()->json();
    $data = $data['data'] ?? $data;
    expect(collect($data)->pluck('name')->all())->toBe(['Owned site']);

    $data = $this->getJson("/api/sites?filter[responsible_id]={$this->responsible->id}")->assertOk()->json();
    $data = $data['data'] ?? $data;
    expect(collect($data)->pluck('name')->all())->toBe(['Administered site']);
});

it('includes the owner and responsible entities', function () {
    $site = Site::factory()->create(['owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $data = $this->getJson('/api/sites?include=owner,responsibleEntity')->assertOk()->json();
    $data = collect($data['data'] ?? $data)->firstWhere('id', $site->id);

    expect($data['owner']['name'])->toBe('Owner entity')
        ->and($data['responsible_entity']['name'])->toBe('Responsible entity');
});

it('mass stores and mass updates owner_id and responsible_id', function () {
    $this->postJson('/api/sites/mass-store', ['items' => [
        ['name' => 'Mass site 1', 'owner_id' => $this->owner->id],
        ['name' => 'Mass site 2', 'responsible_id' => $this->responsible->id],
    ]])->assertSuccessful();

    $this->assertDatabaseHas('sites', ['name' => 'Mass site 1', 'owner_id' => $this->owner->id]);
    $this->assertDatabaseHas('sites', ['name' => 'Mass site 2', 'responsible_id' => $this->responsible->id]);

    $id = Site::query()->where('name', 'Mass site 1')->value('id');
    $this->putJson('/api/sites/mass-update', ['items' => [
        ['id' => $id, 'name' => 'Mass site 1', 'responsible_id' => $this->responsible->id],
    ]])->assertSuccessful();
    $this->assertDatabaseHas('sites', ['id' => $id, 'owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $this->postJson('/api/sites/mass-store', ['items' => [
        ['name' => 'Mass site 3', 'owner_id' => 999999],
    ]])->assertStatus(422)->assertJsonValidationErrors(['items.0.owner_id']);
});

// ============================================================
// breaking change: old names are no longer accepted
// ============================================================

it('ignores the deprecated responsible text field', function () {
    $id = $this->postJson('/api/physical-servers', [
        'name' => 'Server with text responsible',
        'responsible' => 'Ops team',
    ])->assertCreated()->json('id');

    $row = DB::table('physical_servers')->where('id', $id)->first();
    expect($row->responsible)->toBeNull()
        ->and($row->responsible_id)->toBeNull();
});

it('ignores the old entity_resp_id and entity_id names', function () {
    $appId = $this->postJson('/api/applications', [
        'name' => 'App with old name',
        'entity_resp_id' => $this->responsible->id,
    ])->assertCreated()->json('id');
    expect(Application::query()->find($appId)->responsible_id)->toBeNull();

    $dbId = $this->postJson('/api/databases', [
        'name' => 'DB with old name',
        'entity_resp_id' => $this->responsible->id,
    ])->assertCreated()->json('id');
    expect(Database::query()->find($dbId)->responsible_id)->toBeNull();

    $wsId = $this->postJson('/api/workstations', [
        'name' => 'WS with old name',
        'entity_id' => $this->owner->id,
    ])->assertCreated()->json('id');
    expect(Workstation::query()->find($wsId)->owner_id)->toBeNull();
});

// ============================================================
// perimeters: the entity must be visible to the user
// ============================================================

it('rejects an entity outside the perimeters the user can see', function () {
    foreach (['roleIdsCache', 'dbPermissionsCache', 'cartographerCache'] as $cache) {
        (new ReflectionProperty(Cartographer::class, $cache))->setValue(null, []);
    }

    $p1 = Perimeter::query()->find(Perimeter::DEFAULT_ID);
    $p2 = Perimeter::factory()->create();

    $role = Role::factory()->create(['title' => 'Network-P1', 'perimeter_id' => $p1->id]);
    $role->permissions()->sync(Permission::query()->whereIn('title', [
        'network_access', 'network_create', 'network_show', 'entity_access',
    ])->pluck('id')->all());
    $user = User::factory()->create();
    $user->roles()->sync([$role->id]);

    $entityP1 = Entity::factory()->create(['name' => 'Entity P1']);
    $entityP2 = Entity::factory()->create(['name' => 'Entity P2']);
    DB::table('entities')->where('id', $entityP1->id)->update(['perimeter_id' => $p1->id]);
    DB::table('entities')->where('id', $entityP2->id)->update(['perimeter_id' => $p2->id]);

    PerimeterSettings::setEnabled(true);
    Passport::actingAs($user);

    $this->postJson('/api/networks', ['name' => 'Net P1', 'owner_id' => $entityP1->id])
        ->assertCreated();

    $this->postJson('/api/networks', ['name' => 'Net P2', 'owner_id' => $entityP2->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['owner_id']);

    expect(Network::withoutGlobalScopes()->where('name', 'Net P2')->exists())->toBeFalse();
});
