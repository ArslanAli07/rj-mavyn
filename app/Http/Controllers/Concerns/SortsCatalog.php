<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Sort and price filters shared by the shop and category pages. The query must carry `catalog_price_minor`
 * (PricingService::catalogQuery wrapped in fromSub).
 */
trait SortsCatalog
{
    /** Storefront sort choices, in the order the sort control lists them. */
    public const SORTS = [
        'featured' => 'Recommended',
        'price-low' => 'Price: Low to High',
        'price-high' => 'Price: High to Low',
        'new' => 'Newest',
    ];

    private function applyPriceRange(Builder $query, Request $request): void
    {
        if ($request->filled('min_price')) {
            $query->where('catalog_price_minor', '>=', Money::minor(number_format((float) $request->min_price, 2, '.', '')));
        }
        if ($request->filled('max_price')) {
            $query->where('catalog_price_minor', '<=', Money::minor(number_format((float) $request->max_price, 2, '.', '')));
        }
    }

    /** Price sorts and "Newest"; anything else falls back to $default (the page's own recommended order). */
    private function applySort(Builder $query, string $sort, callable $default): void
    {
        match ($sort) {
            'price-low', 'price_asc' => $query->orderByRaw('catalog_price_minor IS NULL')->orderBy('catalog_price_minor', 'asc'),
            'price-high', 'price_desc' => $query->orderByRaw('catalog_price_minor IS NULL')->orderBy('catalog_price_minor', 'desc'),
            'new' => $query->orderByDesc('products.created_at')->orderByDesc('products.id'),
            default => $default($query),
        };
    }
}
