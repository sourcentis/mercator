<?php

namespace App\Http\Requests;

use App\Rules\VisibleEntity;
use Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class StoreNetworkRequest extends BaseFormRequest
{
    protected array $htmlFields = ['description'];

    public function authorize(): bool
    {
        abort_if(Gate::denies('network_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return true;
    }

    public function rules(): array
    {
        $perimeterId = $this->input('perimeter_id') ?: auth()->user()?->activeOrDefaultPerimeterId();

        return [
            ...VisibleEntity::ownerAndResponsibleRules(),
            'perimeter_id' => ['nullable', 'integer', Rule::in(auth()->user()?->perimeterIds() ?? [])],
            'name' => [
                'min:3',
                'max:32',
                'required',
                Rule::unique('networks')->where('perimeter_id', $perimeterId)->whereNull('deleted_at'),
            ],
            'security_need_c' => [
                'nullable',
                'integer',
                'min:0',
                'max:4',
            ],
            'security_need_i' => [
                'nullable',
                'integer',
                'min:0',
                'max:4',
            ],
            'security_need_a' => [
                'nullable',
                'integer',
                'min:0',
                'max:4',
            ],
            'security_need_t' => [
                'nullable',
                'integer',
                'min:0',
                'max:4',
            ],
            'subnetworks.*' => [
                'integer',
            ],
            'subnetworks' => [
                'array',
            ],
        ];
    }
}
