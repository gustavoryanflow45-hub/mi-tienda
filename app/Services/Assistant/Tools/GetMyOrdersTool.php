<?php

namespace App\Services\Assistant\Tools;

use App\Models\User;
use App\Services\Assistant\OrderSummary;

/**
 * Los últimos pedidos pagados del usuario (como mucho MAX). El usuario lo
 * pasa SupportAssistant desde la sesión o el token: el esquema no tiene un
 * campo para elegirlo.
 */
class GetMyOrdersTool implements AssistantTool
{
    public const MAX = 10;

    public const DEFAULT = 5;

    public function __construct(protected OrderSummary $summary) {}

    public function name(): string
    {
        return 'get_my_orders';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Lists the most recent paid orders of the customer in this conversation, newest first: code, dates, '
                .'delivery status, total and items (product, quantity, size/color, shop). Use it when the customer asks about '
                .'their orders without giving an order code, or to find the code of an order they describe. '
                .'Unpaid checkouts are not included.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'limit' => [
                        'type' => 'integer',
                        'description' => 'How many orders to return, from 1 to '.self::MAX.'. Use '.self::DEFAULT.' unless the customer needs more.',
                    ],
                ],
                'required' => ['limit'],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $limit = max(1, min(self::MAX, (int) ($input['limit'] ?? self::DEFAULT)));

        $orders = OrderSummary::query($user)->limit($limit)->get();

        if ($orders->isEmpty()) {
            return $this->summary->wrap(['orders' => [], 'note' => 'This account has no paid orders.']);
        }

        return $this->summary->wrap([
            'orders' => $orders->map(fn ($order) => $this->summary->describe($order))->all(),
        ]);
    }
}
