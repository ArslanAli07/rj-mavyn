<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Seo\StructuredDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Search Console verification, merchant listing data and query batching on storefront pages. */
class StorefrontPerformanceSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('theme_selection')->where('id', 1)->update(['active_theme' => 'rjleather.theme-storefront']);
    }

    private function catalog(int $count): Category
    {
        $category = Category::create(['name' => 'Jackets', 'slug' => 'jackets', 'is_active' => true]);
        for ($i = 1; $i <= $count; $i++) {
            $product = Product::create(['category_id' => $category->id, 'title' => 'Jacket '.$i, 'slug' => 'jacket-'.$i, 'sku' => 'J'.$i,
                'price' => 100 + $i, 'is_active' => true, 'in_stock' => true]);
            $product->variants()->create(['name' => 'Regular', 'weight' => 'Regular', 'price' => 100 + $i, 'is_default' => true, 'is_active' => true]);
        }

        return $category;
    }

    private function productNode(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        foreach ($matches[1] as $json) {
            foreach (json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@graph'] as $node) {
                if ($node['@type'] === 'Product') {
                    return $node;
                }
            }
        }
        $this->fail('No Product structured data.');
    }

    public function test_verification_tags_print_only_configured_safe_tokens(): void
    {
        $this->get('/')->assertOk()->assertDontSee('google-site-verification', false);

        config(['services.search_console.google' => 'abc-DEF_123', 'services.search_console.bing' => 'B1NG']);
        $this->get('/')->assertOk()
            ->assertSee('<meta name="google-site-verification" content="abc-DEF_123">', false)
            ->assertSee('<meta name="msvalidate.01" content="B1NG">', false);

        config(['services.search_console.google' => '"><script>x</script>']);
        $this->get('/')->assertOk()->assertDontSee('google-site-verification', false);
    }

    public function test_product_offer_carries_shipping_and_return_policy_from_store_facts(): void
    {
        $this->catalog(1);
        Setting::set('fit_window_days', '21');

        $offer = $this->productNode($this->get(route('product.show', 'jacket-1'))->assertOk()->getContent())['offers'];

        $shipping = $offer['shippingDetails'];
        // A 101.00 piece is under the free-shipping threshold, so it carries the flat per-order fee.
        $this->assertSame(50, $shipping['shippingRate']['value']);
        $this->assertContains('US', $shipping['shippingDestination']['addressCountry']);
        $this->assertSame([10, 15], [$shipping['deliveryTime']['handlingTime']['minValue'], $shipping['deliveryTime']['handlingTime']['maxValue']]);
        $this->assertSame([3, 10], [$shipping['deliveryTime']['transitTime']['minValue'], $shipping['deliveryTime']['transitTime']['maxValue']]);

        $returns = $offer['hasMerchantReturnPolicy'];
        $this->assertSame('https://schema.org/MerchantReturnFiniteReturnWindow', $returns['returnPolicyCategory']);
        $this->assertSame(21, $returns['merchantReturnDays']);
        $this->assertSame(route('returns'), $returns['url']);
        $this->assertLessThanOrEqual(50, count($returns['applicableCountry']));
        $this->assertContains('US', $returns['applicableCountry']);
        $this->assertArrayNotHasKey('returnFees', $returns, 'Fees are only stated when the store has set them.');

        Setting::set('return_fees', 'customer');
        app()->forgetInstance(StructuredDataService::class);
        $returns = $this->productNode($this->get(route('product.show', 'jacket-1'))->getContent())['offers']['hasMerchantReturnPolicy'];
        $this->assertSame('https://schema.org/ReturnFeesCustomerResponsibility', $returns['returnFees']);
        $this->assertEquals(25, $returns['restockingFee']);

        Setting::set('free_shipping_over', '100');
        app()->forgetInstance(StructuredDataService::class);
        $offer = $this->productNode($this->get(route('product.show', 'jacket-1'))->getContent())['offers'];
        $this->assertSame(0, $offer['shippingDetails']['shippingRate']['value'], 'A piece at or over the threshold ships free on its own.');
    }

    public function test_made_to_measure_products_are_marked_non_returnable(): void
    {
        $customize = Category::create(['name' => 'Customize', 'slug' => 'customize', 'is_active' => true]);
        $fashion = Category::create(['name' => 'Fashion', 'slug' => 'customize-fashion', 'parent_id' => $customize->id, 'is_active' => true]);
        $product = Product::create(['category_id' => $fashion->id, 'title' => 'Custom Jacket', 'slug' => 'custom-jacket', 'sku' => 'CJ', 'price' => 399, 'is_active' => true, 'in_stock' => true]);
        $product->variants()->create(['name' => 'Regular', 'weight' => 'Regular', 'price' => 399, 'is_default' => true, 'is_active' => true]);

        $returns = $this->productNode($this->get(route('product.show', 'custom-jacket'))->assertOk()->getContent())['offers']['hasMerchantReturnPolicy'];
        $this->assertSame('https://schema.org/MerchantReturnNotPermitted', $returns['returnPolicyCategory']);
        $this->assertArrayNotHasKey('merchantReturnDays', $returns);
    }

    public function test_business_day_ranges_parse_lead_times(): void
    {
        $this->assertSame([10, 15], StructuredDataService::businessDays('10–15 working days'));
        $this->assertSame([15, 20], StructuredDataService::businessDays('3–4 weeks'));
        $this->assertSame([7, 7], StructuredDataService::businessDays('7 days'));
        $this->assertNull(StructuredDataService::businessDays('soon'));
    }

    public function test_listing_queries_do_not_grow_with_the_number_of_products(): void
    {
        $category = $this->catalog(4);
        $count = function () use ($category) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('category.show', $category->slug))->assertOk();

            return count(DB::getQueryLog());
        };
        $count(); // warm caches
        $few = $count();

        for ($i = 5; $i <= 16; $i++) {
            $product = Product::create(['category_id' => $category->id, 'title' => 'Jacket '.$i, 'slug' => 'jacket-'.$i, 'price' => 100 + $i, 'is_active' => true, 'in_stock' => true]);
            $product->variants()->create(['name' => 'Regular', 'weight' => 'Regular', 'price' => 100 + $i, 'is_default' => true, 'is_active' => true]);
        }
        $count();
        $many = $count();

        $this->assertLessThanOrEqual($few + 3, $many, "Category page went from {$few} to {$many} queries when products grew 4 → 16.");
    }

    public function test_settings_changes_are_visible_within_the_same_request_cycle(): void
    {
        $this->assertNull(setting('memo_probe'));
        Setting::set('memo_probe', 'one');
        $this->assertSame('one', setting('memo_probe'));
        DB::table('settings')->where('key', 'memo_probe')->update(['value' => 'two']);
        Cache::forget('all_settings');
        $this->assertSame('two', setting('memo_probe'));
    }
}
