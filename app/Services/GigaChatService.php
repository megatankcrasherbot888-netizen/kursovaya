<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GigaChatService
{
    /**
     * Получение токена доступа GigaChat.
     *
     * @throws \RuntimeException
     */
    public function getAccessToken(bool $forceRefresh = false): string
    {
        $authKey = config('services.gigachat.auth_key');

        if (empty($authKey)) {
            throw new \RuntimeException('Ключ авторизации GigaChat (GIGACHAT_AUTH_KEY) не настроен в .env.');
        }

        $cleanKey = preg_replace('/^Basic\s+/i', '', trim($authKey));

        if (!$forceRefresh) {
            $cachedToken = Cache::get('gigachat_access_token');
            if (!empty($cachedToken)) {
                return $cachedToken;
            }
        }

        $oauthUrl = config('services.gigachat.oauth_url', 'https://ngw.devices.sberbank.ru:9443/api/v2/oauth');
        $verifySsl = (bool) config('services.gigachat.verify_ssl', false);
        $scope = config('services.gigachat.scope', 'GIGACHAT_API_PERS');

        $response = Http::asForm()
            ->withOptions(['verify' => $verifySsl])
            ->timeout(30)
            ->withHeaders([
                'Authorization' => 'Basic ' . $cleanKey,
                'RqUID' => (string) Str::uuid(),
                'Accept' => 'application/json',
            ])
            ->post($oauthUrl, [
                'scope' => $scope,
            ]);

        if ($response->failed()) {
            $body = $response->json();
            $errorMessage = $body['message']
                ?? $body['description']
                ?? $body['error_description']
                ?? ('HTTP Error ' . $response->status());

            throw new \RuntimeException('Ошибка авторизации GigaChat: ' . $errorMessage);
        }

        $accessToken = $response->json('access_token');
        if (empty($accessToken)) {
            throw new \RuntimeException('Не удалось получить access_token от GigaChat OAuth.');
        }

        $expiresAt = $response->json('expires_at');
        $ttl = $expiresAt
            ? max(60, (int) floor($expiresAt / 1000) - time() - 60)
            : 1500;

        Cache::put('gigachat_access_token', $accessToken, $ttl);

        return $accessToken;
    }

    /**
     * Отправка запроса к моделям GigaChat.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @throws \RuntimeException
     */
    public function chat(array $messages, float $temperature = 0.5, ?int $maxTokens = null): string
    {
        $token = $this->getAccessToken();
        $verifySsl = (bool) config('services.gigachat.verify_ssl', false);
        $apiUrl = config('services.gigachat.api_url', 'https://gigachat.devices.sberbank.ru/api/v1/chat/completions');
        $model = config('services.gigachat.model', 'GigaChat-2');

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens ?? (int) config('services.gigachat.max_tokens', 3500),
            'stream' => false,
        ];

        $response = Http::withToken($token)
            ->withOptions(['verify' => $verifySsl])
            ->timeout(90)
            ->post($apiUrl, $payload);

        if ($response->status() === 401) {
            $token = $this->getAccessToken(true);
            $response = Http::withToken($token)
                ->withOptions(['verify' => $verifySsl])
                ->timeout(90)
                ->post($apiUrl, $payload);
        }

        if ($response->failed()) {
            $body = $response->json();
            $errorMessage = $body['message']
                ?? $body['error']['message']
                ?? ('HTTP Error ' . $response->status());

            throw new \RuntimeException('GigaChat API error: ' . $errorMessage);
        }

        $content = $response->json('choices.0.message.content');

        if (empty($content)) {
            throw new \RuntimeException('Получен пустой ответ от сервиса GigaChat.');
        }

        return $content;
    }
}
