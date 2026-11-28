<?php

namespace App\Console\Commands;

use App\Services\Catalog\CategoryTree;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sets products.display_order (the storefront's merchandising order: lower shows first) so each category opens with
 * its strongest pieces instead of arbitrary insertion order:
 *
 *   1. products with retouched studio photos (database/data/optimized-photos.json) before the rest;
 *   2. within those: featured, bestseller, sales, then richer galleries (more photos), then sellable (has a price);
 *   3. positions are interleaved across sibling categories, so a group page (e.g. all Men) alternates jackets,
 *      coats, gloves… rather than showing one sub-type for the first rows.
 *
 * Safe to re-run; --keep-manual leaves products an admin has already ordered (display_order > 0) untouched.
 */
class RankProductsCommand extends Command
{
    protected $signature = 'catalog:rank-products {--keep-manual : Only rank products whose display_order is still 0} {--dry-run}';

    protected $description = 'Order products so the best-presented pieces appear first in every category and slider';

    /** display_order at or above this means no retouched photography (ranked after every retouched product). */
    public const UNRANKED_OFFSET = 10000000;

    /** Positions are banded (position * BAND); within a band, categories follow the storefront menu order. */
    private const BAND = 1000;

    public function handle(CategoryTree $tree): int
    {
        $listPath = database_path(ImportOptimizedPhotosCommand::LIST);
        $optimized = is_file($listPath) ? json_decode(file_get_contents($listPath), true, 512, JSON_THROW_ON_ERROR) : [];
        if ($optimized === []) {
            $this->warn('No optimized photo list found; ranking by catalogue signals only.');
        }

        $gallery = DB::table('product_images')->selectRaw('product_id, count(*) as total')->groupBy('product_id')->pluck('total', 'product_id');
        $priced = DB::table('product_variants')->where('is_active', true)->whereNotNull('price')->distinct()->pluck('product_id')->flip();
        $products = DB::table('products')->get(['id', 'sku', 'category_id', 'is_featured', 'is_bestseller', 'sales_count', 'display_order']);

        $score = function (object $product) use ($optimized, $gallery, $priced): array {
            $photos = $optimized[$product->sku]['images'] ?? null;

            return [
                $photos === null ? 1 : 0,                           // retouched photography first
                $product->is_featured ? 0 : 1,
                $product->is_bestseller ? 0 : 1,
                -(int) $product->sales_count,
                -($photos ?? (int) ($gallery[$product->id] ?? 0)),  // fuller galleries
                isset($priced[$product->id]) ? 0 : 1,               // can be bought
                (int) $product->id,                                 // stable tiebreak
            ];
        };

        $menuOrder = $this->menuOrder($tree);
        $updates = [];
        foreach ($products->groupBy('category_id') as $categoryId => $siblings) {
            $ordered = $siblings->sortBy($score, SORT_REGULAR)->values();
            $slot = min(self::BAND - 1, $menuOrder[$categoryId] ?? self::BAND - 1);
            foreach ($ordered as $position => $product) {
                $retouched = isset($optimized[$product->sku]);
                // The same position in every category shares a band, so a group page interleaves its sub-categories
                // (in menu order: jackets before vests…) instead of listing one sub-type first.
                $updates[$product->id] = ($retouched ? 0 : self::UNRANKED_OFFSET) + $position * self::BAND + $slot + 1;
            }
        }

        $manual = $this->option('keep-manual') ? $products->where('display_order', '>', 0)->pluck('id')->flip() : collect();
        $changed = 0;
        if (! $this->option('dry-run')) {
            DB::transaction(function () use ($updates, $manual, &$changed) {
                foreach ($updates as $id => $order) {
                    if (! $manual->has($id)) {
                        $changed += DB::table('products')->where('id', $id)->where('display_order', '!=', $order)->update(['display_order' => $order]);
                    }
                }
            });
            foreach (['home_showcase_men-women', 'home_showcase_motogp-motorcycle', 'home_categories', 'home_products', 'featured_products', 'bestsellers', 'new_arrivals'] as $key) {
                Cache::forget($key);
            }
        }

        $this->info(sprintf('%d products ranked (%d with retouched photos), %d updated%s.',
            count($updates), $products->filter(fn ($p) => isset($optimized[$p->sku]))->count(), $changed, $this->option('dry-run') ? ' (dry run)' : ''));

        return self::SUCCESS;
    }

    /** Category id => position in a depth-first walk of the menu, siblings in the storefront's curated order. */
    private function menuOrder(CategoryTree $tree): array
    {
        $byParent = $tree->flat()->groupBy(fn ($category) => $category->parent_id ?? 0);
        $order = [];
        $walk = function (int $parent) use (&$walk, &$order, $byParent, $tree): void {
            $children = $byParent->get($parent, collect());
            foreach ($parent === 0 ? $children : $tree->orderSiblings($children) as $category) {
                $order[$category->id] = count($order);
                $walk($category->id);
            }
        };
        $walk(0);

        return $order;
    }
}
