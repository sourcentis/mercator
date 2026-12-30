<?php

use App\Models\Application;
use App\Models\Cartographer;
use App\Models\LogicalServer;
use App\Models\Perimeter;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SavedQuery;
use App\Models\User;
use App\Support\PerimeterSettings;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/*
 * Un cartographe sans permission _show ne lit que ses objets par le moteur de requêtes, et un
 * lien d'export signé ne donne jamais plus que les droits actuels de son créateur.
 */

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::forget('permissions_roles_map');
    $this->seed([PermissionsTableSeeder::class]);
    // Les ids 1 sont réservés à l'administrateur.
    $this->role = Role::factory()->create(['id' => 50, 'title' => 'Analyst', 'perimeter_id' => Perimeter::DEFAULT_ID]);
    $this->user = User::factory()->create();
    $this->user->roles()->attach($this->role);
    scopingGrant($this->role, ['query_access', 'query_show', 'query_create', 'query_edit', 'query_export']);

    $this->mine = Application::factory()->create(['name' => 'MINE']);
    $this->secret = Application::factory()->create(['name' => 'SECRET']);
    $this->server = LogicalServer::factory()->create(['name' => 'SRV-MINE']);
    $this->otherServer = LogicalServer::factory()->create(['name' => 'SRV-SECRET']);
    $this->server->applications()->sync([$this->mine->id, $this->secret->id]);

    $this->dsl = ['from' => 'applications', 'fields' => ['name'], 'output' => 'list'];
});

function scopingGrant(Role $role, array $permissions): void
{
    $role->permissions()->syncWithoutDetaching(Permission::whereIn('title', $permissions)->pluck('id'));
}

function scopingAssign(User $user, Application|LogicalServer $object): void
{
    Cartographer::create([
        'cartographiable_type' => $object::class,
        'cartographiable_id' => $object->id,
        'user_id' => $user->id,
    ]);
}

/** Ouvre une session identique à celle posée par le login web. */
function scopingLogin(User $user): void
{
    $user = User::findOrFail($user->id);
    test()->actingAs($user);
    session($user->sessionPermissionData());
    Cartographer::loadSessionFor($user);
}

function scopingRun(array $dsl): array
{
    return test()->postJson(route('admin.queries.execute'), $dsl)->assertOk()->json();
}

function scopingLink(User $user, array $dsl): array
{
    $query = SavedQuery::create(['name' => 'Q', 'query' => $dsl, 'user_id' => $user->id]);
    scopingLogin($user);
    $url = test()->postJson(route('admin.queries.export-link', $query))->assertOk()->json('url');
    scopingLogout();

    return [$query, $url];
}

function scopingLogout(): void
{
    session()->flush();
    app('auth')->forgetGuards();
}

describe('cartographe sans permission _show', function () {
    beforeEach(function () {
        scopingAssign($this->user, $this->mine);
        scopingAssign($this->user, $this->server);
    });

    it('ne lit que ses objets', function () {
        scopingLogin($this->user);

        expect(scopingRun($this->dsl)['rows'])->toBe([['name' => 'MINE']]);
    });

    it('ne lit que ses objets par l\'API', function () {
        Passport::actingAs($this->user);

        $this->postJson('/api/queries/execute', $this->dsl)
            ->assertOk()
            ->assertJsonPath('rows', [['name' => 'MINE']]);
    });

    it('ne contourne pas la restriction avec un OR', function () {
        scopingLogin($this->user);

        $rows = scopingRun($this->dsl + ['filters' => [
            ['field' => 'name', 'operator' => '=', 'value' => 'x'],
            ['field' => 'name', 'operator' => 'like', 'value' => '%', 'boolean' => 'or'],
        ]])['rows'];

        expect($rows)->toBe([['name' => 'MINE']]);
    });

    it('ne lit pas les autres objets par FIELDS', function () {
        scopingLogin($this->user);

        expect(scopingRun(['from' => 'logical-servers', 'fields' => ['name', 'applications.name'], 'output' => 'list'])['rows'])
            ->toBe([['name' => 'SRV-MINE', 'applications.name' => 'MINE']]);
    });

    it('ne lit pas les autres objets par WITH, segments intermédiaires compris', function () {
        $this->otherServer->applications()->sync([$this->mine->id]);
        scopingLogin($this->user);

        $graph = scopingRun(['from' => 'logical-servers', 'traverse' => ['applications.logical_servers'], 'output' => 'graph']);
        expect(collect($graph['nodes'])->pluck('label')->unique()->sort()->values()->all())->toBe(['MINE', 'SRV-MINE']);

        $list = scopingRun(['from' => 'logical-servers', 'select' => ['name'], 'traverse' => ['applications'], 'output' => 'list']);
        expect($list['rows'])->toBe([['name' => 'SRV-MINE', 'applications' => 'MINE']]);
    });

    it('ne devine pas les autres objets par les filtres de relation', function (array $filter) {
        scopingLogin($this->user);

        expect(scopingRun(['from' => 'logical-servers', 'fields' => ['name'], 'filters' => [$filter], 'output' => 'list'])['rows'])
            ->toBe([]);
    })->with([
        'champ pointé' => [['field' => 'applications.name', 'operator' => '=', 'value' => 'SECRET']],
        'EXISTS' => [['exists' => 'applications', 'conditions' => [
            ['field' => 'name', 'operator' => '=', 'value' => 'SECRET'],
        ]]],
        'EXISTS avec OR' => [['exists' => 'applications', 'conditions' => [
            ['field' => 'name', 'operator' => '=', 'value' => 'x'],
            ['field' => 'name', 'operator' => '=', 'value' => 'SECRET', 'boolean' => 'or'],
        ]]],
    ]);

    it('ignore les objets non lisibles dans NOT EXISTS', function () {
        $this->server->applications()->sync([$this->secret->id]);
        scopingLogin($this->user);

        expect(scopingRun(['from' => 'logical-servers', 'fields' => ['name'], 'filters' => [['not_exists' => 'applications']], 'output' => 'list'])['rows'])
            ->toBe([['name' => 'SRV-MINE']]);
    });
});

it('lit tous les objets avec la permission _show, même en étant cartographe', function () {
    scopingGrant($this->role, ['application_show']);
    scopingAssign($this->user, $this->mine);
    scopingLogin($this->user);

    expect(scopingRun($this->dsl)['rows'])->toHaveCount(2);
});

it('limite les résultats aux périmètres où _show est détenu', function () {
    $p2 = Perimeter::factory()->create();
    DB::table('applications')->where('id', $this->secret->id)->update(['perimeter_id' => $p2->id]);
    scopingGrant($this->role, ['application_access', 'application_show']);
    $list = Role::factory()->create(['title' => 'ListOnly', 'perimeter_id' => $p2->id]);
    scopingGrant($list, ['application_access']);
    $this->user->roles()->attach($list);
    PerimeterSettings::setEnabled(true);
    scopingLogin($this->user);

    expect(scopingRun($this->dsl)['rows'])->toBe([['name' => 'MINE']]);
});

describe('lien d\'export signé', function () {
    it('se limite aux objets du cartographe qui l\'a créé', function () {
        scopingAssign($this->user, $this->mine);
        [, $url] = scopingLink($this->user, $this->dsl);

        $csv = $this->get($url)->assertOk()->streamedContent();
        expect($csv)->toContain('MINE')->not->toContain('SECRET');
    });

    it('se limite aux périmètres de son créateur', function () {
        $p2 = Perimeter::factory()->create();
        DB::table('applications')->where('id', $this->secret->id)->update(['perimeter_id' => $p2->id]);
        scopingGrant($this->role, ['application_access', 'application_show']);
        PerimeterSettings::setEnabled(true);
        [, $url] = scopingLink($this->user, $this->dsl);

        $csv = $this->get($url)->assertOk()->streamedContent();
        expect($csv)->toContain('MINE')->not->toContain('SECRET');
    });

    it('ignore les droits du visiteur connecté et rétablit sa session', function () {
        scopingAssign($this->user, $this->mine);
        [, $url] = scopingLink($this->user, $this->dsl);

        $visitorRole = Role::factory()->create(['title' => 'Reader', 'perimeter_id' => Perimeter::DEFAULT_ID]);
        scopingGrant($visitorRole, ['application_access', 'application_show']);
        $visitor = User::factory()->create();
        $visitor->roles()->attach($visitorRole);
        scopingLogin($visitor);
        $permissions = session('auth_permissions');

        $csv = $this->get($url)->assertOk()->streamedContent();
        expect($csv)->not->toContain('SECRET')
            ->and(auth()->id())->toBe($visitor->id)
            ->and(session('auth_permissions'))->toBe($permissions);
    });

    it('est refusé après modification de la requête', function () {
        scopingGrant($this->role, ['application_show', 'logical_server_show']);
        [$query, $url] = scopingLink($this->user, $this->dsl);

        $query->update(['name' => 'Renommée']);
        $this->get($url)->assertOk();

        $query->update(['query' => ['from' => 'logical-servers', 'fields' => ['name'], 'output' => 'list']]);
        $this->get($url)->assertForbidden();
    });

    it('est refusé quand son créateur perd ses droits', function (string $permission) {
        scopingGrant($this->role, ['application_show']);
        [, $url] = scopingLink($this->user, $this->dsl);

        // Nouveau rôle plutôt que detach() : les Gates définis par AuthGates survivent dans le test.
        $reduced = Role::factory()->create(['title' => 'Reduced', 'perimeter_id' => Perimeter::DEFAULT_ID]);
        scopingGrant($reduced, array_diff(['query_export', 'application_show'], [$permission]));
        $this->user->roles()->sync([$reduced->id]);

        $this->get($url)->assertForbidden();
    })->with(['application_show', 'query_export']);

    it('est refusé quand son créateur est supprimé', function () {
        scopingGrant($this->role, ['application_show']);
        [, $url] = scopingLink($this->user, $this->dsl);

        $this->user->delete();

        $this->get($url)->assertForbidden();
    });
});
