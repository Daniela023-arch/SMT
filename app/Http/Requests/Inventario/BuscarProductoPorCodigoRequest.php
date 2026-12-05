<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;

class BuscarProductoPorCodigoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => trim($this->input('codigo'))]);
        }
    }

    public function authorize(): bool
    {
        // El middleware tenant/establecimiento/almacén autoriza el acceso al endpoint.
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:255'],
        ];
    }
}
