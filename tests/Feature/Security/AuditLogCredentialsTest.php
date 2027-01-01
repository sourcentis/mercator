<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Traits\Auditable;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Modèle audité qui oublie de masquer ses secrets : cas que le trait doit couvrir seul.
 */
class AuditedUserWithoutHidden extends User
{
    use Auditable;

    protected $hidden = [];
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
});

function expectNoHashInAuditLogs(User $user): void
{
    $properties = DB::table('audit_logs')->pluck('properties')->implode("\n");

    // json_encode échappe les "/" du hachage : on compare aussi la forme échappée
    expect($user->password)->toStartWith('$2y$')
        ->and($properties)->not->toContain('$2y$')
        ->and($properties)->not->toContain($user->password)
        ->and($properties)->not->toContain(trim(json_encode($user->password), '"'));
}

test('creating and updating an account never writes a password hash to the audit log', function () {
    $this->actingAs($this->admin);
    $data = [
        'login' => 'audited',
        'name' => 'Audited User',
        'email' => 'audited@example.com',
        'granularity' => 1,
        'language' => 'en',
        'roles' => [2],
    ];

    $this->post(route('admin.users.store'), $data + ['password' => 'First-Passw0rd!'])
        ->assertRedirect(route('admin.users.index'));
    $user = User::query()->where('login', 'audited')->firstOrFail();
    $firstHash = $user->password;
    expectNoHashInAuditLogs($user);

    $this->put(route('admin.users.update', $user), $data + ['password' => 'Second-Passw0rd!'])
        ->assertRedirect(route('admin.users.index'));
    $user->refresh();
    expect($user->password)->not->toBe($firstHash);
    expectNoHashInAuditLogs($user);
});

test('the audit trait removes credentials even when the model does not hide them', function () {
    $user = new AuditedUserWithoutHidden;
    $user->forceFill([
        'login' => 'leaky',
        'name' => 'Leaky',
        'email' => 'leaky@example.com',
        'password' => 'First-Passw0rd!',
        'remember_token' => 'secret-token',
    ])->save();
    $user->forceFill(['password' => 'Second-Passw0rd!'])->save();

    // Le modèle expose bien ses secrets : c'est le trait qui les retire
    expect($user->toArray())->toHaveKeys(['password', 'remember_token']);

    $logs = AuditLog::query()->where('subject_type', AuditedUserWithoutHidden::class)->get();
    expect($logs)->toHaveCount(2);
    foreach ($logs as $log) {
        expect($log->properties->all())->toHaveKey('login', 'leaky')
            ->not->toHaveKey('password')
            ->not->toHaveKey('remember_token');
    }
});

test('login and logout entries do not record the query string', function () {
    $this->admin->update(['password' => 'Login-Passw0rd!']);

    $this->post('/login?token=secret-value', ['login' => 'admin@admin.com', 'password' => 'Login-Passw0rd!']);
    $this->assertAuthenticatedAs($this->admin);
    $this->post('/logout?token=secret-value');

    foreach (['Login' => '/login', 'Logout' => '/logout'] as $description => $path) {
        $log = AuditLog::query()->where('description', $description)->firstOrFail();
        expect($log->properties['url'])->toEndWith($path);
    }
});
