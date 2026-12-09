<?php

// Owner / responsible entities in the web UI: create, edit and show pages of every object
// carrying owner_id / responsible_id, and the "owned / administered objects" sections of the
// entity page.

use App\Models\Application;
use App\Models\ApplicationBlock;
use App\Models\Bay;
use App\Models\Building;
use App\Models\Cluster;
use App\Models\Database;
use App\Models\Entity;
use App\Models\Lan;
use App\Models\LogicalServer;
use App\Models\Man;
use App\Models\Network;
use App\Models\Peripheral;
use App\Models\Phone;
use App\Models\PhysicalLink;
use App\Models\PhysicalRouter;
use App\Models\PhysicalSecurityDevice;
use App\Models\PhysicalServer;
use App\Models\PhysicalSwitch;
use App\Models\Site;
use App\Models\StorageDevice;
use App\Models\Subnetwork;
use App\Models\User;
use App\Models\Vlan;
use App\Models\Wan;
use App\Models\WifiTerminal;
use App\Models\Workstation;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        PermissionsTableSeeder::class,
        RolesTableSeeder::class,
        PermissionRoleTableSeeder::class,
        UsersTableSeeder::class,
        RoleUserTableSeeder::class,
    ]);
    $this->actingAs(User::query()->where('login', 'admin@admin.com')->first());

    $this->owner = Entity::factory()->create(['name' => 'Owner-Entity-X']);
    $this->responsible = Entity::factory()->create(['name' => 'Responsible-Entity-Y']);
});

dataset('owned models', [
    'sites' => ['sites', Site::class],
    'buildings' => ['buildings', Building::class],
    'bays' => ['bays', Bay::class],
    'physical-servers' => ['physical-servers', PhysicalServer::class],
    'physical-switches' => ['physical-switches', PhysicalSwitch::class],
    'physical-routers' => ['physical-routers', PhysicalRouter::class],
    'physical-security-devices' => ['physical-security-devices', PhysicalSecurityDevice::class],
    'storage-devices' => ['storage-devices', StorageDevice::class],
    'wifi-terminals' => ['wifi-terminals', WifiTerminal::class],
    'peripherals' => ['peripherals', Peripheral::class],
    'phones' => ['phones', Phone::class],
    'workstations' => ['workstations', Workstation::class],
    'physical-links' => ['physical-links', PhysicalLink::class],
    'clusters' => ['clusters', Cluster::class],
    'logical-servers' => ['logical-servers', LogicalServer::class],
    'subnetworks' => ['subnetworks', Subnetwork::class],
    'vlans' => ['vlans', Vlan::class],
    'networks' => ['networks', Network::class],
    'wans' => ['wans', Wan::class],
    'mans' => ['mans', Man::class],
    'lans' => ['lans', Lan::class],
    'applications' => ['applications', Application::class],
    'databases' => ['databases', Database::class],
    'application-blocks' => ['application-blocks', ApplicationBlock::class],
]);

function ownedObject(string $modelClass, array $attributes): object
{
    if ($modelClass === PhysicalLink::class) {
        $attributes += [
            'physical_server_src_id' => PhysicalServer::factory()->create()->id,
            'physical_server_dest_id' => PhysicalServer::factory()->create()->id,
        ];
    }

    return $modelClass::factory()->create($attributes);
}

test('the create form offers owner and responsible entities', function (string $route) {
    $this->get(route("admin.{$route}.create"))
        ->assertOk()
        ->assertSee('name="owner_id"', false)
        ->assertSee('name="responsible_id"', false)
        ->assertSee('Owner-Entity-X')
        ->assertDontSee('name="responsible"', false)
        ->assertDontSee('name="entity_resp_id"', false);
})->with('owned models');

test('the edit form selects the current owner and responsible', function (string $route, string $modelClass) {
    $object = ownedObject($modelClass, ['owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $this->get(route("admin.{$route}.edit", $object->id))
        ->assertOk()
        ->assertSee('<option value="'.$this->owner->id.'" selected>Owner-Entity-X</option>', false)
        ->assertSee('<option value="'.$this->responsible->id.'" selected>Responsible-Entity-Y</option>', false);
})->with('owned models');

test('the show page links the owner and responsible entities', function (string $route, string $modelClass) {
    $object = ownedObject($modelClass, ['owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $this->get(route("admin.{$route}.show", $object->id))
        ->assertOk()
        ->assertSee(route('admin.entities.show', $this->owner->id), false)
        ->assertSee('Owner-Entity-X')
        ->assertSee(route('admin.entities.show', $this->responsible->id), false)
        ->assertSee('Responsible-Entity-Y');
})->with('owned models');

test('the index page shows the responsible entity', function (string $route, string $modelClass) {
    ownedObject($modelClass, ['owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $this->get(route("admin.{$route}.index"))
        ->assertOk()
        ->assertSee('Responsible-Entity-Y');
})->with([
    'physical-servers' => ['physical-servers', PhysicalServer::class],
    'peripherals' => ['peripherals', Peripheral::class],
    'subnetworks' => ['subnetworks', Subnetwork::class],
    'networks' => ['networks', Network::class],
    'applications' => ['applications', Application::class],
    'databases' => ['databases', Database::class],
    'application-blocks' => ['application-blocks', ApplicationBlock::class],
]);

test('storing a site from the web form saves owner and responsible', function () {
    $this->post(route('admin.sites.store'), [
        'name' => 'Site with owner',
        'owner_id' => $this->owner->id,
        'responsible_id' => $this->responsible->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('sites', [
        'name' => 'Site with owner',
        'owner_id' => $this->owner->id,
        'responsible_id' => $this->responsible->id,
    ]);
});

test('updating an application keeps the deprecated responsible text untouched', function () {
    $application = Application::factory()->create();
    DB::table('applications')->where('id', $application->id)->update(['responsible' => 'Alice, Bob']);

    $this->put(route('admin.applications.update', $application), [
        'name' => $application->name,
        'responsible_id' => $this->responsible->id,
    ])->assertRedirect();

    $row = DB::table('applications')->where('id', $application->id)->first();
    expect($row->responsible_id)->toBe($this->responsible->id)
        ->and($row->responsible)->toBe('Alice, Bob');
});

test('the entity page lists owned and administered objects grouped by type', function () {
    Site::factory()->create(['name' => 'Owned-Site-1', 'owner_id' => $this->owner->id]);
    Workstation::factory()->create(['name' => 'Owned-WS-1', 'owner_id' => $this->owner->id]);
    Application::factory()->create(['name' => 'Administered-App-1', 'responsible_id' => $this->owner->id]);

    $this->get(route('admin.entities.show', $this->owner->id))
        ->assertOk()
        ->assertSeeInOrder([trans('cruds.ownership.owned_objects'), 'Owned-Site-1', 'Owned-WS-1', trans('cruds.ownership.administered_objects'), 'Administered-App-1']);
});

test('the entity form assigns responsible applications and databases', function () {
    $application = Application::factory()->create(['responsible_id' => null]);
    $database = Database::factory()->create(['responsible_id' => null]);

    $this->put(route('admin.entities.update', $this->owner), [
        'name' => $this->owner->name,
        'responsibleApplications' => [$application->id],
        'responsibleDatabases' => [$database->id],
    ])->assertRedirect();

    expect($application->fresh()->responsible_id)->toBe($this->owner->id)
        ->and($database->fresh()->responsible_id)->toBe($this->owner->id);
});

test('physical infrastructure lists offer owner and responsible columns, hidden by default', function (string $route, string $modelClass) {
    ownedObject($modelClass, ['owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $html = $this->get(route("admin.{$route}.index"))
        ->assertOk()
        ->assertSee('data-column="owner"', false)
        ->assertSee('data-column="responsible_entity"', false)
        ->assertSee('Owner-Entity-X')
        ->assertSee('Responsible-Entity-Y')
        ->getContent();

    // Same number of header cells and body cells, otherwise DataTables misaligns the columns.
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);
    $headers = $xpath->query('//table[@id="dataTable"]/thead/tr/th')->length;
    $cells = $xpath->query('//table[@id="dataTable"]/tbody/tr[1]/td')->length;
    expect($headers)->toBeGreaterThan(4)
        ->and($cells)->toBe($headers);

    // Both columns are hidden by default (DataTables hiddenColumns).
    expect($html)->toContain('table.column(\'[data-column="owner"]\').visible(false)');
})->with([
    'sites' => ['sites', Site::class],
    'buildings' => ['buildings', Building::class],
    'bays' => ['bays', Bay::class],
    'physical-servers' => ['physical-servers', PhysicalServer::class],
    'workstations' => ['workstations', Workstation::class],
    'storage-devices' => ['storage-devices', StorageDevice::class],
    'peripherals' => ['peripherals', Peripheral::class],
    'phones' => ['phones', Phone::class],
    'physical-switches' => ['physical-switches', PhysicalSwitch::class],
    'physical-routers' => ['physical-routers', PhysicalRouter::class],
    'wifi-terminals' => ['wifi-terminals', WifiTerminal::class],
    'physical-security-devices' => ['physical-security-devices', PhysicalSecurityDevice::class],
    'physical-links' => ['physical-links', PhysicalLink::class],
    'wans' => ['wans', Wan::class],
    'mans' => ['mans', Man::class],
    'lans' => ['lans', Lan::class],
]);

test('logical infrastructure, application and database lists offer owner and responsible columns, hidden by default', function (string $route, string $modelClass) {
    ownedObject($modelClass, ['owner_id' => $this->owner->id, 'responsible_id' => $this->responsible->id]);

    $html = $this->get(route("admin.{$route}.index"))
        ->assertOk()
        ->assertSee('data-column="owner"', false)
        ->assertSee('data-column="responsible_entity"', false)
        ->assertSee('Owner-Entity-X')
        ->assertSee('Responsible-Entity-Y')
        ->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);
    $headers = $xpath->query('//table[@id="dataTable"]/thead/tr/th')->length;
    $cells = $xpath->query('//table[@id="dataTable"]/tbody/tr[1]/td')->length;
    expect($headers)->toBeGreaterThan(4)
        ->and($cells)->toBe($headers);

    expect($html)->toContain('table.column(\'[data-column="owner"]\').visible(false)')
        ->and($html)->toContain('table.column(\'[data-column="responsible_entity"]\').visible(false)');
})->with([
    'clusters' => ['clusters', Cluster::class],
    'logical-servers' => ['logical-servers', LogicalServer::class],
    'subnetworks' => ['subnetworks', Subnetwork::class],
    'vlans' => ['vlans', Vlan::class],
    'networks' => ['networks', Network::class],
    'applications' => ['applications', Application::class],
    'databases' => ['databases', Database::class],
]);
