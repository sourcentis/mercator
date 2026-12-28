<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/request', fn (Request $request) => [
        'ip' => $request->ip(),
        'host' => $request->getHost(),
    ]);
});

function requestInfo(string $remoteAddress, array $headers = []): array
{
    return test()->withServerVariables(['REMOTE_ADDR' => $remoteAddress])
        ->get('/_test/request', $headers)
        ->assertOk()
        ->json();
}

test('the client IP is only read from a trusted proxy', function (?string $trusted, string $remote, string $forwarded, string $expected) {
    config(['trustedproxy.proxies' => $trusted]);

    expect(requestInfo($remote, ['X-Forwarded-For' => $forwarded])['ip'])->toBe($expected);
})->with([
    'nothing trusted by default' => [null, '10.0.0.2', '203.0.113.7', '10.0.0.2'],
    'trusted address' => ['10.0.0.2', '10.0.0.2', '203.0.113.7', '203.0.113.7'],
    'trusted network in a list' => ['192.0.2.1, 10.0.0.0/8', '10.0.0.2', '203.0.113.7', '203.0.113.7'],
    'request not coming from the proxy' => ['10.0.0.2', '198.51.100.9', '203.0.113.7', '198.51.100.9'],
    'any direct peer' => ['*', '10.0.0.2', '203.0.113.7', '203.0.113.7'],
    'value forged by the client before the proxy' => ['*', '10.0.0.2', '1.2.3.4, 203.0.113.7', '203.0.113.7'],
]);

test('a trusted proxy cannot change the host used in links', function () {
    config(['trustedproxy.proxies' => '*']);

    $info = requestInfo('10.0.0.2', ['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Host' => 'evil.example']);

    expect($info['host'])->not->toBe('evil.example');
});

test('the password reset rate limit is counted per client behind a proxy', function () {
    config(['trustedproxy.proxies' => '10.0.0.2']);
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);

    foreach (range(1, 10) as $i) {
        $this->post(route('forget.password.post'), [], ['X-Forwarded-For' => '203.0.113.7']);
    }

    $this->post(route('forget.password.post'), [], ['X-Forwarded-For' => '203.0.113.7'])->assertTooManyRequests();
    $this->post(route('forget.password.post'), [], ['X-Forwarded-For' => '203.0.113.8'])->assertRedirect();
});

test('the login audit log records the client IP', function () {
    config(['trustedproxy.proxies' => '10.0.0.2', 'ldap.enabled' => false]);
    $user = User::factory()->create(['login' => 'proxied', 'password' => Hash::make('Passw0rd-1')]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->post(route('login'), ['login' => 'proxied', 'password' => 'Passw0rd-1'], ['X-Forwarded-For' => '203.0.113.7']);

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('audit_logs', ['description' => 'Login', 'user_id' => $user->id, 'host' => '203.0.113.7']);
});
