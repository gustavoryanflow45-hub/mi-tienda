<?php

namespace App\Services\Assistant\Tools;

use App\Models\User;
use App\Services\Assistant\ProductSummary;
use App\Services\CatalogService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Busca en el catálogo público con los mismos filtros que la web y la API
 * (CatalogService). Solo productos a la venta.
 *
 * Si el texto completo no encuentra nada ("zapatillas negras running"), se
 * reintenta con cualquiera de sus palabras de 3+ letras, porque la búsqueda
 * es por subcadena del nombre y el cliente describe, no copia nombres.
 */
class SearchProductsTool implements AssistantTool
{
    public const MAX = 8;

    public const DEFAULT = 5;

    public function __construct(
        protected CatalogService $catalog,
        protected ProductSummary $summary,
    ) {}

    public function name(): string
    {
        return 'search_products';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Searches the products currently on sale in the store. Returns for each product: id, name, page url, '
                .'price charged (discount applied), original price when discounted, availability, whether it has sizes or colors, '
                .'rating, category, brand and shop. Use it whenever the customer looks for a product, asks what the store sells, '
                .'wants options within a budget, or asks for a recommendation or a comparison. Search by the product noun '
                .'in Spanish (e.g. "zapatillas", "mochila"), not by full sentences. Prices are in USD.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => [
                        'type' => ['string', 'null'],
                        'description' => 'One to three keywords that appear in the product name, preferably in Spanish. Null to list without text filter.',
                    ],
                    'category' => [
                        'type' => ['string', 'null'],
                        'description' => 'Category slug from list_categories (includes its subcategories), or null.',
                    ],
                    'min_price' => ['type' => ['number', 'null'], 'description' => 'Minimum base price in USD, or null.'],
                    'max_price' => ['type' => ['number', 'null'], 'description' => 'Maximum base price in USD, or null.'],
                    'sort' => [
                        'type' => 'string',
                        'enum' => ['relevance', 'price_asc', 'price_desc', 'popular', 'rating', 'newest'],
                        'description' => 'relevance (newest first) unless the customer asks for cheapest, most expensive, best sellers or best rated.',
                    ],
                    'limit' => [
                        'type' => 'integer',
                        'description' => 'How many products to return, from 1 to '.self::MAX.'. Use '.self::DEFAULT.' unless the customer needs more.',
                    ],
                ],
                'required' => ['query', 'category', 'min_price', 'max_price', 'sort', 'limit'],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $limit = max(1, min(self::MAX, (int) ($input['limit'] ?? self::DEFAULT)));
        $query = trim(mb_substr((string) ($input['query'] ?? ''), 0, 100));
        $sort = $input['sort'] ?? 'relevance';

        $filters = [
            'category' => is_string($input['category'] ?? null) ? $input['category'] : null,
            'min_price' => is_numeric($input['min_price'] ?? null) ? (float) $input['min_price'] : null,
            'max_price' => is_numeric($input['max_price'] ?? null) ? (float) $input['max_price'] : null,
            'sort' => in_array($sort, CatalogService::SORTS, true) ? $sort : 'newest',
        ];

        $results = $this->run($filters + ['q' => $query], $limit);
        $broadened = false;

        if ($results['total'] === 0 && ($words = $this->words($query)) !== []) {
            $results = $this->run($filters, $limit, $words);
            $broadened = $results['total'] > 0;
        }

        $data = [
            'total_matches' => $results['total'],
            'products' => $results['products'],
        ];

        if ($broadened) {
            $data['note'] = 'No product matched the full text; these match some of its words.';
        } elseif ($results['total'] === 0) {
            $data['note'] = 'No product on sale matches. Try another keyword, a broader category or no price limit.';
        }

        return $this->summary->wrap($data);
    }

    /** @param list<string> $anyWords */
    protected function run(array $filters, int $limit, array $anyWords = []): array
    {
        $query = $this->catalog->filter(ProductSummary::query(), $filters);

        if ($anyWords !== []) {
            $query->where(function (Builder $q) use ($anyWords) {
                foreach ($anyWords as $word) {
                    $q->orWhere(fn (Builder $w) => $w->search($word));
                }
            });
        }

        $total = (clone $query)->reorder()->count();

        return [
            'total' => $total,
            'products' => $query->limit($limit)->get()->map(fn ($p) => $this->summary->card($p))->all(),
        ];
    }

    /** Palabras de 3+ letras, sin repetir, como mucho 5. */
    protected function words(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) >= 3)));

        return count($words) > 1 ? array_slice($words, 0, 5) : [];
    }
}
