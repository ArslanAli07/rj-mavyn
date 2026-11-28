<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HomeSlide;
use App\Models\Product;
use App\Models\Testimonial;
use App\Services\Media\ContentMediaService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        /*
         * The landing page shows each group of the catalogue. The products of a
         * group live in the categories underneath it, so the group's own
         * products are collected across the whole branch.
         */
        $homeCategories = Category::active()
            ->where('show_on_homepage', true)
            ->whereNull('parent_id')
            ->orderBy('display_order')
            ->get();

        foreach ($homeCategories as $category) {
            $category->setRelation('products', $this->branchProducts($category));
        }

        $testimonials = Cache::remember('home_testimonials', 3600, fn () => Testimonial::featured()->orderBy('display_order')->take(6)->get()
        );

        $slides = Cache::remember('home_slides_list', 3600, fn () => HomeSlide::active()->orderBy('display_order')->get()
        );

        $galleryImages = app(ContentMediaService::class)->gallery();

        $showcase = [
            'men-women' => $this->showcaseProducts('men-women', [
                ['for-men', ['Jackets', 'Coats']],
                ['for-women', ['Jackets', 'Coats']],
            ]),
            'motogp-motorcycle' => $this->showcaseProducts('motogp-motorcycle', [
                ['motogp', ['Jackets', 'Race Suits']],
                ['motorcycle', ['Jackets', 'Race Suit']],
            ]),
        ];

        return view('pages.home', compact(
            'homeCategories', 'testimonials', 'slides', 'galleryImages', 'showcase'
        ));
    }

    /**
     * The products of a group and everything filed underneath it.
     */
    private function branchProducts(Category $category)
    {
        return Product::active()
            ->whereIn('category_id', $category->descendantIds())
            ->with(['category', 'images'])
            // Merchandising rank first (catalog:rank-products); flags only break ties.
            ->orderBy('display_order')
            ->orderByDesc('is_featured')
            ->orderByDesc('is_bestseller')
            ->latest()
            ->limit(12)
            ->get();
    }

    /**
     * Hero pieces for a mixed landing slider: jackets, coats and suits whose
     * studio photo is square (so the card tile is filled edge to edge), one per
     * model family, alternating between the sources. Only the ordered ids are
     * cached; the products themselves are always read fresh.
     *
     * @param  array<int, array{0: string, 1: array<int, string>}>  $sources  [parent slug, child category names]
     */
    private function showcaseProducts(string $key, array $sources, int $pool = 24)
    {
        $ids = Cache::remember('home_showcase_'.$key, 3600, function () use ($sources, $pool) {
            $lists = collect($sources)->map(function (array $source) {
                [$parentSlug, $childNames] = $source;
                $parent = Category::active()->where('slug', $parentSlug)->first();
                if (! $parent) {
                    return collect();
                }
                $categoryIds = Category::active()->where('parent_id', $parent->id)->whereIn('name', $childNames)->get()
                    ->flatMap(fn (Category $child) => $child->descendantIds())->unique()->values()->all();

                $seenFamilies = [];

                return Product::active()
                    ->whereIn('category_id', $categoryIds)
                    ->where(fn ($query) => $query->whereNotNull('main_image')->orWhereHas('mainImageUsages'))
                    // Bestsellers/featured pieces already have their own row; keep this one fresh.
                    ->where('is_bestseller', false)
                    ->where('is_featured', false)
                    ->orderBy('display_order')
                    ->orderByDesc('sales_count')
                    ->limit(80)
                    ->withExists('mainImageUsages')
                    ->get(['id', 'title', 'main_image'])
                    ->filter(function (Product $product) use (&$seenFamilies) {
                        if (! $product->main_image_usages_exists) {
                            $file = public_path((string) $product->main_image);
                            $size = is_file($file) ? @getimagesize($file) : false;
                            if (! $size || abs(($size[0] / max($size[1], 1)) - 1) > 0.05) {
                                return false;
                            }
                        }
                        // One product per model family ("Leon Haslam ...") keeps the row varied.
                        $family = strtolower(implode(' ', array_slice(preg_split('/\s+/', trim($product->title)), 0, 2)));
                        if (isset($seenFamilies[$family])) {
                            return false;
                        }

                        return $seenFamilies[$family] = true;
                    })
                    ->pluck('id')->values();
            });

            // Round-robin across the sources so neither side dominates.
            $mixed = collect();
            for ($i = 0, $max = $lists->max(fn ($list) => $list->count()) ?? 0; $i < $max && $mixed->count() < $pool; $i++) {
                foreach ($lists as $list) {
                    if (isset($list[$i])) {
                        $mixed->push($list[$i]);
                    }
                }
            }

            return $mixed->unique()->values()->all();
        });

        $products = Product::active()->whereIn('id', $ids)->with(['category', 'images'])->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $products[$id] ?? null)->filter()->values();
    }
}
