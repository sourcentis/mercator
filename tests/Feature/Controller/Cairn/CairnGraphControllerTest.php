<?php

use App\Models\Application;
use App\Models\ApplicationFlow;
use App\Models\Cartographer;
use App\Models\Graph;
use App\Models\Perimeter;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Cairn\CairnSelection;
use App\Support\PerimeterSettings;
use App\Support\TrashMode;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** User holding exactly the given permissions, through a role of the given perimeter. */
function cairnGraphUser(array $permissions, int $perimeterId = Perimeter::DEFAULT_ID): User
{
    $role = Role::factory()->create(['title' => 'Cairn-'.uniqid(), 'perimeter_id' => $perimeterId]);
    $role->permissions()->sync(Permission::query()->whereIn('title', $permissions)->pluck('id')->all());

    $user = User::factory()->create();
    $user->roles()->attach($role->id);

    return $user;
}

/** Posted form payload: the selection travels as JSON in selection_json. */
function cairnGraphPayload(array $selection, array $fields = []): array
{
    return $fields + [
        'name' => 'Cairn diagram',
        'type' => 'Overview',
        'selection_json' => json_encode($selection),
    ];
}

beforeEach(function () {
    $this->seed([
        PermissionsTableSeeder::class,
        RolesTableSeeder::class,
        PermissionRoleTableSeeder::class,
        UsersTableSeeder::class,
        RoleUserTableSeeder::class,
    ]);

    $this->admin = User::query()->where('login', 'admin@admin.com')->first();
    $this->billingApp = Application::factory()->create(['name' => 'Cairn Billing App', 'external' => null]);
});

describe('index', function () {
    test('only lists Cairn diagrams', function () {
        $cairn = Graph::factory()->cairn()->create(['name' => 'Cairn Only Diagram']);
        $map = Graph::factory()->create(['class' => 1, 'name' => 'Some Map Graph']);
        $bpmn = Graph::factory()->create(['class' => 2, 'name' => 'Some Bpmn Graph']);

        $this->actingAs($this->admin)
            ->get(route('admin.cairn.index'))
            ->assertOk()
            ->assertSee('data-entry-id="'.$cairn->id.'"', false)
            ->assertSee(route('admin.cairn.dsl', $cairn->id), false)
            ->assertDontSee('data-entry-id="'.$map->id.'"', false)
            ->assertDontSee('data-entry-id="'.$bpmn->id.'"', false);
    });

    test('map and BPMN lists do not show Cairn diagrams', function () {
        Graph::factory()->cairn()->create(['name' => 'Cairn Hidden Elsewhere']);

        $this->actingAs($this->admin)->get(route('admin.graphs.index'))
            ->assertOk()->assertDontSee('Cairn Hidden Elsewhere');
        $this->actingAs($this->admin)->get(route('admin.bpmn.index'))
            ->assertOk()->assertDontSee('Cairn Hidden Elsewhere');
    });
});

describe('store', function () {
    test('creates a class 3 graph whose content only holds type and id', function () {
        $flow = ApplicationFlow::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.cairn.store'), cairnGraphPayload([
            ['type' => 'application', 'id' => $this->billingApp->id, 'text' => 'Injected', 'typeLabel' => 'Label'],
            ['type' => 'flux', 'id' => $flow->id],
        ], ['class' => 1]));

        $graph = Graph::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('admin.cairn.show', $graph->id));
        expect($graph->class)->toBe(Graph::CLASS_CAIRN)
            ->and($graph->name)->toBe('Cairn diagram')
            ->and($graph->type)->toBe('Overview')
            ->and($graph->content)->toBe(
                '{"version":1,"view":"application","selection":[{"type":"application","id":'.$this->billingApp->id.'},{"type":"flux","id":'.$flow->id.'}]}'
            );
    });

    test('rejects an invalid selection', function (Closure $selection, string $field) {
        $this->actingAs($this->admin)
            ->post(route('admin.cairn.store'), cairnGraphPayload($selection()))
            ->assertSessionHasErrors($field);

        expect(Graph::query()->cairn()->count())->toBe(0);
    })->with([
        'empty selection' => [fn () => [], 'selection'],
        'unknown type' => [fn () => [['type' => 'server', 'id' => 1]], 'selection.0.type'],
        'more than MAX_ITEMS' => [
            fn () => array_map(fn (int $i) => ['type' => 'application', 'id' => $i], range(1, CairnSelection::MAX_ITEMS + 1)),
            'selection',
        ],
    ]);

    test('rejects an invalid selection_json', function () {
        $this->actingAs($this->admin)
            ->post(route('admin.cairn.store'), ['name' => 'X', 'selection_json' => '{broken'])
            ->assertSessionHasErrors('selection');
    });

    test('rejects a name longer than 64 characters', function () {
        $this->actingAs($this->admin)
            ->post(route('admin.cairn.store'), cairnGraphPayload(
                [['type' => 'application', 'id' => $this->billingApp->id]],
                ['name' => str_repeat('a', 65)],
            ))
            ->assertSessionHasErrors('name');
    });
});

describe('update, clone, destroy', function () {
    test('update changes name, type and selection', function () {
        $graph = Graph::factory()->cairn([['type' => 'application', 'id' => $this->billingApp->id]])->create();
        $other = Application::factory()->create(['external' => null]);

        $this->actingAs($this->admin)
            ->put(route('admin.cairn.update', $graph->id), cairnGraphPayload(
                [['type' => 'application', 'id' => $other->id]],
                ['name' => 'Renamed', 'type' => 'New type', 'class' => 1],
            ))
            ->assertRedirect(route('admin.cairn.show', $graph->id));

        $graph->refresh();
        expect($graph->name)->toBe('Renamed')
            ->and($graph->type)->toBe('New type')
            ->and($graph->class)->toBe(Graph::CLASS_CAIRN)
            ->and(CairnSelection::fromContent($graph->content)->items())->toBe([['type' => 'application', 'id' => $other->id]]);
    });

    test('edit shows the resolved selection', function () {
        $graph = Graph::factory()->cairn([['type' => 'application', 'id' => $this->billingApp->id]])->create();

        $this->actingAs($this->admin)
            ->get(route('admin.cairn.edit', $graph->id))
            ->assertOk()
            ->assertSee('Cairn Billing App')
            ->assertSee(route('admin.cairn.update', $graph->id), false);
    });

    test('clone prefills a creation form with the source diagram', function () {
        $graph = Graph::factory()->cairn([['type' => 'application', 'id' => $this->billingApp->id]])
            ->create(['name' => 'Source Diagram', 'type' => 'Source Type']);

        $this->actingAs($this->admin)
            ->get(route('admin.cairn.clone', $graph->id))
            ->assertOk()
            ->assertSee('Source Diagram')
            ->assertSee('Cairn Billing App')
            ->assertSee(route('admin.cairn.store'), false)
            ->assertDontSee(route('admin.cairn.update', $graph->id), false);
    });

    test('destroy soft deletes the diagram', function () {
        $graph = Graph::factory()->cairn()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.cairn.destroy', $graph->id))
            ->assertRedirect(route('admin.cairn.index'));

        expect(Graph::find($graph->id))->toBeNull()
            ->and(Graph::withTrashed()->find($graph->id))->not->toBeNull();
    });

    test('massDestroy only deletes Cairn diagrams', function () {
        $cairn = Graph::factory()->cairn()->create();
        $map = Graph::factory()->create(['class' => 1]);

        $this->actingAs($this->admin)
            ->delete(route('admin.cairn.massDestroy'), ['ids' => [$cairn->id, $map->id]])
            ->assertNoContent();

        expect(Graph::find($cairn->id))->toBeNull()
            ->and(Graph::find($map->id))->not->toBeNull();
    });
});

describe('other graph classes', function () {
    test('Cairn routes answer 404 for maps and BPMN', function (int $class) {
        $graph = Graph::factory()->create(['class' => $class]);
        $this->actingAs($this->admin);

        $this->get(route('admin.cairn.show', $graph->id))->assertNotFound();
        $this->get(route('admin.cairn.edit', $graph->id))->assertNotFound();
        $this->get(route('admin.cairn.clone', $graph->id))->assertNotFound();
        $this->get(route('admin.cairn.dsl', $graph->id))->assertNotFound();
        $this->put(route('admin.cairn.update', $graph->id), cairnGraphPayload([['type' => 'application', 'id' => $this->billingApp->id]]))
            ->assertNotFound();
        $this->delete(route('admin.cairn.destroy', $graph->id))->assertNotFound();

        expect(Graph::find($graph->id)->class)->toBe($class);
    })->with([1, 2]);

    test('the map show route redirects Cairn and BPMN graphs to their own page', function () {
        $cairn = Graph::factory()->cairn()->create();
        $bpmn = Graph::factory()->create(['class' => 2]);

        $this->actingAs($this->admin)->get(route('admin.graphs.show', $cairn->id))
            ->assertRedirect(route('admin.cairn.show', $cairn->id));
        $this->actingAs($this->admin)->get(route('admin.graphs.show', $bpmn->id))
            ->assertRedirect(route('admin.bpmn.show', $bpmn->id));
    });
});

describe('permissions', function () {
    test('index, search and generate are forbidden without graph_access', function () {
        $user = cairnGraphUser(['application_access']);

        $this->actingAs($user)->get(route('admin.cairn.index'))->assertForbidden();
        $this->actingAs($user)->getJson('/admin/cairn/search?type=application&search=a')->assertForbidden();
        $this->actingAs($user)->postJson('/admin/cairn/generate', ['selection' => []])->assertForbidden();
    });

    test('the cairn_access permission no longer exists', function () {
        expect(Permission::query()->where('title', 'cairn_access')->exists())->toBeFalse();
    });

    test('the migration removes cairn_access and its role grants from an existing database', function () {
        $permission = Permission::query()->create(['title' => 'cairn_access']);
        $role = Role::query()->first();
        $role->permissions()->attach($permission->id);

        (require database_path('migrations/2026_12_13_000000_remove_cairn_access_permission.php'))->up();

        expect(Permission::query()->where('title', 'cairn_access')->exists())->toBeFalse()
            ->and(DB::table('permission_role')->where('permission_id', $permission->id)->exists())->toBeFalse()
            ->and($role->permissions()->where('title', 'graph_access')->exists())->toBeTrue();
    });

    test('create and store are forbidden without graph_create', function () {
        $user = cairnGraphUser(['graph_access']);

        $this->actingAs($user)->get(route('admin.cairn.create'))->assertForbidden();
        $this->actingAs($user)
            ->post(route('admin.cairn.store'), cairnGraphPayload([['type' => 'application', 'id' => $this->billingApp->id]]))
            ->assertForbidden();

        expect(Graph::query()->cairn()->count())->toBe(0);
    });

    test('edit and update are forbidden without graph_edit', function () {
        $graph = Graph::factory()->cairn()->create(['name' => 'Untouched']);
        $user = cairnGraphUser(['graph_access']);

        $this->actingAs($user)->get(route('admin.cairn.edit', $graph->id))->assertForbidden();
        $this->actingAs($user)
            ->put(route('admin.cairn.update', $graph->id), cairnGraphPayload([['type' => 'application', 'id' => $this->billingApp->id]]))
            ->assertForbidden();

        expect($graph->fresh()->name)->toBe('Untouched');
    });

    test('destroy and massDestroy are forbidden without graph_delete', function () {
        $graph = Graph::factory()->cairn()->create();
        $user = cairnGraphUser(['graph_access', 'graph_edit']);

        $this->actingAs($user)->delete(route('admin.cairn.destroy', $graph->id))->assertForbidden();
        $this->actingAs($user)->delete(route('admin.cairn.massDestroy'), ['ids' => [$graph->id]])->assertForbidden();

        expect(Graph::find($graph->id))->not->toBeNull();
    });

    test('a user with the graph permissions can use every screen', function () {
        $graph = Graph::factory()->cairn([['type' => 'application', 'id' => $this->billingApp->id]])->create();
        $user = cairnGraphUser(['graph_access', 'graph_create', 'graph_edit', 'graph_delete', 'application_access']);

        $this->actingAs($user)->get(route('admin.cairn.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.cairn.show', $graph->id))->assertOk();
        $this->actingAs($user)->get(route('admin.cairn.edit', $graph->id))->assertOk();
        $this->actingAs($user)->get(route('admin.cairn.dsl', $graph->id))->assertOk();
    });
});

describe('dsl', function () {
    test('returns the DSL for a valid selection, titled with the diagram name', function () {
        $graph = Graph::factory()->cairn([['type' => 'application', 'id' => $this->billingApp->id]])
            ->create(['name' => 'Billing Overview']);

        $response = $this->actingAs($this->admin)->get(route('admin.cairn.dsl', $graph->id))->assertOk();

        expect($response->json('dsl'))->toBeString()
            ->toStartWith('diagram application "Billing Overview"')
            ->toContain('Cairn Billing App')
            ->and($response->json('hidden'))->toBe(0);
    });

    test('returns empty for an empty selection', function () {
        $graph = Graph::factory()->cairn()->create();

        $this->actingAs($this->admin)->get(route('admin.cairn.dsl', $graph->id))
            ->assertOk()
            ->assertExactJson(['empty' => true, 'hidden' => 0]);
    });

    test('a deleted object is ignored and counted as hidden', function () {
        $gone = Application::factory()->create(['name' => 'Cairn Deleted App', 'external' => null]);
        $graph = Graph::factory()->cairn([
            ['type' => 'application', 'id' => $this->billingApp->id],
            ['type' => 'application', 'id' => $gone->id],
        ])->create();
        $gone->delete();

        $response = $this->actingAs($this->admin)->get(route('admin.cairn.dsl', $graph->id))->assertOk();

        expect($response->json('dsl'))->toContain('Cairn Billing App')->not->toContain('Cairn Deleted App')
            ->and($response->json('hidden'))->toBe(1);

        $this->actingAs($this->admin)->get(route('admin.cairn.show', $graph->id))
            ->assertOk()
            ->assertSee('Cairn Billing App')
            ->assertDontSee('Cairn Deleted App')
            ->assertSee(trans('cruds.cairn.hidden_objects', ['count' => 1]));
    });

    test('an object of another perimeter is ignored, never named', function () {
        foreach (['roleIdsCache', 'dbPermissionsCache', 'cartographerCache'] as $cache) {
            (new ReflectionProperty(Cartographer::class, $cache))->setValue(null, []);
        }

        $p2 = Perimeter::factory()->create();
        $foreign = Application::factory()->create(['name' => 'Cairn Foreign App', 'external' => null]);
        DB::table('applications')->where('id', $foreign->id)->update(['perimeter_id' => $p2->id]);

        $graph = Graph::factory()->cairn([
            ['type' => 'application', 'id' => $this->billingApp->id],
            ['type' => 'application', 'id' => $foreign->id],
        ])->create();

        $user = cairnGraphUser(['graph_access', 'graph_edit', 'application_access']);
        PerimeterSettings::setEnabled(true);

        $response = $this->actingAs($user)->get(route('admin.cairn.dsl', $graph->id))->assertOk();

        expect($response->json('dsl'))->toContain('Cairn Billing App')
            ->and($response->getContent())->not->toContain('Cairn Foreign App')
            ->and($response->json('hidden'))->toBe(1);

        $this->actingAs($user)->get(route('admin.cairn.show', $graph->id))
            ->assertOk()
            ->assertSee('Cairn Billing App')
            ->assertDontSee('Cairn Foreign App');

        $this->actingAs($user)->get(route('admin.cairn.edit', $graph->id))
            ->assertOk()
            ->assertDontSee('Cairn Foreign App');
    });
});

describe('trash mode', function () {
    test('the overview lists deleted Cairn diagrams in their own row', function () {
        Graph::factory()->cairn()->create()->delete();
        Graph::factory()->create(['class' => 1])->delete();

        $this->actingAs($this->admin)
            ->withSession([TrashMode::SESSION_KEY => true])
            ->get(route('admin.trash.index'))
            ->assertOk()
            ->assertSeeInOrder([trans('cruds.cairn.title'), '1', route('admin.cairn.index')], false);
    });

    test('the Cairn list only shows deleted Cairn diagrams, which can still be previewed', function () {
        $live = Graph::factory()->cairn()->create();
        $deleted = Graph::factory()->cairn()->create();
        $deleted->delete();
        $deletedMap = Graph::factory()->create(['class' => 1]);
        $deletedMap->delete();
        Model::clearBootedModels();

        $this->actingAs($this->admin)
            ->withSession([TrashMode::SESSION_KEY => true])
            ->get(route('admin.cairn.index'))
            ->assertOk()
            ->assertSee('data-entry-id="'.$deleted->id.'"', false)
            ->assertDontSee('data-entry-id="'.$live->id.'"', false)
            ->assertDontSee('data-entry-id="'.$deletedMap->id.'"', false);

        $this->actingAs($this->admin)
            ->withSession([TrashMode::SESSION_KEY => true])
            ->get(route('admin.cairn.dsl', $deleted->id))
            ->assertOk();
    });

    test('a deleted diagram cannot be previewed outside trash mode', function () {
        $deleted = Graph::factory()->cairn()->create();
        $deleted->delete();

        $this->actingAs($this->admin)->get(route('admin.cairn.dsl', $deleted->id))->assertNotFound();
    });
});
