<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartOnlinePaymentRequest extends FormRequest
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
            'scope' => ['required', Rule::in(['own', 'table'])],
            'seen_own' => ['required', 'integer', 'min:0'],
            'seen_table' => ['required', 'integer', 'min:0'],
            'tip' => ['required', Rule::in(['none', 'other', ...array_map(strval(...), config('ordering.tip_percentages'))])],
            'tip_amount' => ['exclude_unless:tip,other', 'required', 'integer', 'min:0', 'max:'.config('ordering.max_tip')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['tip_amount.*' => 'Escribí la propina en pesos, sin puntos ni centavos.'];
    }

    public function isWholeTable(): bool
    {
        return $this->validated('scope') === 'table';
    }

    /**
     * Total the customer saw for what they chose to pay.
     */
    public function seenTotalCents(): int
    {
        return (int) $this->validated($this->isWholeTable() ? 'seen_table' : 'seen_own');
    }

    /**
     * Percentages are rounded to whole pesos.
     */
    public function tipCents(): int
    {
        return match ($this->validated('tip')) {
            'none' => 0,
            'other' => (int) $this->validated('tip_amount') * 100,
            default => (int) round($this->seenTotalCents() * (int) $this->validated('tip') / 100 / 100) * 100,
        };
    }
}
