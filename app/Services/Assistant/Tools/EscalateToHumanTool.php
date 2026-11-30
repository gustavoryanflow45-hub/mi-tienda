<?php

namespace App\Services\Assistant\Tools;

use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Pasa la conversación a una persona del equipo de soporte.
 *
 * No escribe nada: deja el pedido de escalamiento en requested() y
 * SupportAssistant lo aplica en la misma transacción que guarda la
 * respuesta, así que si la API de Anthropic falla después no queda nada a
 * medias. Luego avisa a los admins con support.view y lo audita.
 *
 * Tope: config('assistant.max_escalations_per_day') por usuario y día.
 */
class EscalateToHumanTool implements AssistantTool
{
    public const LIMIT_REACHED = 'This account reached the daily limit of escalations. Tell the customer to write to '
        .'soporte@gustore.com with the order code and a description of the problem.';

    /** @var array{reason: string, summary: string}|null */
    protected ?array $requested = null;

    public function name(): string
    {
        return 'escalate_to_human';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Hands this conversation to a person on the guStore support team, who will write to the customer\'s '
                .'account email. Use it only when the customer asks to talk to a person, or when the problem needs a person and '
                .'the customer agrees: an unrecognized or duplicate charge, a paid order that never arrived, a shop that does not '
                .'answer a return, or an account problem the policies cannot solve. After calling it, the conversation ends.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'reason' => [
                        'type' => 'string',
                        'enum' => SupportConversation::REASONS,
                        'description' => 'The kind of problem.',
                    ],
                    'summary' => [
                        'type' => 'string',
                        'description' => 'One to three neutral sentences for the support agent, in Spanish: what happened and '
                            .'the order code if there is one. Never include passwords, card numbers or bank details.',
                    ],
                ],
                'required' => ['reason', 'summary'],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $reason = $input['reason'] ?? null;
        $summary = trim((string) ($input['summary'] ?? ''));

        if (! is_string($reason) || ! in_array($reason, SupportConversation::REASONS, true)) {
            throw new InvalidArgumentException('Unknown reason. Use one of: '.implode(', ', SupportConversation::REASONS).'.');
        }

        if ($summary === '') {
            throw new InvalidArgumentException('The summary is required.');
        }

        if ($this->requested === null) {
            $today = SupportConversation::query()
                ->where('user_id', $user->id)
                ->where('escalated_at', '>=', now()->startOfDay())
                ->count();

            if ($today >= (int) config('assistant.max_escalations_per_day')) {
                throw new InvalidArgumentException(self::LIMIT_REACHED);
            }

            $this->requested = ['reason' => $reason, 'summary' => Str::limit($summary, 497)];
        }

        return 'Escalation registered. The system shows the customer the confirmation, so just close the conversation '
            .'briefly. Do not promise a response time and do not ask for more data.';
    }

    /** @return array{reason: string, summary: string}|null */
    public function requested(): ?array
    {
        return $this->requested;
    }
}
