<?php

namespace App\Http\Requests;

use App\Services\PickupSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PlaceTakeawayRequest extends FormRequest
{
    protected $redirectRoute = 'takeaway.cart';

    /**
     * Anyone can order to take away.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Phones are compared and dialled, so only their digits are kept.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => preg_replace('/\D/', '', (string) $this->string('phone'))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'digits_between:8,15'],
            'seen_total' => ['required', 'integer', 'min:0'],
            'when' => ['nullable', Rule::in(['asap', 'scheduled'])],
            'prepaid_date' => ['exclude_unless:when,scheduled', 'required', 'date_format:Y-m-d'],
            'prepaid_time' => ['exclude_unless:when,scheduled', 'required', 'date_format:H:i'],
            'request_date' => ['nullable', 'required_with:request_time', 'date_format:Y-m-d'],
            'request_time' => ['nullable', 'required_with:request_date', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.*' => 'Ingresá tu nombre, de hasta 40 letras.',
            'phone.*' => 'Ingresá un teléfono con código de área, por ejemplo 385 412 3456.',
            'prepaid_date.*' => 'Elegí el día para retirar.',
            'prepaid_time.*' => 'Elegí la hora para retirar.',
            'request_date.*' => 'Elegí el día para retirar el encargo.',
            'request_time.*' => 'Elegí la hora para retirar el encargo.',
        ];
    }

    public function prepaidPickupAt(): ?Carbon
    {
        return $this->pickupAt('prepaid');
    }

    public function requestPickupAt(): ?Carbon
    {
        return $this->pickupAt('request');
    }

    private function pickupAt(string $prefix): ?Carbon
    {
        $date = $this->validated("{$prefix}_date");
        $time = $this->validated("{$prefix}_time");

        return $date && $time ? app(PickupSchedule::class)->parse($date, $time) : null;
    }
}
