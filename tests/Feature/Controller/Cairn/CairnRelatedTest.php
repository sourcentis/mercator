<?php

use App\Models\Application;
use App\Models\ApplicationFlow;
use App\Models\ApplicationModule;
use App\Models\ApplicationService;
use App\Models\Cartographer;
use App\Models\Database;
use App\Models\Entity;
use App\Models\Perimeter;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PerimeterSettings;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed([
        PermissionsTableSeeder::class,
        RolesTableSeeder::class,
        PermissionRoleTableSeeder::class,
        UsersTableSeeder::class,
        RoleUserTableSeeder::class,
    ]);

    $this->actingAs(User::query()->where('login', 'admin@admin.com')->first());
});

/** Calls the related endpoint and returns "type#id text" lines, in response order. */
function cairnRelated(string $type, int $id): array
{
    return collect(test()->getJson(route('admin.cairn.related', ['type' => $type, 'id' => $id]))->assertOk()->json())
        ->map(fn (array $item) => $item['type'].'#'.$item['id'].' '.$item['text'])
        ->all();
}

test('an entity brings its parent then its children, sorted by name', function () {
    $parent = Entity::factory()->create(['name' => 'Head Office']);
    $entity = Entity::factory()->create(['name' => 'Division', 'parent_entity_id' => $parent->id]);
    $childB = Entity::factory()->create(['name' => 'Team B', 'parent_entity_id' => $entity->id]);
    $childA = Entity::factory()->create(['name' => 'Team A', 'parent_entity_id' => $entity->id]);

    expect(cairnRelated('entity', $entity->id))->toBe([
        'entity#'.$parent->id.' Head Office',
        'entity#'.$childA->id.' Team A',
        'entity#'.$childB->id.' Team B',
    ]);
});

test('an application brings its services and databases', function () {
    $app = Application::factory()->create(['name' => 'Payroll']);
    $service = ApplicationService::factory()->create(['name' => 'Payroll API']);
    $database = Database::factory()->create(['name' => 'Payroll DB']);
    $app->services()->attach($service->id);
    $app->databases()->attach($database->id);

    expect(cairnRelated('application', $app->id))->toBe([
        'service#'.$service->id.' Payroll API',
        'database#'.$database->id.' Payroll DB',
    ]);
});

test('a service brings its applications then its modules', function () {
    $app = Application::factory()->create(['name' => 'Payroll']);
    $service = ApplicationService::factory()->create(['name' => 'Payroll API']);
    $module = ApplicationModule::factory()->create(['name' => 'Payslips']);
    $app->services()->attach($service->id);
    $service->modules()->attach($module->id);

    expect(cairnRelated('service', $service->id))->toBe([
        'application#'.$app->id.' Payroll',
        'module#'.$module->id.' Payslips',
    ]);
});

test('a module brings its services and a database its applications', function () {
    $app = Application::factory()->create(['name' => 'Payroll']);
    $service = ApplicationService::factory()->create(['name' => 'Payroll API']);
    $module = ApplicationModule::factory()->create(['name' => 'Payslips']);
    $database = Database::factory()->create(['name' => 'Payroll DB']);
    $service->modules()->attach($module->id);
    $app->databases()->attach($database->id);

    expect(cairnRelated('module', $module->id))->toBe(['service#'.$service->id.' Payroll API'])
        ->and(cairnRelated('database', $database->id))->toBe(['application#'.$app->id.' Payroll']);
});

test('a flow brings its source and destination', function () {
    $app = Application::factory()->create(['name' => 'Payroll']);
    $database = Database::factory()->create(['name' => 'Payroll DB']);
    $flow = ApplicationFlow::factory()->create([
        'application_source_id' => $app->id,
        'service_source_id' => null,
        'module_source_id' => null,
        'database_source_id' => null,
        'application_dest_id' => null,
        'service_dest_id' => null,
        'module_dest_id' => null,
        'database_dest_id' => $database->id,
    ]);

    expect(cairnRelated('flux', $flow->id))->toBe([
        'application#'.$app->id.' Payroll',
        'database#'.$database->id.' Payroll DB',
    ]);
});

/** Flow between two objects, given as [type, id] pairs; every other end column is null. */
function cairnFlowBetween(array $source, array $dest, string $name): ApplicationFlow
{
    $columns = [];
    foreach (['source' => $source, 'dest' => $dest] as $side => [$type, $id]) {
        foreach (['application', 'service', 'module', 'database'] as $column) {
            $columns[$column.'_'.$side.'_id'] = $column === $type ? $id : null;
        }
    }

    return ApplicationFlow::factory()->create($columns + ['name' => $name]);
}

test('an application brings its flows, each followed by the object at its other end', function () {
    $app = Application::factory()->create(['name' => 'Payroll']);
    $accounting = Application::factory()->create(['name' => 'Accounting']);
    $bank = Database::factory()->create(['name' => 'Bank DB']);
    $out = cairnFlowBetween(['application', $app->id], ['application', $accounting->id], 'Entries');
    $in = cairnFlowBetween(['database', $bank->id], ['application', $app->id], 'Balances');
    cairnFlowBetween(['application', $accounting->id], ['database', $bank->id], 'Unrelated');

    expect(cairnRelated('application', $app->id))->toBe([
        'flux#'.$in->id.' Balances',
        'database#'.$bank->id.' Bank DB',
        'flux#'.$out->id.' Entries',
        'application#'.$accounting->id.' Accounting',
    ]);
});

test('a service brings its flows after its parents and children', function () {
    $app = Application::factory()->create(['name' => 'Payroll']);
    $service = ApplicationService::factory()->create(['name' => 'Payroll API']);
    $module = ApplicationModule::factory()->create(['name' => 'Payslips']);
    $app->services()->attach($service->id);
    $flow = cairnFlowBetween(['service', $service->id], ['module', $module->id], 'Print');

    expect(cairnRelated('service', $service->id))->toBe([
        'application#'.$app->id.' Payroll',
        'flux#'.$flow->id.' Print',
        'module#'.$module->id.' Payslips',
    ]);
});

test('an entity brings no flow', function () {
    $entity = Entity::factory()->create(['name' => 'Division']);

    expect(cairnRelated('entity', $entity->id))->toBe([]);
});

test('an unknown type, a missing object or a deleted relative returns nothing of them', function () {
    $app = Application::factory()->create();
    $service = ApplicationService::factory()->create(['name' => 'Gone Service']);
    $app->services()->attach($service->id);
    $service->delete();

    expect(cairnRelated('unknown', $app->id))->toBe([])
        ->and(cairnRelated('application', 999999))->toBe([])
        ->and(cairnRelated('application', $app->id))->toBe([]);
});

test('relatives of another perimeter are never named, nor those of a hidden object', function () {
    foreach (['roleIdsCache', 'dbPermissionsCache', 'cartographerCache'] as $cache) {
        (new ReflectionProperty(Cartographer::class, $cache))->setValue(null, []);
    }

    $p2 = Perimeter::factory()->create();
    $app = Application::factory()->create(['name' => 'Visible App']);
    $foreignDb = Database::factory()->create(['name' => 'Foreign DB']);
    $foreignApp = Application::factory()->create(['name' => 'Foreign App']);
    $visibleDb = Database::factory()->create(['name' => 'Visible DB']);
    $app->databases()->attach($foreignDb->id);
    cairnFlowBetween(['application', $app->id], ['application', $foreignApp->id], 'Foreign Flow');
    $foreignApp->databases()->attach($visibleDb->id);
    DB::table('databases')->where('id', $foreignDb->id)->update(['perimeter_id' => $p2->id]);
    DB::table('applications')->where('id', $foreignApp->id)->update(['perimeter_id' => $p2->id]);

    $role = Role::factory()->create(['title' => 'Cairn-'.uniqid(), 'perimeter_id' => Perimeter::DEFAULT_ID]);
    $role->permissions()->sync(Permission::query()->whereIn('title', ['graph_access', 'application_access', 'database_access'])->pluck('id')->all());
    $user = User::factory()->create();
    $user->roles()->attach($role->id);
    PerimeterSettings::setEnabled(true);
    $this->actingAs($user);

    expect(cairnRelated('application', $app->id))->toBe([])
        ->and(cairnRelated('application', $foreignApp->id))->toBe([]);

    $this->getJson(route('admin.cairn.related', ['type' => 'application', 'id' => $app->id]))
        ->assertDontSee('Foreign DB')
        ->assertDontSee('Foreign App')
        ->assertDontSee('Foreign Flow');
});

test('the related endpoint is forbidden without graph_access', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(route('admin.cairn.related', ['type' => 'application', 'id' => 1]))
        ->assertForbidden();
});
