<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\TableCallType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CallStaffRequest extends FormRequest
{
    /**
     * The route middleware already checked that the customer joined the table.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TableCallType::class)],
            'payment_method' => ['exclude_unless:type,bill', 'nullable', Rule::in(array_keys(PaymentMethod::atTheCounter()))],
            'cash_amount' => ['exclude_unless:payment_method,cash', 'nullable', 'integer', 'between:1,99999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['cash_amount.*' => 'Escribí con cuánto vas a pagar en pesos, sin puntos ni centavos.'];
    }
}
