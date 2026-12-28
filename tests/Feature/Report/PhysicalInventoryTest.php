<?php

use App\Models\Bay;
use App\Models\Building;
use App\Models\Phone;
use App\Models\PhysicalServer;
use App\Models\Site;
use App\Models\StorageDevice;
use App\Models\User;
use App\Models\WifiTerminal;
use App\Models\Workstation;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Support\Collection;

beforeEach(function () {
    $this->seed([
        PermissionsTableSeeder::class,
        RolesTableSeeder::class,
        PermissionRoleTableSeeder::class,
        UsersTableSeeder::class,
        RoleUserTableSeeder::class,
    ]);
    $this->actingAs(User::query()->where('login', 'admin@admin.com')->first());

    $this->site = Site::factory()->create(['name' => 'Site A']);
    $this->building = Building::factory()->create(['name' => 'Room A', 'site_id' => $this->site->id]);
    $this->bays = collect(['Bay 1', 'Bay 2', 'Bay 3'])->map(
        fn (string $name) => Bay::factory()->create(['name' => $name, 'building_id' => $this->building->id])
    );
});

/** Rows of the CSV export, keyed by column title. */
function inventoryRows(): Collection
{
    $response = test()->get(route('admin.report.physicalInventory', ['format' => 'csv']))->assertOk();
    $path = $response->baseResponse->getFile()->getPathname();
    $lines = array_map(fn (string $line) => str_getcsv($line, escape: ''), file($path, FILE_IGNORE_NEW_LINES));
    unlink($path);
    $header = array_shift($lines);

    return collect($lines)->map(fn (array $line) => array_combine($header, $line));
}

test('the equipment of a building is listed once whatever the number of bays', function (string $model, string $category) {
    $model::factory()->create(['name' => 'In room', 'description' => 'x', 'site_id' => $this->site->id, 'building_id' => $this->building->id]);
    $model::factory()->create(['name' => 'On site', 'description' => 'x', 'site_id' => $this->site->id, 'building_id' => null]);

    $rows = inventoryRows()->where('Asset', $category);

    expect($rows->pluck('Room', 'Name')->all())->toBe(['On site' => '', 'In room' => 'Room A'])
        ->and($rows)->toHaveCount(2);
})->with([
    'workstation' => [Workstation::class, 'Workstation'],
    'phone' => [Phone::class, 'Phone'],
    'wifi terminal' => [WifiTerminal::class, 'Wifi'],
]);

test('the equipment of a bay is listed once with its bay', function () {
    PhysicalServer::factory()->create([
        'name' => 'Srv', 'description' => 'x',
        'site_id' => $this->site->id, 'building_id' => $this->building->id, 'bay_id' => $this->bays[1]->id,
    ]);

    $rows = inventoryRows()->where('Asset', 'Server');

    expect($rows->pluck('Bay', 'Name')->all())->toBe(['Srv' => 'Bay 2'])->and($rows)->toHaveCount(1);
});

test('the equipment of a bay attached directly to the site is listed once', function () {
    $bay = Bay::factory()->create(['name' => 'Site bay', 'site_id' => $this->site->id, 'building_id' => null]);
    PhysicalServer::factory()->create([
        'name' => 'Srv', 'description' => 'x',
        'site_id' => $this->site->id, 'building_id' => null, 'bay_id' => $bay->id,
    ]);
    // Must not be repeated for the bay
    Workstation::factory()->create(['name' => 'PC', 'description' => 'x', 'site_id' => $this->site->id, 'building_id' => null]);

    $rows = inventoryRows();
    $servers = $rows->where('Name', 'Srv')->values();

    expect($servers)->toHaveCount(1)
        ->and($servers[0])->toMatchArray(['Site' => 'Site A', 'Room' => '', 'Bay' => 'Site bay'])
        ->and($rows->where('Name', 'PC'))->toHaveCount(1);
});

test('the type of a storage device is exported', function () {
    StorageDevice::factory()->create([
        'name' => 'NAS-01', 'type' => 'NAS', 'description' => 'x',
        'site_id' => $this->site->id, 'building_id' => null, 'bay_id' => null,
    ]);

    expect(inventoryRows()->firstWhere('Name', 'NAS-01')['Type'])->toBe('NAS');
});
