<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SortsCatalog;
use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use App\Services\Catalog\CategoryTree;
use App\Services\Catalog\ProductTitleAttributes;
use App\Services\Pricing\PricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShopController extends Controller
{
    use SortsCatalog;

    public function __construct(private readonly CategoryTree $tree) {}

    public function index(Request $request): View
    {
        $request->validate([
            'category' => 'nullable|string|max:255',
            'occasion' => 'nullable|string|max:255',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'in_stock' => 'nullable|boolean',
            'sort' => 'nullable|string|max:40',
            'color' => 'nullable|string|max:40',
            'gender' => 'nullable|string|max:40',
        ]);
        $priced = app(PricingService::class)->catalogQuery(Product::active());
        $query = Product::query()->fromSub($priced, 'products')->with(['category', 'images', 'variants', 'optionGroups.values']);

        $categories = $this->tree->flat();

        // Category filter: resolve slug → id first, then filter on FK (uses index)
        // instead of whereHas which generates a correlated subquery. Choosing a
        // group also shows everything filed underneath it.
        $selectedCategory = null;
        if ($request->filled('category')) {
            $selectedCategory = $categories->firstWhere('slug', $request->category);
            $query->whereIn('category_id', $selectedCategory ? $selectedCategory->descendantIds() : [0]);
        }

        // Occasion filter: resolve slug → id, then join pivot table by ID.
        if ($request->filled('occasion')) {
            $occasionId = Occasion::active()->where('slug', $request->occasion)->value('id');
            $query->whereIn('id', DB::table('product_occasion')
                ->where('occasion_id', $occasionId)
                ->select('product_id'));
        }

        $this->applyPriceRange($query, $request);

        if ($request->boolean('in_stock')) {
            $query->where('in_stock', true);
        }

        // Colour and gender facets come from the products' own titles; options
        // are read across the un-filtered catalogue, matching how the shop page
        // opens before a section is chosen.
        [$colors, $genders, $colorCounts] = $this->facets();
        ProductTitleAttributes::apply($query, $this->validatedColor($colors), $this->validatedGender($genders));

        $this->applySort($query, (string) $request->input('sort', ''), fn (Builder $query) => $query
            ->orderByRaw('(SELECT display_order FROM categories WHERE categories.id = products.category_id)')
            ->orderBy('display_order')
            ->latest());

        $products = $query->paginate(config('site.per_page', 12))->withQueryString();

        // Sidebar data is static — cache it so it doesn't re-query on every filter change.
        $occasions = Cache::remember('active_occasions', 3600, fn () => Occasion::active()->orderBy('display_order')->get()
        );

        $tree = $this->tree->tree();

        return view('pages.shop', compact(
            'products', 'categories', 'occasions', 'tree', 'selectedCategory', 'colors', 'genders', 'colorCounts'
        ));
    }

    /** Colour + gender choices across the active catalogue, from titles. */
    private function facets(): array
    {
        // Scanning every title is the slowest part of the shop page; it only changes with the catalogue, so the
        // cache key follows the active product count and latest edit (imports that bypass models included).
        $stamp = Product::active()->toBase()->selectRaw('count(*) as total, max(updated_at) as touched')->first();
        $key = 'shop_title_facets_v2:'.md5(($stamp->total ?? 0).'|'.($stamp->touched ?? ''));

        [$colors, $genders, $counts] = Cache::remember($key, 86400, function () {
            $titles = Product::active()->toBase()->pluck('title');

            return [ProductTitleAttributes::colors($titles)->values()->all(), ProductTitleAttributes::genders($titles)->values()->all(), ProductTitleAttributes::colorCounts($titles)];
        });

        return [collect($colors), collect($genders), $counts];
    }

    /** Colour requested by the shopper, only if the store carries it. */
    private function validatedColor($colors): ?string
    {
        $color = trim((string) request('color'));

        return $color !== '' && ($colors?->contains($color) ?? false) ? $color : null;
    }

    /** Gender requested by the shopper, only if the store carries it. */
    private function validatedGender($genders): ?string
    {
        $gender = trim((string) request('gender'));

        return $gender !== '' && ($genders?->contains($gender) ?? false) ? $gender : null;
    }
}
