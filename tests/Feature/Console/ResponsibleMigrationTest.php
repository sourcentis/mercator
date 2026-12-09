<?php

// Migration of the free-text "responsible" columns to entity references
// (2026_12_08_000001_migrate_responsible_text_to_entities) and its review command.

use App\Console\Commands\CheckResponsibleMigration;
use App\Models\Perimeter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

function responsibleMigration(): object
{
    return require database_path('migrations/2026_12_08_000001_migrate_responsible_text_to_entities.php');
}

function insertRow(string $table, array $values): int
{
    return (int) DB::table($table)->insertGetId(array_merge([
        'name' => 'obj-'.uniqid(),
        'perimeter_id' => Perimeter::DEFAULT_ID,
        'created_at' => now(),
        'updated_at' => now(),
    ], $values));
}

function insertEntity(string $name, int $perimeterId = Perimeter::DEFAULT_ID, array $values = []): int
{
    return (int) DB::table('entities')->insertGetId(array_merge([
        'name' => $name,
        'perimeter_id' => $perimeterId,
        'created_at' => now(),
        'updated_at' => now(),
    ], $values));
}

function row(string $table, int $id): object
{
    return DB::table($table)->where('id', $id)->first();
}

it('leaves empty values untouched', function () {
    $null = insertRow('physical_servers', ['responsible' => null]);
    $blank = insertRow('physical_servers', ['responsible' => '   ']);
    $separators = insertRow('physical_servers', ['responsible' => ' , ; ']);

    responsibleMigration()->up();

    foreach ([$null, $blank, $separators] as $id) {
        expect(row('physical_servers', $id)->responsible_id)->toBeNull();
    }
    expect(DB::table('entities')->count())->toBe(0);
});

it('links an existing entity whatever the case and edge spaces', function () {
    $entity = insertEntity('Ops Team');
    $id = insertRow('physical_servers', ['responsible' => '  ops TEAM ']);

    responsibleMigration()->up();

    expect(row('physical_servers', $id)->responsible_id)->toBe($entity)
        ->and(DB::table('entities')->count())->toBe(1);
});

it('creates the entity when it does not exist', function () {
    $id = insertRow('peripherals', ['responsible' => 'Print team']);

    responsibleMigration()->up();

    $entity = DB::table('entities')->where('name', 'Print team')->first();
    expect($entity)->not->toBeNull()
        ->and($entity->perimeter_id)->toBe(Perimeter::DEFAULT_ID)
        ->and($entity->description)->toBe(CheckResponsibleMigration::ENTITY_DESCRIPTION)
        ->and($entity->type)->toBeNull()
        ->and(row('peripherals', $id)->responsible_id)->toBe($entity->id);
});

it('ignores deleted entities', function () {
    $deleted = insertEntity('Old team', values: ['deleted_at' => now()]);
    $id = insertRow('physical_servers', ['responsible' => 'Old team']);

    responsibleMigration()->up();

    $linked = row('physical_servers', $id)->responsible_id;
    expect($linked)->not->toBe($deleted)
        ->and(DB::table('entities')->where('id', $linked)->value('deleted_at'))->toBeNull();
});

it('keeps the first value and appends the others to the description', function () {
    $id = insertRow('application_blocks', ['responsible' => 'Alice, Bob; Carol', 'description' => '<p>Block</p>']);

    responsibleMigration()->up();

    $row = row('application_blocks', $id);
    expect(DB::table('entities')->where('id', $row->responsible_id)->value('name'))->toBe('Alice')
        ->and($row->description)->toBe("<p>Block</p>\n<p>Responsables d&#039;origine : Bob, Carol</p>")
        ->and(DB::table('entities')->where('name', 'Bob')->exists())->toBeFalse();
});

it('creates a single entity for a value shared by several objects', function () {
    $a = insertRow('physical_servers', ['responsible' => 'Infra']);
    $b = insertRow('peripherals', ['responsible' => 'infra']);
    $c = insertRow('subnetworks', ['responsible_exp' => 'Infra ']);

    responsibleMigration()->up();

    $ids = [row('physical_servers', $a)->responsible_id, row('peripherals', $b)->responsible_id, row('subnetworks', $c)->responsible_id];
    expect(array_unique($ids))->toHaveCount(1)
        ->and(DB::table('entities')->count())->toBe(1);
});

it('creates one entity per perimeter', function () {
    $p2 = Perimeter::factory()->create();
    $a = insertRow('physical_servers', ['responsible' => 'Infra']);
    $b = insertRow('physical_servers', ['responsible' => 'Infra', 'perimeter_id' => $p2->id]);

    responsibleMigration()->up();

    $entityA = DB::table('entities')->where('id', row('physical_servers', $a)->responsible_id)->first();
    $entityB = DB::table('entities')->where('id', row('physical_servers', $b)->responsible_id)->first();
    expect($entityA->id)->not->toBe($entityB->id)
        ->and($entityA->perimeter_id)->toBe(Perimeter::DEFAULT_ID)
        ->and($entityB->perimeter_id)->toBe($p2->id);
});

it('migrates networks to owner_id and responsible_id', function () {
    $id = insertRow('networks', ['responsible' => 'Network ops', 'responsible_sec' => 'CISO']);

    responsibleMigration()->up();

    $row = row('networks', $id);
    expect(DB::table('entities')->where('id', $row->owner_id)->value('name'))->toBe('Network ops')
        ->and(DB::table('entities')->where('id', $row->responsible_id)->value('name'))->toBe('CISO');
});

it('keeps the existing responsible entity of applications and databases', function () {
    $existing = insertEntity('IT department');
    $app = insertRow('applications', ['responsible' => 'Alice, IT department', 'responsible_id' => $existing, 'description' => '<p>App</p>']);
    $database = insertRow('databases', ['responsible' => 'Bob', 'responsible_id' => $existing]);
    $withoutEntity = insertRow('applications', ['responsible' => 'Carol, Dave']);

    responsibleMigration()->up();

    expect(row('applications', $app)->responsible_id)->toBe($existing)
        ->and(row('applications', $app)->description)->toBe("<p>App</p>\n<p>Responsables d&#039;origine : Alice</p>")
        ->and(row('databases', $database)->responsible_id)->toBe($existing)
        ->and(row('databases', $database)->description)->toBe('<p>Responsables d&#039;origine : Bob</p>')
        ->and(DB::table('entities')->where('id', row('applications', $withoutEntity)->responsible_id)->value('name'))->toBe('Carol')
        ->and(DB::table('entities')->where('name', 'Alice')->exists())->toBeFalse();
});

it('is idempotent', function () {
    $a = insertRow('physical_servers', ['responsible' => 'Infra, Backup']);
    $b = insertRow('applications', ['responsible' => 'Bob', 'responsible_id' => insertEntity('IT')]);

    responsibleMigration()->up();
    $entities = DB::table('entities')->count();
    $first = [row('physical_servers', $a), row('applications', $b)];

    responsibleMigration()->up();

    expect(DB::table('entities')->count())->toBe($entities)
        ->and(row('physical_servers', $a))->toEqual($first[0])
        ->and(row('applications', $b))->toEqual($first[1]);
});

it('restores the text columns on down() and migrates again on up()', function () {
    $migrated = insertRow('physical_servers', ['responsible' => 'Infra, Backup', 'description' => '<p>Srv</p>']);
    $fromUi = insertRow('physical_servers', ['responsible_id' => insertEntity('Set in the UI')]);

    responsibleMigration()->up();
    $after = row('physical_servers', $migrated);

    responsibleMigration()->down();

    expect(row('physical_servers', $migrated)->responsible)->toBe('Infra, Backup')
        ->and(row('physical_servers', $migrated)->description)->toBe('<p>Srv</p>')
        ->and(row('physical_servers', $fromUi)->responsible)->toBe('Set in the UI');

    responsibleMigration()->up();

    expect(row('physical_servers', $migrated))->toEqual($after);
});

it('lists remaining values and created entities in the review command', function () {
    $kept = insertEntity('IT department');
    insertRow('applications', ['name' => 'Billing', 'responsible' => 'Alice', 'responsible_id' => $kept]);
    insertRow('applications', ['name' => 'CRM', 'responsible' => 'Carol']);
    insertRow('physical_servers', ['name' => 'srv-01', 'responsible' => 'Infra']);

    responsibleMigration()->up();

    $this->artisan('mercator:check-responsible-migration')
        ->expectsOutputToContain('Entities created automatically by the migration: 2')
        ->expectsOutputToContain('Of which referenced by applications (applications.responsible often holds person names, review them): 1')
        ->assertSuccessful();

    Artisan::call('mercator:check-responsible-migration');
    $text = Artisan::output();
    expect($text)->toContain('Billing')
        ->and($text)->toContain('different')
        ->and($text)->toContain('Carol')
        ->and($text)->toContain('Infra')
        ->and($text)->not->toContain('srv-01');
});
