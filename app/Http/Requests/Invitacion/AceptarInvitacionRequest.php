<?php

namespace App\Http\Requests\Invitacion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AceptarInvitacionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', Password::min(8)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'password' => 'contraseña',
        ];
    }
}
