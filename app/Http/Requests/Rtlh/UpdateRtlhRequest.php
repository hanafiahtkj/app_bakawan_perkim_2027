<?php

namespace App\Http\Requests\Rtlh;

use App\Models\Rtlh;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateRtlhRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rtlh = $this->route('rtlh');

        return $rtlh instanceof Rtlh && ($this->user()?->can('update', $rtlh) ?? false);
    }

    public function rules(): array
    {
        /** @var Rtlh $rtlh */
        $rtlh = $this->route('rtlh');

        return StoreRtlhRequest::stepRules('all', $this, $rtlh->id);
    }

    public function withValidator(Validator $validator): void
    {
        StoreRtlhRequest::applyGeneralWilayahValidation($validator, $this, true);
    }

    public function messages(): array
    {
        return StoreRtlhRequest::validationMessages(true);
    }
}
