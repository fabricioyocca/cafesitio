<?php

namespace App\Services;

use App\Exceptions\MercadoPagoException;
use App\Models\OnlineCheckout;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checkout Pro: payment preferences and the payments made with them.
 *
 * @see https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-preferences/overview
 */
class MercadoPagoClient
{
    private const BASE_URL = 'https://api.mercadopago.com';

    public function isConfigured(): bool
    {
        return filled(config('services.mercadopago.access_token'));
    }

    /**
     * Payments are approved or rejected on the spot: cash vouchers are excluded because
     * the customer would leave the restaurant before paying them.
     *
     * @return array{id: string, url: string}
     *
     * @throws MercadoPagoException
     */
    public function createPreference(OnlineCheckout $checkout, string $title, ?string $returnUrl, ?string $notificationUrl): array
    {
        $items = [['id' => 'consumo', 'title' => $title, 'quantity' => 1, 'unit_price' => (float) $checkout->amount, 'currency_id' => 'ARS']];

        if (Money::toCents($checkout->tip) > 0) {
            $items[] = ['id' => 'propina', 'title' => 'Propina', 'quantity' => 1, 'unit_price' => (float) $checkout->tip, 'currency_id' => 'ARS'];
        }

        $response = $this->send(fn (PendingRequest $http): Response => $http
            ->withHeaders(['X-Idempotency-Key' => $checkout->reference])
            ->post('/checkout/preferences', [
                'items' => $items,
                'external_reference' => $checkout->reference,
                'binary_mode' => true,
                'expires' => true,
                'expiration_date_to' => $this->date($checkout->expires_at),
                'payment_methods' => ['excluded_payment_types' => [['id' => 'ticket'], ['id' => 'atm']], 'installments' => 1],
                'statement_descriptor' => 'MANINA',
                ...$returnUrl ? ['back_urls' => ['success' => $returnUrl, 'pending' => $returnUrl, 'failure' => $returnUrl], 'auto_return' => 'approved'] : [],
                ...$notificationUrl ? ['notification_url' => $notificationUrl] : [],
            ]));

        $url = $response->json('init_point');

        if (! is_string($url) || ! str_starts_with($url, 'https://www.mercadopago.')) {
            throw new MercadoPagoException('Mercado Pago did not return a payment page.');
        }

        return ['id' => (string) $response->json('id'), 'url' => $url];
    }

    /**
     * Stop accepting payments for a preference.
     *
     * @throws MercadoPagoException
     */
    public function expirePreference(string $preferenceId): void
    {
        $this->send(fn (PendingRequest $http): Response => $http->put('/checkout/preferences/'.rawurlencode($preferenceId), [
            'expires' => true,
            'expiration_date_to' => $this->date(now()),
        ]));
    }

    /**
     * @return array<string, mixed>|null Null when the payment does not exist.
     *
     * @throws MercadoPagoException
     */
    public function payment(string $paymentId): ?array
    {
        $response = $this->send(fn (PendingRequest $http): Response => $http->get('/v1/payments/'.rawurlencode($paymentId)), allowNotFound: true);

        return $response->notFound() ? null : $response->json();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws MercadoPagoException
     */
    public function paymentsFor(string $reference): array
    {
        return $this->send(fn (PendingRequest $http): Response => $http->get('/v1/payments/search', ['external_reference' => $reference]))->json('results', []);
    }

    /**
     * Payments that changed in the last half hour, so one request covers every table.
     *
     * @return list<array<string, mixed>>
     *
     * @throws MercadoPagoException
     */
    public function recentPayments(): array
    {
        return $this->send(fn (PendingRequest $http): Response => $http->get('/v1/payments/search', [
            'range' => 'date_last_updated',
            'begin_date' => 'NOW-30MINUTES',
            'end_date' => 'NOW',
            'sort' => 'date_last_updated',
            'criteria' => 'desc',
            'limit' => 100,
        ]))->json('results', []);
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     *
     * @throws MercadoPagoException
     */
    private function send(callable $request, bool $allowNotFound = false): Response
    {
        try {
            $response = $request(Http::baseUrl(self::BASE_URL)
                ->withToken(config('services.mercadopago.access_token'))
                ->acceptJson()
                ->connectTimeout(4)
                ->timeout(8));
        } catch (ConnectionException $exception) {
            throw new MercadoPagoException('Mercado Pago did not answer.', previous: $exception);
        }

        if ($response->failed() && ! ($allowNotFound && $response->notFound())) {
            Log::warning('Mercado Pago rejected a request.', ['status' => $response->status(), 'error' => $response->json('message')]);

            throw new MercadoPagoException("Mercado Pago answered with status {$response->status()}.");
        }

        return $response;
    }

    private function date(Carbon $date): string
    {
        return $date->copy()->utc()->format('Y-m-d\TH:i:s.vP');
    }
}
