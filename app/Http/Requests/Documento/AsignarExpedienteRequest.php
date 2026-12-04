<?php

namespace App\Http\Requests\Documento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsignarExpedienteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Rule::exists no pasa por el global scope de tenant: se filtra a mano.
            'expediente_id' => [
                'required',
                'integer',
                Rule::exists('expedientes', 'id')->where('tenant_id', $this->user()?->tenant_id),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['expediente_id' => 'expediente'];
    }
}
