<?php

namespace App\Services\Assistant;

use App\Exceptions\AssistantUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * POST /v1/messages de Anthropic con el Http de Laravel (sin SDK).
 *
 * Un solo reintento ante 429, 5xx o conexión caída. Cualquier fallo termina
 * en AssistantUnavailableException con un mensaje genérico. Al log solo van
 * el estado HTTP y el tipo de error de Anthropic: nunca la clave, el cuerpo
 * enviado (lleva el texto del cliente) ni el recibido.
 */
class AnthropicClient
{
    public function configured(): bool
    {
        return filled(config('assistant.api_key'));
    }

    /** @return array<string, mixed> la respuesta de la API, decodificada */
    public function createMessage(array $payload): array
    {
        if (! $this->configured()) {
            throw new AssistantUnavailableException;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => config('assistant.api_key'),
                'anthropic-version' => config('assistant.api_version'),
            ])
                ->acceptJson()
                ->asJson()
                ->timeout(config('assistant.timeout'))
                ->retry(2, config('assistant.retry_sleep_ms'), fn ($e) => $this->retryable($e), throw: false)
                ->post(config('assistant.api_url'), $payload);
        } catch (ConnectionException) {
            Log::warning('assistant.api_unreachable');

            throw new AssistantUnavailableException;
        }

        if ($response->failed() || ! is_array($response->json())) {
            Log::warning('assistant.api_error', [
                'status' => $response->status(),
                'type' => $response->json('error.type'),
            ]);

            throw new AssistantUnavailableException;
        }

        return $response->json();
    }

    protected function retryable(mixed $e): bool
    {
        if ($e instanceof ConnectionException) {
            return true;
        }

        return $e instanceof RequestException
            && ($e->response->status() === 429 || $e->response->serverError());
    }
}
