<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    /**
     * The route middleware already checked that the customer joined the table.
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
            'quantity' => ['required', 'integer', 'between:1,'.config('ordering.max_quantity')],
            'options' => ['array'],
            'options.*' => ['integer', 'distinct', Rule::exists('product_options', 'id')->where('product_id', $this->route('product')->id)],
            'note' => ['nullable', 'string', 'max:140'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.*' => 'Elegí una cantidad entre 1 y '.config('ordering.max_quantity').'.',
            'options.*' => 'Alguna de las opciones ya no está disponible. Revisalas y probá de nuevo.',
            'note.max' => 'La aclaración puede tener hasta 140 caracteres.',
        ];
    }

    /**
     * @return list<int>
     */
    public function optionIds(): array
    {
        return array_map(intval(...), array_values($this->validated('options', [])));
    }
}
