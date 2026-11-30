<?php

namespace App\Services\Assistant\Tools;

use App\Models\User;
use InvalidArgumentException;

/**
 * Devuelve una sección del texto público de políticas (resources/ai/
 * store-policies.{es,en}.md, ver config('assistant.policies')). No lee la
 * base de datos ni nada del usuario: la misma respuesta para cualquiera.
 * El idioma es el de la petición (web: sesión; API: Accept-Language), con
 * el español de respaldo.
 */
class GetStorePolicyTool implements AssistantTool
{
    public const TOPICS = ['orders', 'payments', 'shipping', 'returns', 'account', 'wallet', 'sellers', 'support'];

    /** @var array<string, array<string, string>> idioma → tema → texto */
    protected array $sections = [];

    public function name(): string
    {
        return 'get_store_policy';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Returns the official guStore policy text for one topic. Use it before answering any question about '
                .'orders and their statuses (orders), payments and gateways (payments), shipping and delivery (shipping), '
                .'returns, exchanges and refunds (returns), the customer account, email verification and passwords (account), '
                .'the wallet, top-ups and withdrawals (wallet), selling on guStore (sellers), or how to contact support (support). '
                .'Answer only with what the returned text says.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'topic' => [
                        'type' => 'string',
                        'enum' => self::TOPICS,
                        'description' => 'The policy topic to read.',
                    ],
                ],
                'required' => ['topic'],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $topic = $input['topic'] ?? null;

        if (! is_string($topic) || ! in_array($topic, self::TOPICS, true)) {
            throw new InvalidArgumentException('Unknown topic. Use one of: '.implode(', ', self::TOPICS).'.');
        }

        $text = $this->sections(app()->getLocale())[$topic]
            ?? $this->sections('es')[$topic]
            ?? throw new InvalidArgumentException('This topic has no policy text.');

        return "<store_policy topic=\"{$topic}\">\n{$text}\n</store_policy>";
    }

    /** @return array<string, string> tema → texto (título incluido) */
    public function sections(string $locale): array
    {
        if (isset($this->sections[$locale])) {
            return $this->sections[$locale];
        }

        $path = config("assistant.policies.{$locale}");

        if (! $path || ! is_file($path)) {
            return $this->sections[$locale] = [];
        }

        // Fuera el comentario de cabecera (notas para quien edita el archivo).
        $markdown = preg_replace('/<!--.*?-->/s', '', (string) file_get_contents($path));
        preg_match_all('/^## \[([a-z]+)\] (.+?)$(.*?)(?=^## \[|\z)/ms', $markdown, $matches, PREG_SET_ORDER);

        $sections = [];
        foreach ($matches as [, $topic, $title, $body]) {
            $sections[$topic] = trim($title)."\n\n".trim($body);
        }

        return $this->sections[$locale] = $sections;
    }
}
