<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class YooKassaService
{
    public function isLiveConfigured(): bool
    {
        $mode = config('services.yookassa.mode', 'auto');
        $shopId = config('services.yookassa.shop_id');
        $secretKey = config('services.yookassa.secret_key');

        return $mode !== 'mock' && !empty($shopId) && !empty($secretKey);
    }

    public function createPayment(Payment $payment, string $description, string $returnUrl): array
    {
        if (!$this->isLiveConfigured()) {
            return [
                'external_id' => 'mock_' . Str::uuid(),
                'status' => 'pending',
                'confirmation_url' => route('billing.mock_checkout', $payment),
            ];
        }

        $apiUrl = rtrim(config('services.yookassa.api_url', 'https://api.yookassa.ru/v3'), '/');
        $shopId = (string) config('services.yookassa.shop_id');
        $secretKey = (string) config('services.yookassa.secret_key');

        $payload = [
            'amount' => [
                'value' => number_format((float) $payment->amount, 2, '.', ''),
                'currency' => 'RUB',
            ],
            'capture' => true,
            'confirmation' => [
                'type' => 'redirect',
                'return_url' => $returnUrl,
            ],
            'description' => $description,
            'metadata' => [
                'local_payment_id' => (string) $payment->id,
                'user_id' => (string) $payment->user_id,
            ],
        ];

        try {
            $response = Http::withBasicAuth($shopId, $secretKey)
                ->withHeaders([
                    'Idempotence-Key' => (string) Str::uuid(),
                ])
                ->timeout(20)
                ->post("{$apiUrl}/payments", $payload);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Сетевая ошибка при обращении к API ЮKassa: ' . $e->getMessage(), 0, $e);
        }

        if (!$response->successful()) {
            $errorDetail = $response->json('description') ?? $response->body();
            throw new \RuntimeException('Ошибка создания платежа в ЮKassa: ' . $errorDetail);
        }

        $json = $response->json();

        if (empty($json['id']) || empty($json['confirmation']['confirmation_url'])) {
            throw new \RuntimeException('Некорректный ответ от API ЮKassa: отсутствует ID или ссылка на подтверждение.');
        }

        return [
            'external_id' => $json['id'],
            'status' => $json['status'] ?? 'pending',
            'confirmation_url' => $json['confirmation']['confirmation_url'],
        ];
    }

    public function fetchPaymentStatus(string $externalId): string
    {
        if (!$this->isLiveConfigured()) {
            return 'pending';
        }

        $apiUrl = rtrim(config('services.yookassa.api_url', 'https://api.yookassa.ru/v3'), '/');
        $shopId = (string) config('services.yookassa.shop_id');
        $secretKey = (string) config('services.yookassa.secret_key');

        try {
            $response = Http::withBasicAuth($shopId, $secretKey)
                ->timeout(20)
                ->get("{$apiUrl}/payments/{$externalId}");
        } catch (\Throwable $e) {
            throw new \RuntimeException('Сетевая ошибка при проверке статуса платежа в ЮKassa: ' . $e->getMessage(), 0, $e);
        }

        if (!$response->successful()) {
            $errorDetail = $response->json('description') ?? $response->body();
            throw new \RuntimeException('Ошибка получения статуса платежа из ЮKassa: ' . $errorDetail);
        }

        return (string) $response->json('status', 'pending');
    }
}
