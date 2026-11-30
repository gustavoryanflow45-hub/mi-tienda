<?php

namespace Tests\Concerns;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

/**
 * Respuestas falsas de la API de Anthropic para los tests del asistente.
 * Nunca sale una petición real (preventStrayRequests).
 */
trait FakesAnthropic
{
    /** @var list<MessageLogged> */
    protected array $logged = [];

    protected function enableAssistant(): void
    {
        config(['assistant.api_key' => 'test-anthropic-key', 'assistant.retry_sleep_ms' => 0]);
        Http::preventStrayRequests();
    }

    /** Respuestas en orden, una por llamada. */
    protected function fakeAnthropic(array ...$responses): void
    {
        $sequence = Http::sequence();

        foreach ($responses as $response) {
            $sequence->push($response['body'], $response['status']);
        }

        Http::fake(['api.anthropic.com/*' => $sequence]);
    }

    /** La misma respuesta para todas las llamadas. */
    protected function fakeAnthropicAlways(array $response): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($response['body'], $response['status'])]);
    }

    protected function anthropicText(string $text, string $stopReason = 'end_turn'): array
    {
        return $this->anthropicMessage([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig-text'],
            ['type' => 'text', 'text' => $text],
        ], $stopReason);
    }

    protected function anthropicToolUse(string $topic, string $id = 'toolu_01'): array
    {
        return $this->anthropicMessage([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig-tool'],
            ['type' => 'tool_use', 'id' => $id, 'name' => 'get_store_policy', 'input' => ['topic' => $topic]],
        ], 'tool_use');
    }

    protected function anthropicError(int $status, string $type = 'api_error'): array
    {
        return ['status' => $status, 'body' => ['type' => 'error', 'error' => ['type' => $type, 'message' => 'Upstream failure']]];
    }

    protected function anthropicMessage(array $content, string $stopReason): array
    {
        return ['status' => 200, 'body' => [
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => $content,
            'stop_reason' => $stopReason,
            'usage' => [
                'input_tokens' => 120,
                'output_tokens' => 30,
                'cache_creation_input_tokens' => 0,
                'cache_read_input_tokens' => 900,
            ],
        ]];
    }

    /** Guarda todo lo que se escriba en el log durante el test. */
    protected function captureLogs(): void
    {
        Event::listen(MessageLogged::class, function (MessageLogged $event) {
            $this->logged[] = $event;
        });
    }

    protected function loggedText(): string
    {
        return json_encode(array_map(fn (MessageLogged $e) => [$e->level, $e->message, $e->context], $this->logged));
    }
}
