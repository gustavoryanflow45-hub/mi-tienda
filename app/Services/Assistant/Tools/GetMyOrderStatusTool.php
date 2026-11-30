<?php

namespace App\Services\Assistant\Tools;

use App\Models\User;
use App\Services\Assistant\OrderSummary;
use InvalidArgumentException;

/**
 * Estado y seguimiento de un pedido pagado del usuario, por su código (el
 * que el cliente ve en Mis pedidos). No hay búsqueda por id: un id se puede
 * adivinar. Un código de otra cuenta, inexistente o de un pedido sin pagar
 * dan el mismo error, así que no se confirma que exista.
 */
class GetMyOrderStatusTool implements AssistantTool
{
    public const NOT_FOUND = 'No paid order with that code was found in this account. '
        .'Ask the customer to copy the code exactly as it appears in "My orders".';

    public function __construct(protected OrderSummary $summary) {}

    public function name(): string
    {
        return 'get_my_order_status';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Returns the status and tracking of one paid order of the customer in this conversation, by its order '
                .'code (it looks like ORD-20261105-1A2B3C): delivery status, the date of each step (confirmed by the shop, at the '
                .'warehouse, dispatched, delivered), totals and items. Use the code exactly as the customer gives it.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'order_code' => [
                        'type' => 'string',
                        'description' => 'The order code, for example ORD-20261105-1A2B3C.',
                    ],
                ],
                'required' => ['order_code'],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $code = strtoupper(trim((string) ($input['order_code'] ?? '')));

        if ($code === '' || strlen($code) > 50) {
            throw new InvalidArgumentException(self::NOT_FOUND);
        }

        // Sin distinguir mayúsculas: los pedidos restaurados del backup pueden no venir en mayúsculas.
        $order = OrderSummary::query($user)->whereRaw('UPPER(code) = ?', [$code])->first()
            ?? throw new InvalidArgumentException(self::NOT_FOUND);

        return $this->summary->wrap(['order' => $this->summary->describe($order, withTracking: true)]);
    }
}
