<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesIcon;
use App\Http\Requests\Concerns\ValidatesLifecycleFields;
use App\Rules\IPList;
use App\Rules\VisibleEntity;
use Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class StoreWorkstationRequest extends BaseFormRequest
{
    use ValidatesIcon;
    use ValidatesLifecycleFields;

    protected array $htmlFields = ['description'];

    public function authorize(): bool
    {
        abort_if(Gate::denies('workstation_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return true;
    }

    public function rules(): array
    {
        $perimeterId = $this->input('perimeter_id') ?: auth()->user()?->activeOrDefaultPerimeterId();

        return [
            ...VisibleEntity::ownerAndResponsibleRules(),
            ...$this->lifecycleRules(['install_date', 'end_of_life_date', 'purchase_date', 'fin_value', 'warranty', 'warranty_start_date', 'warranty_end_date', 'warranty_period']),
            'perimeter_id' => ['nullable', 'integer', Rule::in(auth()->user()?->perimeterIds() ?? [])],
            'name' => [
                'min:3',
                'max:64',
                'required',
                Rule::unique('workstations')->where('perimeter_id', $perimeterId)->whereNull('deleted_at'),
            ],
            'address_ip' => [
                'nullable',
                new IPList,
            ],
            'applications' => ['array', 'nullable'],
            'applications.*' => ['exists:applications,id'],
        ];
    }
}
