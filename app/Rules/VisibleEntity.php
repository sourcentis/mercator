<?php

namespace App\Rules;

use App\Models\Entity;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value must reference an entity the current user can see: existing, not deleted and,
 * when perimeters are enabled, inside one of the perimeters the user may see entities in
 * (Entity's PerimeterScope is applied).
 */
class VisibleEntity implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false
            || ! Entity::query()->whereKey((int) $value)->exists()) {
            $fail('validation.exists')->translate();
        }
    }

    /**
     * Validation rules for owner_id and responsible_id.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function ownerAndResponsibleRules(): array
    {
        return [
            'owner_id' => ['nullable', 'integer', new self],
            'responsible_id' => ['nullable', 'integer', new self],
        ];
    }
}
