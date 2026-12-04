<?php

namespace App\Http\Requests\Expediente;

use Illuminate\Foundation\Http\FormRequest;

class SincronizarSinoeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'numero_notificacion' => ['required', 'string', 'max:50'],
            'numero_expediente' => ['required', 'string', 'max:50'],
            'sumilla' => ['required', 'string', 'max:2000'],
            'juzgado' => ['required', 'string', 'max:150'],
            // Formato exacto en que SINOE lo entrega: "30/10/2026 14:13:59".
            'fecha_notificacion' => ['required', 'date_format:d/m/Y H:i:s'],
            'documento' => ['required', 'file', 'mimetypes:application/pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'documento.mimetypes' => 'El archivo debe ser un PDF.',
            'documento.max' => 'El archivo no puede pesar más de 10 MB.',
            'fecha_notificacion.date_format' => 'La fecha de notificación debe venir como dd/mm/aaaa hh:mm:ss.',
        ];
    }
}
