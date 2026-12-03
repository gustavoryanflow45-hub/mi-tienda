<?php

namespace App\Services\Assistant\Tools;

use App\Models\Category;
use App\Models\User;
use App\Services\Assistant\ProductSummary;

/**
 * Árbol de categorías activas (raíz y un nivel de subcategorías), con el
 * slug que search_products acepta como filtro. Sin parámetros.
 */
class ListCategoriesTool implements AssistantTool
{
    public function __construct(protected ProductSummary $summary) {}

    public function name(): string
    {
        return 'list_categories';
    }

    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Lists the store\'s active product categories with their subcategories and slugs. Use it when the '
                .'customer asks what kinds of products the store sells, or to get the slug to filter search_products by category.',
            'input_schema' => [
                'type' => 'object',
                'properties' => (object) [],
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    public function handle(User $user, array $input): string
    {
        $categories = Category::active()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->active()->orderBy('order')])
            ->orderBy('order')
            ->get()
            ->map(fn (Category $c) => [
                'name' => $c->name,
                'slug' => $c->slug,
                'subcategories' => $c->children->map(fn (Category $s) => ['name' => $s->name, 'slug' => $s->slug])->all(),
            ])
            ->all();

        return $this->summary->wrap(['categories' => $categories]);
    }
}
