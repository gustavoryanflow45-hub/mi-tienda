<?php

namespace App\Services\Assistant;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lo que el asistente puede saber de los pedidos de un usuario, para
 * GetMyOrdersTool y GetMyOrderStatusTool.
 *
 * Solo pedidos del usuario autenticado y pagados (los checkouts abandonados
 * no cuentan). De cada pedido: código, fechas, estado de entrega, totales y
 * líneas (producto, cantidad, talla/color y tienda). Nunca la dirección ni
 * los datos de contacto, la referencia de pago, la pasarela ni nada del
 * vendedor salvo el nombre de la tienda.
 *
 * Los nombres de producto los escribe el vendedor: la salida va envuelta en
 * <order_data> y en JSON con JSON_HEX_TAG, así que un nombre no puede cerrar
 * la etiqueta.
 */
class OrderSummary
{
    public const CURRENCY = 'USD';

    /** Pedidos pagados del usuario, del más nuevo al más viejo. */
    public static function query(User $user): Builder
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('payment_status', 'paid')
            ->with(['orderDetails.product.category', 'orderDetails.seller.shop'])
            ->latest()
            ->orderByDesc('id');
    }

    /** @return array<string, mixed> */
    public function describe(Order $order, bool $withTracking = false): array
    {
        $summary = [
            'code' => $order->code,
            'ordered_at' => $order->created_at?->toIso8601String(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'delivery_status' => $order->delivery_status,
            'delivery_status_label' => delivery_status_label($order->delivery_status),
            'total' => (float) $order->grand_total,
            'currency' => self::CURRENCY,
            'items' => $order->orderDetails->map(fn (OrderDetail $line) => [
                'product' => $line->product_name ?: $line->product?->name,
                'quantity' => (int) $line->quantity,
                'variant' => $line->hasVariant() ? $line->variant_label : null,
                'shop' => $line->seller?->shop?->name,
            ])->values()->all(),
        ];

        if ($withTracking) {
            $summary['subtotal'] = (float) $order->subtotal;
            $summary['shipping'] = (float) $order->shipping_total;
            $summary['tax'] = (float) $order->tax_amount;
            $summary['tracking'] = [
                'confirmed_at' => $order->confirmed_at?->toIso8601String(),
                'warehouse_at' => $order->warehouse_at?->toIso8601String(),
                'dispatched_at' => $order->dispatched_at?->toIso8601String(),
                'delivered_at' => $order->delivered_at?->toIso8601String(),
            ];
        }

        return $summary;
    }

    public function wrap(array $data): string
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return "<order_data>\n{$json}\n</order_data>";
    }
}
