<?php

namespace App\Services\Assistant;

use App\Http\Resources\V1\ProductDetailResource;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Str;

/**
 * Lo que el asistente puede saber de un producto, para SearchProductsTool,
 * GetProductDetailsTool y el contexto de la ficha que el cliente está
 * viendo.
 *
 * Solo productos a la venta (Product::scopeActive) y solo lo que ya enseña
 * la ficha pública: precio cobrado (finalPrice(), con el descuento), tallas y
 * colores con disponibilidad, descripción en texto plano, marca, categoría,
 * valoración y el nombre de la tienda. Nunca el costo (purchase_price), el
 * vendedor ni sus datos de contacto, ni las unidades exactas en stock (solo
 * in_stock / low_stock / out_of_stock).
 *
 * Nombre, descripción y tienda los escribe el vendedor: la salida va en
 * <product_data> y en JSON con JSON_HEX_TAG, así que un texto no puede
 * cerrar la etiqueta, y el system prompt dice que es dato.
 */
class ProductSummary
{
    public const CURRENCY = 'USD';

    /** Unidades a partir de las que deja de decirse "quedan pocas". */
    public const LOW_STOCK = 5;

    /** Tope de la descripción que llega al modelo. */
    public const DESCRIPTION_CHARS = 1500;

    /** Productos a la venta con lo que necesitan los resúmenes. */
    public static function query()
    {
        return Product::query()->active()->with(['category', 'brand', 'stocks', 'seller.shop']);
    }

    /** Tarjeta corta para un listado. */
    public function card(Product $product): array
    {
        $price = $product->finalPrice();
        $original = round((float) $product->unit_price, 2);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'url' => route('products.show', $product->slug),
            'price' => $price,
            'original_price' => $original > $price ? $original : null,
            'currency' => self::CURRENCY,
            'availability' => $this->availability((int) $product->stocks->sum('qty')),
            'has_sizes_or_colors' => $product->hasVariants(),
            'rating' => round((float) $product->rating, 1),
            'category' => $product->category?->name,
            'brand' => $product->brand?->name,
            'shop' => $product->seller?->shop?->name,
        ];
    }

    /** Ficha completa: la tarjeta más descripción y combinaciones. */
    public function detail(Product $product): array
    {
        $palette = config('variants.colors', []);
        $description = ProductDetailResource::plainText($product->description);

        return $this->card($product) + [
            'short_description' => filled($product->short_description) ? Str::limit(strip_tags($product->short_description), 300) : null,
            'description' => $description === null ? null : Str::limit($description, self::DESCRIPTION_CHARS),
            'unit' => $product->unit,
            'min_qty' => (int) ($product->min_qty ?: 1),
            'shipping_cost' => round((float) $product->shipping_cost, 2),
            'size_label' => $product->usesSizes() ? $product->sizeLabel() : null,
            'combinations' => collect($product->stockMap())->map(function ($entry, $variation) use ($palette) {
                ['size' => $size, 'color' => $color] = ProductStock::parseVariant((string) $variation);

                return [
                    'size' => $size,
                    'color' => $color === null ? null : __($palette[$color]['label'] ?? ucfirst($color)),
                    'price' => $entry['price'],
                    'availability' => $this->availability($entry['qty']),
                ];
            })->values()->all(),
        ];
    }

    protected function availability(int $qty): string
    {
        return match (true) {
            $qty <= 0 => 'out_of_stock',
            $qty <= self::LOW_STOCK => 'low_stock',
            default => 'in_stock',
        };
    }

    public function wrap(array $data): string
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return "<product_data>\n{$json}\n</product_data>";
    }
}
