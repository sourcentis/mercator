<?php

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
        ->toBe('name cannot be greater than 64 characters.');
});
