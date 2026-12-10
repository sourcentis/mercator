<?php

use Illuminate\Validation\Rules\Password;

/*
 * Regression: placeholders in the validation messages must use Laravel's
 * syntax (":attribute", not ": attribute"), otherwise the translator leaves
 * them unreplaced in UI and API error messages.
 */

function flattenLangMessages(array $messages, string $prefix = ''): array
{
    $flat = [];
    foreach ($messages as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        if (is_array($value)) {
            $flat += flattenLangMessages($value, $path);
        } else {
            $flat[$path] = (string) $value;
        }
    }

    return $flat;
}

function langPlaceholders(string $message): array
{
    preg_match_all('/:([a-z_]+)/i', $message, $matches);
    $placeholders = array_unique(array_map('strtolower', $matches[1]));
    sort($placeholders);

    return $placeholders;
}

function validationMessages(string $locale): array
{
    return flattenLangMessages(require resource_path("lang/{$locale}/validation.php"));
}

it('has no placeholder broken by a space in validation messages', function (string $locale) {
    $broken = array_filter(
        validationMessages($locale),
        fn (string $message) => preg_match('/(^|[\s("]):\s+[a-z_]+/', $message) === 1
    );

    expect($broken)->toBe([]);
})->with(['en', 'fr']);

it('uses the same placeholders in en and fr validation messages', function () {
    $en = validationMessages('en');
    $fr = validationMessages('fr');

    $mismatches = [];
    foreach (array_intersect_key($en, $fr) as $key => $message) {
        if (langPlaceholders($message) !== langPlaceholders($fr[$key])) {
            $mismatches[$key] = ['en' => $message, 'fr' => $fr[$key]];
        }
    }

    expect($mismatches)->toBe([]);
});

it('replaces the placeholders when translating a validation message', function () {
    app()->setLocale('en');

    expect(__('validation.max.string', ['attribute' => 'name', 'max' => 64]))
        ->toBe('The name field must not be greater than 64 characters.');
});

it('has no empty validation message', function (string $locale) {
    $empty = array_filter(validationMessages($locale), fn (string $message) => trim($message) === '');

    expect($empty)->toBe([]);
})->with(['en', 'fr']);

it('translates the formerly empty rules', function (string $rule, array $data, string $expected) {
    app()->setLocale('en');

    $validator = validator(['field' => $data[0]], ['field' => $rule]);

    expect($validator->errors()->first('field'))->toBe($expected);
})->with([
    'date_equals' => ['date_equals:2026-01-01', ['2026-01-02'], 'The field field must be a date equal to 2026-01-01.'],
    'ends_with' => ['ends_with:foo,bar', ['baz'], 'The field field must end with one of the following: foo, bar.'],
    'starts_with' => ['starts_with:foo,bar', ['baz'], 'The field field must start with one of the following: foo, bar.'],
    'uuid' => ['uuid', ['not-a-uuid'], 'The field field must be a valid UUID.'],
]);

it('words the before_or_equal and between messages correctly', function (string $locale, string $rule, mixed $value, string $expected) {
    app()->setLocale($locale);

    $validator = validator(['field' => $value], ['field' => $rule]);

    expect($validator->errors()->first('field'))->toBe($expected);
})->with([
    'en before_or_equal' => ['en', 'before_or_equal:2026-01-01', '2026-01-02', 'The field field must be a date before or equal to 2026-01-01.'],
    'en between.array' => ['en', 'array|between:2,3', ['a'], 'The field field must have between 2 and 3 items.'],
    'en between.string' => ['en', 'string|between:2,3', 'a', 'The field field must be between 2 and 3 characters.'],
    'fr after_or_equal' => ['fr', 'after_or_equal:2026-01-02', '2026-01-01', 'field doit être une date postérieure ou égale à 2026-01-02.'],
    'fr before_or_equal' => ['fr', 'before_or_equal:2026-01-01', '2026-01-02', 'field doit être une date antérieure ou égale à 2026-01-01.'],
    'fr between.array' => ['fr', 'array|between:2,3', ['a'], 'field doit être compris entre 2 et 3 items.'],
    'fr between.string' => ['fr', 'string|between:2,3', 'a', 'field doit être compris entre 2 et 3 caractères.'],
]);

it('uses Laravel stock wording for every stock key of the en validation messages', function () {
    $stock = flattenLangMessages(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'));
    $en = validationMessages('en');

    expect(array_diff_key($stock, $en))->toBe([])
        ->and(array_intersect_key($en, $stock))->toBe($stock);
});

it('translates the password rule messages', function (string $locale, string $expected) {
    app()->setLocale($locale);

    $validator = validator(['password' => 'aaaaaaaa'], ['password' => Password::min(8)->numbers()]);

    expect($validator->errors()->first('password'))->toBe($expected);
})->with([
    'en' => ['en', 'The password field must contain at least one number.'],
    'fr' => ['fr', 'password doit contenir au moins un chiffre.'],
]);

it('fills the attribute into the exceeds_maximum_number message', function (string $locale, string $expected) {
    app()->setLocale($locale);

    expect(__('validation.exceeds_maximum_number', ['attribute' => 'name']))->toBe($expected);
})->with([
    'en' => ['en', 'The selected name is invalid.'],
    'fr' => ['fr', "name sélectionné n'est pas valide."],
]);
