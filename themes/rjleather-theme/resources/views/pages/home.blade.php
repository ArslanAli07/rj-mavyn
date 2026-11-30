<x-app-layout :title="setting('site_name', config('site.name'))" page-key="home">
    @php
        $storeName = setting('site_name', config('site.name', 'RJ Motorbike'));
        $brandName = theme_setting('brand_name', 'RJ Motorbike');

        /*
         * The category tree is the store's structure, shared with the storefront
         * navigation. The landing page mirrors the reference layout: hero, a
         * bestselling carousel, category CTA cards, two more product carousels,
         * a ticker, the community strip and the USP band.
         */
        $groups = $homeCategories->map(fn ($category) => [
            'name' => $category->name,
            'slug' => $category->slug,
            'children' => $category->children->pluck('name')->all(),
            'category' => $category,
        ])->values();

        // Sliders follow the merchandising rank (catalog:rank-products): retouched, fuller-gallery pieces first,
        // interleaved across categories. Lower display_order shows first.
        // Each group arrives ranked; alternate between groups (Men, Women, MotoGP…) so rows mix the catalogue.
        $groupLists = $homeCategories->map(fn ($category) => $category->products->sortBy(fn ($product) => [$product->display_order, $product->id])->values());
        $allProducts = collect();
        for ($i = 0, $longest = $groupLists->max(fn ($list) => $list->count()) ?? 0; $i < $longest; $i++) {
            foreach ($groupLists as $list) {
                if (isset($list[$i])) {
                    $allProducts->push($list[$i]);
                }
            }
        }
        $allProducts = $allProducts->unique('id')->values();
        $customizeIds = $homeCategories->firstWhere('slug', 'customize')?->products->pluck('id')->all() ?? [];
        $retouchedBelow = \App\Console\Commands\RankProductsCommand::UNRANKED_OFFSET;
        // The pools above are chosen on plain columns; only the cards actually shown need sizes and options.
        $cardReady = fn ($products) => \Illuminate\Database\Eloquent\Collection::make($products->values()->all())->loadMissing(['variants', 'optionGroups.values']);
        // Flagged bestsellers/featured pieces lead only when their photography is up to the row; the rest of the
        // row is the top of the ranking.
        $bestsellers = $allProducts->filter(fn ($product) => ($product->is_bestseller || $product->is_featured) && $product->display_order < $retouchedBelow)->values();
        $newArrivals = $allProducts->filter(fn ($product) => $product->is_new_arrival)->values();
        if ($newArrivals->count() < 4) {
            $newArrivals = $allProducts;
        }

        /*
         * Carousels always carry a full row of goods: when a selection runs
         * short it is topped up from the rest of the catalogue, so the slider
         * always has something to scroll to.
         */
        $padRow = function ($products, int $count = 10) use ($allProducts) {
            $products = $products->unique('id')->values();
            if ($products->count() >= $count) {
                return $products->take($count);
            }
            $extra = $allProducts->reject(fn ($product) => $products->contains('id', $product->id));
            return $products->merge($extra)->take($count)->values();
        };
        /*
         * Top sellers: two spotlight products whose studio photography does not
         * sit well on the shared tile grid are swapped out for the next
         * bestsellers, keeping the row visually uniform.
         */
        $topSellersExcluded = [
            'leather-kaptaan-chappal-tan-men-cowhide',
            'leon-haslam-wsbk-racing-jacket-bmw-2012',
            'black-brown-lambskin-leather-gloves-mens',
            'black-lambskin-leather-dress-gloves-men',
        ];
        $bestsellers = $bestsellers->reject(fn ($product) => in_array($product->slug, $topSellersExcluded, true))->values();
        /*
         * The sellers row also tops up from the wider catalogue, but the
         * swap-out list still applies there — otherwise a rejected product
         * simply returns through the back door.
         */
        $padSellers = function ($products, int $count = 10) use ($allProducts, $topSellersExcluded, $retouchedBelow, $customizeIds) {
            $products = $products->unique('id')->values();
            if ($products->count() >= $count) {
                return $products->take($count);
            }
            // The lead row tops up with retouched pieces first (stable sort keeps the group alternation).
            // Customize pieces are design sketches, not product photos; they keep their own tile instead.
            $extra = $allProducts->sortBy(fn ($product) => $product->display_order < $retouchedBelow ? 0 : 1)
                ->reject(fn ($product) => $products->contains('id', $product->id)
                || in_array($product->id, $customizeIds, true)
                || in_array($product->slug, $topSellersExcluded, true));
            return $products->merge($extra)->take($count)->values();
        };
        $bestsellers = $padSellers($bestsellers);
        $newArrivals = $padRow($newArrivals);
        $ctaCards = $groups->take(3);
        $ctaSecondary = $groups->slice(3)->take(2);

        $bundledPhoto = function (string $path) {
            try {
                return theme_asset('images/'.$path);
            } catch (\InvalidArgumentException) {
                return null;
            }
        };
        $photoFor = fn (string $folder, string $name) => $bundledPhoto($folder.'/'.str($name)->slug().'.jpeg');
        // Every bundled JPEG ships with a smaller WebP twin (same path, .webp); library uploads keep their own formats.
        $webpFor = fn (?string $url) => $url && str_contains($url, '/theme-assets/') && preg_match('/\.jpe?g$/i', $url) ? preg_replace('/\.jpe?g$/i', '.webp', $url) : null;

        /*
         * Community strip: the theme's bundled workshop photography is the
         * primary source; the merchant's media library tops it up or replaces
         * it once images are uploaded.
         */
        $bundledGallery = collect([
            ['src' => $bundledPhoto('gallery/hidetohide.jpeg'), 'alt' => 'From hide to hide'],
            ['src' => $bundledPhoto('gallery/caring-for-leather.jpeg'), 'alt' => 'Caring for leather'],
            ['src' => $bundledPhoto('gallery/bespoke-getting.jpeg'), 'alt' => 'Bespoke fittings'],
            ['src' => $bundledPhoto('gallery/newsletter.jpeg'), 'alt' => 'The workshop'],
        ])->filter(fn ($image) => filled($image['src']))->values();
        $galleryMedia = $bundledGallery->merge(collect($galleryImages)->take(4))->take(4)->values();

        /*
         * Hero: full-width campaign banners. The offer text is part of each image, so a slide is always shown
         * with only a thin top/bottom trim (focus keeps heads and the printed headline in frame); only the
         * buttons are links and sit bottom-left. tone picks button colours that
         * read on that corner of the artwork (dark pills on light images, light pills on dark). Each banner links
         * to its own collection. Artwork is served as high-quality JPEG at its native width (text-heavy images
         * lose their crisp edges in the WebP encoder).
         */
        $heroBanners = collect([
            ['image' => 'hero/winter-sale-men', 'alt' => 'Winter sale — up to 20% off men\'s leather jackets',
             'url' => route('category.show', ['slug' => 'for-men', 'all' => 1]), 'tone' => 'dark', 'width' => 1838, 'focus' => '50% 38%'],
            ['image' => 'hero/winter-sale-women', 'alt' => 'Winter sale — up to 20% off women\'s leather jackets',
             'url' => route('category.show', ['slug' => 'for-women', 'all' => 1]), 'tone' => 'light', 'width' => 2021, 'focus' => '50% 18%'],
        ])->map(fn ($banner) => $banner + [
            'jpg' => $bundledPhoto($banner['image'].'.jpg'), 'jpg_small' => $bundledPhoto($banner['image'].'-960.jpg'),
        ])->filter(fn ($banner) => filled($banner['jpg']))->values();

        $freeShipAmount = (function () { $t = trim((string) setting('free_shipping_over', config('ordering.free_shipping_over'))); return $t !== '' && is_numeric($t) ? setting('store_currency_symbol', '$').number_format((float) $t, 2) : null; })();
        $tickerWords = collect([
            'Handmade leather', 'Made to order', $freeShipAmount ? 'Free shipping over '.$freeShipAmount : 'Shipped worldwide',
            'Full-grain hides', 'Finished by hand', $brandName,
        ]);

        // Carousel rows after the CTA cards: the recommended picks, then the
        // next catalogue groups that actually carry products.
        $productRows = collect([
            ['row' => ['name' => 'Recommended', 'slug' => null, 'category' => null], 'products' => $newArrivals],
        ])->merge(
            $groups
                ->map(fn ($group) => ['row' => $group, 'products' => $group['category']?->products ?? collect()])
                ->filter(fn ($row) => $row['products']->count() >= 4)
                ->take(2)
                ->values()
        )->map(fn ($row) => ['row' => $row['row'], 'products' => $padRow($row['products'])])->values();

        $uspItems = [
            ['title' => 'Made to order', 'text' => 'Every piece is cut and finished by hand after you order.', 'href' => route('about'), 'icon' => 'needle'],
            ['title' => 'Free shipping', 'text' => $freeShipAmount ? 'On orders over '.$freeShipAmount : 'See delivery details', 'href' => route('shipping'), 'icon' => 'truck'],
            ['title' => 'Delivery & returns', 'text' => 'View timelines and policy for exchanges and returns.', 'href' => route('returns'), 'icon' => 'return'],
            ['title' => 'Size guide', 'text' => 'Find your fit with our detailed measuring charts.', 'href' => route('faq'), 'icon' => 'ruler'],
        ];
    @endphp

    {{-- Hero: full-bleed media with the copy set over the lower left, the way
         the reference landing opens. --}}
    {{-- Hero: campaign banner slider (crossfade, arrows, dots, swipe; pauses on hover and for reduced motion). --}}
    <section class="rj-banner" data-banner-slider aria-roledescription="carousel" aria-label="Current offers">
        <h1 class="rj-visually-hidden">Custom Leather Jackets &amp; Motorcycle Gear</h1>
        <div class="rj-banner__track">
            @foreach($heroBanners as $index => $banner)
                <div class="rj-banner__slide {{ $index === 0 ? 'is-active' : '' }}" data-banner-slide role="group" aria-roledescription="slide"
                     aria-label="{{ $index + 1 }} of {{ $heroBanners->count() }}" @if($index > 0) aria-hidden="true" @endif>
                    <div class="rj-banner__media" style="--focus: {{ $banner['focus'] }};">
                        <picture>
                            <img src="{{ $banner['jpg'] }}" srcset="{{ $banner['jpg_small'] }} 960w, {{ $banner['jpg'] }} {{ $banner['width'] }}w" sizes="100vw"
                                 alt="{{ $banner['alt'] }}" width="1838" height="856"
                                 @if($index === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                        </picture>
                    </div>
                    <div class="rj-banner__actions rj-banner__actions--{{ $banner['tone'] }}">
                        <a class="rj-banner__button" href="{{ $banner['url'] }}" @if($index > 0) tabindex="-1" @endif>Shop the collection</a>
                        <a class="rj-banner__button" href="{{ route('about') }}" @if($index > 0) tabindex="-1" @endif>Our story</a>
                    </div>
                </div>
            @endforeach
        </div>
        @if($heroBanners->count() > 1)
            <button class="rj-banner__arrow rj-banner__arrow--prev" type="button" data-banner-prev aria-label="Previous banner"><svg class="icon" aria-hidden="true"><use href="#icon-chevron"/></svg></button>
            <button class="rj-banner__arrow rj-banner__arrow--next" type="button" data-banner-next aria-label="Next banner"><svg class="icon" aria-hidden="true"><use href="#icon-chevron"/></svg></button>
            <div class="rj-banner__dots" role="tablist" aria-label="Choose a banner">
                @foreach($heroBanners as $index => $banner)
                    <button type="button" class="rj-banner__dot" data-banner-dot role="tab" aria-label="Banner {{ $index + 1 }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}"><span></span></button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Bestselling carousel --}}
    <section class="rj-section" aria-labelledby="bestsellers-title">
        <div class="rj-container">
            <div class="rj-section-head">
                <div class="rj-section-head__copy">
                    <h2 class="rj-title" id="bestsellers-title">{{ theme_setting('sellers_title', 'Bestselling') }}</h2>
                </div>
                <a class="rj-linkbtn" href="{{ route('shop') }}">View all <svg class="icon" viewBox="0 0 18 12" fill="none" aria-hidden="true"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m11.838.75 4.912 5m0 0-4.912 5m4.912-5h-16"/></svg></a>
            </div>
        </div>
        <div class="rj-carousel-wrap">
            <div class="rj-carousel" id="carousel-bestsellers" data-scroller>
                @foreach($cardReady($bestsellers->take(10)) as $product)
                    <div class="rj-carousel__slide"><x-product-card :product="$product" /></div>
                @endforeach
            </div>
            <button class="rj-carousel__arrow rj-carousel__arrow--prev" data-scroll-target="#carousel-bestsellers" data-scroll-step="-1" aria-label="Previous products"><svg class="icon" aria-hidden="true"><use href="#icon-chevron"/></svg></button>
            <button class="rj-carousel__arrow rj-carousel__arrow--next" data-scroll-target="#carousel-bestsellers" data-scroll-step="1" aria-label="Next products"><svg class="icon" aria-hidden="true"><use href="#icon-chevron"/></svg></button>
        </div>
    </section>

    {{-- Category storytelling: two tiles, then a slider of their products, repeated
         for each pair. Brands and Customize close the run without a slider. --}}
    @php
        $bySlug = $groups->keyBy('slug');
        // Curated hero pieces per pair (see HomeController::showcaseProducts); anything
        // already in the bestselling row is skipped so no photo repeats on the page.
        $bestsellerIds = $bestsellers->take(10)->pluck('id');
        $mixProducts = function (string $key, int $count = 10) use ($showcase, $padRow, $bestsellerIds) {
            $picked = collect($showcase[$key] ?? [])
                ->reject(fn ($product) => $bestsellerIds->contains($product->id))->take($count)->values();
            return $picked->count() >= 4 ? $picked : $padRow($picked, $count);
        };
        $ctaPairs = [
            ['slugs' => ['for-men', 'for-women'], 'slider' => ['key' => 'men-women', 'id' => 'carousel-men-women', 'title' => 'Men & Women', 'href' => route('shop')]],
            ['slugs' => ['motogp', 'motorcycle'], 'slider' => ['key' => 'motogp-motorcycle', 'id' => 'carousel-motogp-motorcycle', 'title' => 'MotoGP & Motorcycle', 'href' => route('shop')]],
            ['slugs' => ['shop-by-brands', 'customize'], 'slider' => null],
        ];
    @endphp
    @foreach($ctaPairs as $pair)
        @php $pairCards = collect($pair['slugs'])->map(fn ($slug) => $bySlug[$slug] ?? null)->filter()->values(); @endphp
        @if($pairCards->isNotEmpty())
            <section class="rj-section rj-cta-band" aria-label="{{ $pairCards->pluck('name')->implode(' and ') }}">
                <div class="rj-cta-row rj-cta-row--halves">
                    @foreach($pairCards as $card)
                        @php
                            $category = $card['category'] ?? null;
                            $cardName = preg_replace('/^for\s+/i', '', $card['name']);
                            $cardPhoto = $photoFor('category', $card['name']) ?: ($card['slug'] ? $photoFor('category', $card['slug']) : null) ?: $photoFor('showcase', $card['slug']);
                        @endphp
                        <a class="rj-cta rj-cta--half" href="{{ $category ? route('category.show', $category->slug) : route('shop') }}">
                            <span class="rj-cta__media">
                                @if($cardPhoto)
                                    <picture>@if($webpFor($cardPhoto))<source type="image/webp" srcset="{{ $webpFor($cardPhoto) }}">@endif<img src="{{ $cardPhoto }}" alt="{{ $cardName }}" loading="lazy" decoding="async"></picture>
                                @elseif($category && ($category->image_asset_id || $category->image))
                                    <img src="{{ $category->image_url }}" srcset="{{ $category->image_srcset }}" alt="{{ $category->image_alt }}" loading="lazy">
                                @else
                                    <span class="rj-media-frame" data-ratio="3/2"><span>{{ $cardName }}</span></span>
                                @endif
                                <span class="rj-cta__overlay"></span>
                                <span class="rj-cta__content">
                                    <h2 class="rj-cta__title">{{ $cardName }}</h2>
                                    <span class="rj-cta__button">Shop now <svg class="icon" viewBox="0 0 18 12" fill="none" aria-hidden="true"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m11.838.75 4.912 5m0 0-4.912 5m4.912-5h-16"/></svg></span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        @if($pair['slider'])
            @php $slider = $pair['slider']; @endphp
            <section class="rj-section" aria-labelledby="{{ $slider['id'] }}-title">
                <div class="rj-container">
                    <div class="rj-section-head">
                        <div class="rj-section-head__copy">
                            <h2 class="rj-title" id="{{ $slider['id'] }}-title">{{ $slider['title'] }}</h2>
                        </div>
                        <a class="rj-linkbtn" href="{{ $slider['href'] }}">View all <svg class="icon" viewBox="0 0 18 12" fill="none" aria-hidden="true"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m11.838.75 4.912 5m0 0-4.912 5m4.912-5h-16"/></svg></a>
                    </div>
                </div>
                <div class="rj-carousel-wrap">
                    <div class="rj-carousel" id="{{ $slider['id'] }}" data-scroller>
                        @foreach($cardReady($mixProducts($slider['key'])) as $product)
                            <div class="rj-carousel__slide"><x-product-card :product="$product" /></div>
                        @endforeach
                    </div>
                    <button class="rj-carousel__arrow rj-carousel__arrow--prev" data-scroll-target="#{{ $slider['id'] }}" data-scroll-step="-1" aria-label="Previous products"><svg class="icon" aria-hidden="true"><use href="#icon-chevron"/></svg></button>
                    <button class="rj-carousel__arrow rj-carousel__arrow--next" data-scroll-target="#{{ $slider['id'] }}" data-scroll-step="1" aria-label="Next products"><svg class="icon" aria-hidden="true"><use href="#icon-chevron"/></svg></button>
                </div>
            </section>
        @endif
    @endforeach

    {{-- Ticker --}}
    <section class="rj-tickerband" aria-hidden="true">
        <div class="rj-ticker">
            <div class="rj-ticker__track">
                @for ($pass = 0; $pass < 2; $pass++)
                    <span class="rj-ticker__group">
                        @foreach($tickerWords as $word)
                            <span class="rj-ticker__item">{{ $word }} <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></span>
                        @endforeach
                    </span>
                @endfor
            </div>
        </div>
    </section>

    {{-- Community strip: title in the container, images bleeding edge-to-edge. --}}
    <section class="rj-section" aria-labelledby="community-title">
        <div class="rj-container">
            <div class="rj-section-head">
                <div class="rj-section-head__copy">
                    <h2 class="rj-title" id="community-title">{{ theme_setting('community_title', 'The workshop, worn in') }}</h2>
                </div>
            </div>
        </div>
        <div class="rj-social">
                @foreach($galleryMedia as $image)
                    <span class="rj-social__item">
                        <picture>@if($webpFor($image['src'] ?? null))<source type="image/webp" srcset="{{ $webpFor($image['src']) }}">@endif<img src="{{ $image['src'] ?? '' }}" alt="{{ $image['alt'] ?? $brandName }}" loading="lazy" decoding="async"></picture>
                    </span>
                @endforeach
                @if($galleryMedia->count() < 4)
                    @for ($i = $galleryMedia->count(); $i < 4; $i++)
                        <span class="rj-social__item"><span class="rj-media-frame" data-ratio="1/1"><span>{{ $brandName }}</span></span></span>
                    @endfor
                @endif
        </div>
    </section>

    {{-- USP band --}}
    <section class="rj-usp" aria-label="Why shop with us">
        <div class="rj-container">
            <div class="rj-usp__items">
                @foreach($uspItems as $item)
                    <a class="rj-usp__item" href="{{ $item['href'] }}">
                        <span class="rj-usp__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] }}"/></svg></span>
                        <span class="rj-usp__copy">
                            <h3 class="rj-usp__title">{{ $item['title'] }}</h3>
                            <span class="rj-usp__text">{{ $item['text'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-app-layout>
