<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MonetizationService;
use App\Services\YooKassaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class YooKassaWebhookController extends Controller
{
    public function handle(
        Request $request,
        YooKassaService $yooKassa,
        MonetizationService $monetization
    ): JsonResponse {
        $externalId = $request->input('object.id');

        if (!$externalId) {
            return response()->json(['ok' => true]);
        }

        $payment = Payment::where('external_id', $externalId)->first();

        if (!$payment) {
            return response()->json(['ok' => true]);
        }

        $status = null;
        if ($payment->provider === 'yookassa' && $yooKassa->isLiveConfigured()) {
            try {
                $status = $yooKassa->fetchPaymentStatus($externalId);
            } catch (\Throwable $e) {
                return response()->json([
                    'error' => 'Verification failed: ' . $e->getMessage(),
                ], 500);
            }
        } else {
            $status = $request->input('object.status', 'succeeded');
        }

        if ($status === 'succeeded') {
            $monetization->activateProForPayment($payment);
        } elseif ($status === 'canceled') {
            $payment->update(['status' => 'canceled']);
        }

        return response()->json(['ok' => true]);
    }
}
