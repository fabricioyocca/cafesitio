<?php

namespace App\Http\Controllers;

use App\Services\OnlinePayments;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Notifications from Mercado Pago. If the payment cannot be checked the request fails,
 * and they send the notification again later.
 */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, OnlinePayments $payments): Response
    {
        // PHP turns the dot of "data.id" into an underscore.
        $paymentId = $request->query('data_id');

        abort_unless(is_string($paymentId) && $this->hasValidSignature($request, $paymentId), 401);

        if ($request->input('type') === 'payment' && ctype_digit($paymentId)) {
            $payments->checkPayment($paymentId);
        }

        return response()->noContent(200);
    }

    /**
     * @see https://www.mercadopago.com.ar/developers/es/docs/your-integrations/notifications/webhooks
     */
    private function hasValidSignature(Request $request, string $paymentId): bool
    {
        $secret = config('services.mercadopago.webhook_secret');

        if (blank($secret) || ! preg_match('/^ts=(\d+),\s*v1=([0-9a-f]{64})$/', (string) $request->header('x-signature'), $signature)) {
            return false;
        }

        $manifest = 'id:'.strtolower($paymentId).";request-id:{$request->header('x-request-id')};ts:{$signature[1]};";

        return hash_equals(hash_hmac('sha256', $manifest, $secret), $signature[2]);
    }
}
