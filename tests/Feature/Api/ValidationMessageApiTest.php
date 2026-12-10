<?php

use App\Models\User;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\RoleUserTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
});

it('returns a validation message with its placeholders replaced', function () {
    app()->setLocale('en');

    $response = $this->postJson('/api/sites', ['name' => str_repeat('a', 65)])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);

    $message = $response->json('errors.name.0');

    expect($message)->toBe('The name field must not be greater than 64 characters.')
        ->and($message)->not->toContain(': attribute')
        ->and($message)->not->toContain(': max')
        ->and($response->json('message'))->not->toContain(': attribute');
});
