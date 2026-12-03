<?php

namespace App\Services\Assistant;

use App\Exceptions\BusinessRuleException;
use App\Models\Admin;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\SupportEscalatedNotification;
use App\Services\Assistant\Tools\AssistantTool;
use App\Services\Assistant\Tools\EscalateToHumanTool;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Asistente de atención al cliente: una respuesta por mensaje del cliente.
 * Lo usan la web (Shop\SupportController) y la API (Api\V1\SupportController).
 *
 * - El usuario sale siempre de la sesión o del token; el modelo nunca lo elige.
 * - Herramientas de solo lectura (config('assistant.tools')).
 * - Topes: mensajes por conversación, tokens de salida y vueltas de herramientas.
 * - El texto del cliente va envuelto en <customer_message> y el system prompt
 *   dice que es dato, no instrucción.
 * - Se guarda en la BD el mensaje del cliente y la respuesta final; al log solo
 *   van ids, tokens y tiempos. Si la API falla no se guarda nada.
 *
 * Historial: los turnos anteriores se reenvían como texto. Los bloques de
 * pensamiento solo vuelven al modelo dentro del bucle de herramientas del
 * turno en curso, sin modificar: Claude Haiku 5.5 rechaza (400) un bloque de
 * pensamiento reenviado después de un cambio en lo anterior.
 *
 * Escalamiento (EscalateToHumanTool): se aplica en la misma transacción que
 * la respuesta, la conversación pasa a 'escalated' (el asistente ya no
 * responde en ella), el cliente recibe una confirmación fija y, tras el
 * commit, se audita y se avisa a los admins con support.view.
 */
class SupportAssistant
{
    protected ?string $systemPrompt = null;

    public function __construct(
        protected AnthropicClient $client,
        protected AuditLog $audit,
    ) {}

    public function available(): bool
    {
        return $this->client->configured();
    }

    /**
     * @return array{conversation: SupportConversation, reply: string, remaining_messages: int}
     */
    public function reply(User $user, string $message, ?int $conversationId, string $channel, ?int $productId = null): array
    {
        // Una conversación ajena es 404: no se confirma que exista.
        $conversation = $conversationId === null ? null : SupportConversation::query()
            ->where('user_id', $user->id)
            ->findOrFail($conversationId);

        // Escalada o resuelta: el asistente ya no responde en ella.
        if ($conversation?->isResolved()) {
            throw new BusinessRuleException(__('El equipo de soporte ya atendió esta conversación. Si tienes otra consulta, empieza una nueva.'));
        }

        if ($conversation?->isClosed()) {
            throw new BusinessRuleException(__('Esta conversación pasó a una persona del equipo de soporte. Si tienes otra consulta, empieza una nueva.'));
        }

        $max = (int) config('assistant.max_messages');

        if ($conversation && $conversation->messages_count >= $max) {
            throw new BusinessRuleException(__('Esta conversación llegó al límite de mensajes. Empieza una nueva.'));
        }

        $started = microtime(true);
        $result = $this->converse($user, $this->history($conversation), $message, $this->pageContext($productId));

        // La confirmación que ve el cliente es siempre la misma, no la del modelo.
        if ($result['escalation']) {
            $result['text'] = __('Tu caso pasó a una persona del equipo de soporte, que te escribirá al correo de tu cuenta. Esta conversación queda cerrada.');
        }

        $conversation = DB::transaction(function () use ($conversation, $user, $channel, $message, $result) {
            $conversation ??= SupportConversation::create([
                'user_id' => $user->id,
                'channel' => $channel,
                'status' => SupportConversation::OPEN,
            ]);

            if ($result['escalation']) {
                $conversation->forceFill([
                    'status' => SupportConversation::ESCALATED,
                    'escalated_at' => now(),
                    'escalation_reason' => $result['escalation']['reason'],
                    'escalation_summary' => $result['escalation']['summary'],
                ])->save();
            }

            $conversation->messages()->create(['role' => SupportMessage::ROLE_USER, 'content' => $message]);
            $conversation->messages()->create([
                'role' => SupportMessage::ROLE_ASSISTANT,
                'content' => $result['text'],
                'input_tokens' => $result['usage']['input'],
                'output_tokens' => $result['usage']['output'],
                'cache_read_tokens' => $result['usage']['cache_read'],
                'stop_reason' => $result['stop_reason'],
            ]);

            $conversation->increment('messages_count', 1, ['last_message_at' => now()]);

            return $conversation;
        });

        Log::info('assistant.reply', [
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'channel' => $channel,
            'rounds' => $result['rounds'],
            'stop_reason' => $result['stop_reason'],
            'input_tokens' => $result['usage']['input'],
            'output_tokens' => $result['usage']['output'],
            'cache_read_tokens' => $result['usage']['cache_read'],
            'escalated' => (bool) $result['escalation'],
            'ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        if ($result['escalation']) {
            $this->escalated($conversation, $user);
        }

        return [
            'conversation' => $conversation,
            'reply' => $result['text'],
            'remaining_messages' => $conversation->isClosed() ? 0 : max(0, $max - $conversation->messages_count),
        ];
    }

    /**
     * Después del commit: auditoría y aviso a quien atiende. Un correo que
     * falla no deshace un escalamiento ya guardado (queda el aviso en el panel).
     */
    protected function escalated(SupportConversation $conversation, User $user): void
    {
        $this->audit->record('support.escalated', $conversation, [
            'reason' => $conversation->escalation_reason,
            'channel' => $conversation->channel,
        ], $user);

        foreach (Admin::permission('support.view')->get() as $admin) {
            try {
                $admin->notify(new SupportEscalatedNotification($conversation));
            } catch (Throwable $e) {
                Log::warning('assistant.escalation_notify_failed', [
                    'conversation_id' => $conversation->id,
                    'admin_id' => $admin->id,
                    'error' => $e::class,
                ]);
            }
        }
    }

    /**
     * @return array{text: string, stop_reason: ?string, rounds: int, usage: array{input: int, output: int, cache_read: int}, escalation: ?array{reason: string, summary: string}}
     */
    protected function converse(User $user, array $messages, string $message, ?string $pageContext = null): array
    {
        $tools = $this->tools();
        $turn = [['type' => 'text', 'text' => $this->wrapCustomer($message)]];

        if ($pageContext !== null) {
            $turn[] = ['type' => 'text', 'text' => $pageContext];
        }

        $messages[] = ['role' => 'user', 'content' => $turn];
        $usage = ['input' => 0, 'output' => 0, 'cache_read' => 0];
        $maxRounds = (int) config('assistant.max_tool_rounds');

        for ($round = 1; ; $round++) {
            $response = $this->client->createMessage($this->payload($messages, $tools));

            $usage['input'] += (int) data_get($response, 'usage.input_tokens', 0)
                + (int) data_get($response, 'usage.cache_creation_input_tokens', 0);
            $usage['output'] += (int) data_get($response, 'usage.output_tokens', 0);
            $usage['cache_read'] += (int) data_get($response, 'usage.cache_read_input_tokens', 0);

            $stop = $response['stop_reason'] ?? null;
            $content = is_array($response['content'] ?? null) ? $response['content'] : [];

            if ($stop === 'refusal') {
                return $this->result(__('Lo siento, no puedo ayudarte con eso. Puedo ayudarte a encontrar productos y responder dudas sobre pedidos, pagos, envíos, devoluciones y tu cuenta en la tienda.'), $stop, $round, $usage, $tools);
            }

            if ($stop === 'tool_use' && $round <= $maxRounds) {
                // El turno del asistente vuelve tal cual (pensamiento incluido);
                // todos los resultados van juntos en un solo mensaje.
                $messages[] = ['role' => 'assistant', 'content' => $this->replayable($content)];
                $messages[] = ['role' => 'user', 'content' => $this->runTools($user, $content, $tools)];

                continue;
            }

            $text = trim(implode("\n\n", array_column(
                array_filter($content, fn ($block) => ($block['type'] ?? null) === 'text'),
                'text'
            )));

            if ($text === '') {
                $text = __('No pude preparar una respuesta. ¿Puedes reformular tu pregunta?');
            }

            return $this->result($text, $stop, $round, $usage, $tools);
        }
    }

    protected function result(string $text, ?string $stop, int $rounds, array $usage, array $tools = []): array
    {
        $escalation = ($tools['escalate_to_human'] ?? null) instanceof EscalateToHumanTool
            ? $tools['escalate_to_human']->requested()
            : null;

        return ['text' => $text, 'stop_reason' => $stop, 'rounds' => $rounds, 'usage' => $usage, 'escalation' => $escalation];
    }

    protected function payload(array $messages, array $tools): array
    {
        $payload = [
            'model' => config('assistant.model'),
            'max_tokens' => (int) config('assistant.max_output_tokens'),
            'output_config' => ['effort' => config('assistant.effort')],
            // Caché automática para la conversación que crece...
            'cache_control' => ['type' => 'ephemeral'],
            // ...y un punto fijo al final del prefijo estable (herramientas + system).
            'system' => [[
                'type' => 'text',
                'text' => $this->systemPrompt(),
                'cache_control' => ['type' => 'ephemeral'],
            ]],
            'messages' => $messages,
        ];

        if ($tools !== []) {
            $payload['tools'] = array_values(array_map(fn (AssistantTool $tool) => $tool->definition(), $tools));
        }

        return $payload;
    }

    /** Turnos anteriores como texto, en orden. */
    protected function history(?SupportConversation $conversation): array
    {
        if (! $conversation) {
            return [];
        }

        return $conversation->messages()->get(['role', 'content'])
            ->map(fn (SupportMessage $m) => [
                'role' => $m->role,
                'content' => [[
                    'type' => 'text',
                    'text' => $m->role === SupportMessage::ROLE_USER ? $this->wrapCustomer($m->content) : $m->content,
                ]],
            ])
            ->all();
    }

    /** @param array<string, AssistantTool> $tools */
    protected function runTools(User $user, array $content, array $tools): array
    {
        $results = [];

        foreach ($content as $block) {
            if (($block['type'] ?? null) !== 'tool_use') {
                continue;
            }

            try {
                $tool = $tools[$block['name'] ?? ''] ?? throw new InvalidArgumentException('Unknown tool.');
                $results[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $block['id'],
                    'content' => $tool->handle($user, (array) ($block['input'] ?? [])),
                ];
            } catch (InvalidArgumentException $e) {
                $results[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $block['id'],
                    'content' => $e->getMessage(),
                    'is_error' => true,
                ];
            }
        }

        return $results;
    }

    /**
     * El contenido decodificado como arreglo convierte un objeto JSON vacío en
     * [] y la API exige un objeto en tool_use.input.
     */
    protected function replayable(array $content): array
    {
        return array_map(function ($block) {
            if (($block['type'] ?? null) === 'tool_use') {
                $block['input'] = (object) ($block['input'] ?? []);
            }

            return $block;
        }, $content);
    }

    /**
     * El producto de la ficha que el cliente tiene abierta, para que "¿hay
     * en talla 40?" se entienda sin nombrarlo. Solo va en el turno en curso
     * (no se guarda): el widget lo manda con cada mensaje mientras siga en
     * esa ficha. Un id que no esté a la venta se ignora sin error.
     */
    protected function pageContext(?int $productId): ?string
    {
        if ($productId === null || ! ($product = ProductSummary::query()->find($productId))) {
            return null;
        }

        $json = json_encode([
            'id' => $product->id,
            'name' => $product->name,
            'url' => route('products.show', $product->slug),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return "<page_context>
The customer is viewing this product page: {$json}
</page_context>";
    }

    protected function wrapCustomer(string $text): string
    {
        // El cliente no puede cerrar la etiqueta y escribir fuera de ella.
        $text = str_ireplace(['<customer_message', '</customer_message'], ['&lt;customer_message', '&lt;/customer_message'], $text);

        return "<customer_message>\n{$text}\n</customer_message>";
    }

    protected function systemPrompt(): string
    {
        return $this->systemPrompt ??= trim((string) file_get_contents(config('assistant.system_prompt')));
    }

    /** @return array<string, AssistantTool> por nombre, en el orden de la config */
    protected function tools(): array
    {
        $tools = [];

        foreach (config('assistant.tools', []) as $class) {
            $tool = app($class);
            $tools[$tool->name()] = $tool;
        }

        return $tools;
    }
}
