<?php

namespace App\Services\Assistant\Tools;

use App\Models\User;
use App\Services\Assistant\ProductSummary;
use InvalidArgumentException;

/**
 * Ficha de un producto a la venta, por id o por slug (los dos son públicos:
 * salen en la URL de la ficha). Uno desactivado, sin publicar o inexistente
 * da el mismo error.
 */
class GetProductDetailsTool implements AssistantTool
{
    public const NOT_FOUND = 'No product on sale matches that reference. Use search_products to find it.';

    public function __construct(protected ProductSummary $summary) {}

    public function name(): string
    {
        return 'get_product_details';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Returns the full public details of one product on sale: price charged (discount applied), '
                .'description, brand, category, shop, rating, unit, minimum quantity, shipping cost, and every size/color '
                .'combination with its price and availability (in_stock, low_stock or out_of_stock). Use it before answering '
                .'about a specific product\'s sizes, colors, stock, materials, features or price, and to compare products.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'product' => [
                        'type' => 'string',
                        'description' => 'The product id (from search_products or the page context) or the slug at the end of its url.',
                    ],
                ],
                'required' => ['product'],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $reference = trim((string) ($input['product'] ?? ''));

        // Una URL entera también vale: se queda con lo último de la ruta.
        if (str_contains($reference, '/')) {
            $reference = basename(parse_url($reference, PHP_URL_PATH) ?: $reference);
        }

        if ($reference === '' || mb_strlen($reference) > 255) {
            throw new InvalidArgumentException(self::NOT_FOUND);
        }

        $product = ProductSummary::query()
            ->where(fn ($q) => ctype_digit($reference)
                ? $q->whereKey((int) $reference)->orWhere('slug', $reference)
                : $q->where('slug', $reference))
            ->first();

        if (! $product) {
            throw new InvalidArgumentException(self::NOT_FOUND);
        }

        return $this->summary->wrap(['product' => $this->summary->detail($product)]);
    }
}
