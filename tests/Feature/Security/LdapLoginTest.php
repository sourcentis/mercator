<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LdapRecord\Testing\DirectoryFake;
use LdapRecord\Testing\LdapFake;

beforeEach(function () {
    config([
        'ldap.enabled' => true,
        'app.ldap_fallback_local' => false,
        'app.ldap_auto_provision' => false,
        'app.ldap_auto_provision_role' => null,
        'app.ldap_login_attributes' => 'sAMAccountName,mail',
        'app.ldap_users_base_dn' => null,
        'app.ldap_group' => null,
    ]);

    $this->victim = User::factory()->create(['login' => 'victim', 'email' => 'victim@acme.example']);
});

afterEach(fn () => DirectoryFake::tearDown());

/**
 * The directory finds this entry whatever the identifier is, and accepts its password.
 */
function fakeDirectoryEntry(array $attributes): void
{
    $dn = 'cn=entry,dc=local,dc=com';

    $fake = DirectoryFake::setup();
    $fake->getLdapConnection()->expect([
        LdapFake::operation('search')->andReturn([['dn' => [$dn]] + $attributes]),
    ]);
    $fake->actingAs($dn);
}

function ldapLogin(string $login)
{
    return test()->post(route('login'), ['login' => $login, 'password' => 'ldap-password']);
}

test('an LDAP user is logged in to the local account with the same login', function (string $typed, array $entry) {
    fakeDirectoryEntry($entry);

    ldapLogin($typed);

    $this->assertAuthenticatedAs($this->victim);
})->with([
    'same case' => ['victim', ['samaccountname' => ['victim']]],
    'directory in another case' => ['victim', ['samaccountname' => ['VICTIM']]],
    'second attribute' => ['victim', ['samaccountname' => ['v001'], 'mail' => ['victim']]],
    'attributes not returned by the directory' => ['victim', []],
]);

test('case is still ignored when matching the local login', function () {
    fakeDirectoryEntry(['samaccountname' => ['victim']]);

    ldapLogin('Victim');

    $this->assertAuthenticatedAs($this->victim);
})->skip(fn () => ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true), 'Case-insensitive collation only');

test('an LDAP user with a look-alike login is not logged in as another user', function (string $typed) {
    fakeDirectoryEntry(['samaccountname' => ['víctim']]);

    ldapLogin($typed);

    $this->assertGuest();
})->with([
    'accent ignored by the database' => 'víctim',
    'accent ignored by the directory' => 'victim',
]);

test('a look-alike LDAP user gets a separate account when auto-provisioned', function () {
    config(['app.ldap_auto_provision' => true]);
    fakeDirectoryEntry(['samaccountname' => ['víctim'], 'cn' => ['Other'], 'mail' => ['other@acme.example']]);

    ldapLogin('víctim');

    $this->assertAuthenticated();
    expect(Auth::id())->not->toBe($this->victim->id)
        ->and(Auth::user()->login)->toBe('víctim');
});

test('the local fallback still requires the local password', function () {
    config(['app.ldap_fallback_local' => true]);
    $this->victim->update(['password' => Hash::make('local-password')]);
    fakeDirectoryEntry(['samaccountname' => ['víctim']]);

    ldapLogin('victim');
    $this->assertGuest();

    $this->post(route('login'), ['login' => 'victim', 'password' => 'local-password']);
    $this->assertAuthenticatedAs($this->victim);
});
