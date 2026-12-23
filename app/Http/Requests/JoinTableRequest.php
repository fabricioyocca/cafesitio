<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class JoinTableRequest extends FormRequest
{
    /**
     * Anyone can try; the table's code is what grants access.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40'],
            'code' => ['required', 'string', 'digits:4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresá tu nombre.',
            'name.max' => 'Usá un nombre más corto.',
            'code.required' => 'Ingresá el código de la mesa.',
            'code.digits' => 'El código tiene 4 números.',
        ];
    }
}
