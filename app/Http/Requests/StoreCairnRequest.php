<?php

namespace App\Http\Requests;

use App\Services\Cairn\CairnSelection;

/**
 * Cairn diagram form. The selection is posted as JSON in the hidden `selection_json` field and
 * decoded into `selection` before validation. Authorization is checked in CairnController.
 */
class StoreCairnRequest extends BaseFormRequest
{
    protected array $rawFields = ['selection_json'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:64'],
            'type' => ['nullable', 'string', 'max:255'],
            'selection' => ['required', 'array', 'min:1', 'max:'.CairnSelection::MAX_ITEMS],
            'selection.*.type' => ['required', 'string', 'in:'.implode(',', array_keys(CairnSelection::TYPES))],
            'selection.*.id' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $selection = [];
        $json = $this->input('selection_json');

        if (is_string($json) && $json !== '') {
            try {
                $decoded = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
                $selection = is_array($decoded) ? $decoded : [];
            } catch (\JsonException) {
                $selection = [];
            }
        }

        $this->merge(['selection' => $selection]);
    }
}
