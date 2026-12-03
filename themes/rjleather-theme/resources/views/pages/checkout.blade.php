<x-app-layout title="Secure Checkout">
    <style>
        /* ---------- Checkout: matches the Shopify checkout Schott uses (system font, 14px body, 12px radius, blue accent) ---------- */
        .ck, .rj-checkout-header {--ck-accent: #005bd1;--ck-accent-soft: #f0f5ff;--ck-text: #000;--ck-muted: #707070;--ck-line: #dedede;--ck-grey: #f5f5f5;--ck-radius: 12px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji";}
        .ck {display: grid;grid-template-columns: minmax(0, calc(50% + 50px)) minmax(0, 1fr);min-height: calc(100vh - 73px);color: var(--ck-text);font-size: 14px;line-height: 1.35;}
        .ck input, .ck select, .ck textarea, .ck button {font-family: inherit;}
        .ck-main {padding: 40px 40px 64px 20px;}
        .ck-main__inner {max-width: 500px;margin-left: auto;}
        .ck-side {background: var(--ck-grey);padding: 40px 20px 64px 40px;}
        .ck-side__inner {max-width: 400px;position: sticky;top: 40px;}

        #checkout-message:empty {display: none;}
        .ck-alert {border: 1px solid #f3d9b5;background: #fff8ef;border-radius: var(--ck-radius);padding: 14px 16px;font-size: 14px;line-height: 1.45;margin: 0 0 20px;}
        .ck-alert a {color: inherit;text-decoration: underline;text-underline-offset: 2px;}

        /* Accepted payments strip (stands where Schott shows "Express checkout") */
        .ck-accepts {text-align: center;margin: 0;}
        .ck-accepts__label {font-size: 14px;color: var(--ck-muted);margin: 0 0 12px;}
        .ck-accepts .pay-badges {justify-content: center;gap: 8px;}
        .ck-accepts .pay-badge svg {width: 54px;height: 34px;}
        .ck-accepts__note {font-size: 12px;color: var(--ck-muted);margin: 12px 0 0;text-align: center;}
        .ck-accepts__note svg {display: inline-block;vertical-align: -2px;margin-right: 4px;}
        .ck-divider {display: flex;align-items: center;gap: 14px;margin: 20px 0 22px;font-size: 14px;color: var(--ck-muted);text-transform: uppercase;}
        .ck-divider::before, .ck-divider::after {content: '';flex: 1;height: 1px;background: var(--ck-line);}

        /* Section headings */
        .ck-section {border: 0;margin: 0 0 30px;padding: 0;min-width: 0;}
        .ck-section[hidden] {display: none;}
        .ck-section__head {display: flex;align-items: baseline;justify-content: space-between;gap: 12px;margin: 0 0 14px;}
        .ck-section__title {font-family: inherit;font-size: 20px;font-weight: 600;line-height: 24px;letter-spacing: 0;text-transform: none;color: var(--ck-text);margin: 0;padding: 0;}
        .ck-section__title--sm {font-size: 16px;line-height: 20px;}
        .ck-section__head a {font-size: 14px;color: var(--ck-accent);text-decoration: underline;text-underline-offset: 2px;}
        .ck-section__sub {font-size: 14px;color: var(--ck-muted);margin: -10px 0 14px;}

        /* Floating-label fields */
        .ck-grid {display: grid;grid-template-columns: 1fr 1fr;gap: 12px 10px;}
        .ck-full {grid-column: 1 / -1;}
        .ck-float {position: relative;}
        .ck-input {width: 100%;height: 49px;padding: 21px 11px 6px;border: 1px solid var(--ck-line);border-radius: var(--ck-radius);background: #fff;font-size: 14px;font-weight: 400;color: var(--ck-text);box-sizing: border-box;transition: border-color .15s ease, box-shadow .15s ease;}
        .ck-input::placeholder {color: transparent;}
        .ck-float label {position: absolute;left: 12px;top: 15px;font-size: 14px;font-weight: 400;line-height: 19px;color: var(--ck-muted);pointer-events: none;transition: top .12s ease, font-size .12s ease, line-height .12s ease;white-space: nowrap;overflow: hidden;text-overflow: ellipsis;max-width: calc(100% - 26px);text-transform: none;letter-spacing: 0;}
        .ck-input:focus + label, .ck-input:not(:placeholder-shown) + label, select.ck-input + label {top: 7px;font-size: 12px;line-height: 16px;}
        select.ck-input {-webkit-appearance: none;appearance: none;cursor: pointer;padding-right: 38px;background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%23707070' stroke-width='1.5'/%3E%3C/svg%3E");background-repeat: no-repeat;background-position: right 14px center;}
        .ck-input:focus {outline: none;border-color: var(--ck-accent);box-shadow: 0 0 0 1px var(--ck-accent);}
        .ck-input:user-invalid {border-color: #dd1d1d;box-shadow: 0 0 0 1px #dd1d1d;}
        textarea.ck-input {height: auto;min-height: 90px;padding-top: 24px;resize: vertical;line-height: 1.45;}
        .ck-float--help .ck-input {padding-right: 40px;}
        .ck-help {position: absolute;right: 12px;top: 50%;transform: translateY(-50%);display: grid;place-items: center;width: 18px;height: 18px;color: var(--ck-muted);cursor: help;}
        .ck-help:focus {outline: 2px solid var(--ck-accent);outline-offset: 2px;border-radius: 50%;}
        .ck-help__tip {position: absolute;right: -6px;bottom: calc(100% + 8px);width: 220px;padding: 8px 10px;border-radius: 8px;background: #000;color: #fff;font-size: 12px;line-height: 1.4;text-align: left;opacity: 0;visibility: hidden;transition: opacity .12s ease;z-index: 5;pointer-events: none;}
        .ck-help:hover .ck-help__tip, .ck-help:focus .ck-help__tip {opacity: 1;visibility: visible;}
        .ck-hint {font-size: 12px;color: var(--ck-muted);margin: 8px 0 0;}
        .ck-check {display: flex;align-items: center;gap: 10px;margin: 12px 0 0;font-size: 14px;cursor: pointer;}
        .ck input[type=checkbox], .ck input[type=radio] {accent-color: var(--ck-accent);width: 18px;height: 18px;margin: 0;flex-shrink: 0;}

        /* Choice boxes (delivery + payment): one joined box, the selected row turns blue */
        .ck-options {border: 1px solid var(--ck-line);border-radius: var(--ck-radius);overflow: hidden;background: #fff;}
        .ck-option {display: flex;align-items: center;gap: 14px;padding: 16px 14px;cursor: pointer;font-size: 14px;font-weight: 400;border-radius: var(--ck-radius);}
        .ck-option + .ck-option {border-top: 1px solid var(--ck-line);}
        .ck-option:has(input:checked), .ck-option--static {background: var(--ck-accent-soft);box-shadow: inset 0 0 0 1px var(--ck-accent);}
        .ck-option__label {flex: 1;font-weight: 600;}
        .ck-option__label small {display: block;font-size: 14px;font-weight: 400;color: var(--ck-text);margin-top: 2px;}
        .ck-option__price {font-weight: 600;white-space: nowrap;}
        .ck-option--static {cursor: default;}
        .ck-option .pay-badges {gap: 4px;flex-wrap: nowrap;}
        .ck-option .pay-badge svg {width: 34px;height: 22px;}
        #payment-options .ck-option {border-radius: var(--ck-radius) var(--ck-radius) 0 0;}
        .ck-pay-panel {background: var(--ck-grey);border-top: 1px solid var(--ck-line);padding: 22px 20px;text-align: center;}
        .ck-pay-panel svg.ck-pay-panel__icon {display: block;margin: 0 auto 12px;color: var(--ck-muted);}
        .ck-pay-panel p {font-size: 14px;line-height: 1.45;color: var(--ck-text);margin: 0 auto;max-width: 400px;}
        .ck-payment-instructions {font-size: 14px;line-height: 1.45;margin: 12px 0 0;white-space: pre-line;}
        .ck-payment-instructions:empty {display: none;}
        .ck-receipt {margin-top: 14px;display: flex;flex-direction: column;gap: 7px;}
        .ck-receipt label {font-size: 14px;font-weight: 600;}

        /* Order note */
        .ck-note summary {cursor: pointer;font-size: 14px;font-weight: 400;color: var(--ck-accent);list-style: none;display: inline-flex;align-items: center;gap: 8px;}
        .ck-note summary::-webkit-details-marker {display: none;}
        .ck-note summary::before {content: '+';display: inline-grid;place-items: center;width: 18px;height: 18px;border: 1px solid currentColor;border-radius: 50%;font-size: 13px;line-height: 1;}
        .ck-note[open] summary::before {content: '−';}
        .ck-note .ck-float {margin-top: 12px;}

        /* Terms + pay button */
        .ck-terms {display: flex;align-items: flex-start;gap: 10px;font-size: 14px;line-height: 1.4;margin: 0 0 22px;cursor: pointer;}
        .ck-terms input {margin-top: 1px !important;}
        .ck-terms a {color: var(--ck-accent);text-decoration: underline;text-underline-offset: 2px;}
        .ck-btn {width: 100%;height: 50px;border: 0;border-radius: var(--ck-radius);background: var(--ck-accent);color: #fff;font-size: 16px;font-weight: 600;letter-spacing: 0;text-transform: none;cursor: pointer;display: inline-flex;align-items: center;justify-content: center;gap: 10px;transition: background .15s ease, opacity .15s ease;}
        .ck-btn:hover:not(:disabled) {background: #0049a8;}
        .ck-btn:disabled {opacity: .55;cursor: not-allowed;}
        .ck-btn[hidden] {display: none;}
        .ck-btn__hint {font-size: 12px;color: var(--ck-muted);text-align: center;margin: 12px 0 0;}
        .ck-btn__hint svg {display: inline-block;vertical-align: -1px;margin-right: 3px;}
        .ck-policies {display: flex;flex-wrap: wrap;gap: 4px 16px;margin: 48px 0 0;}
        .ck-policies a {font-size: 12px;color: var(--ck-muted);text-decoration: none;}
        .ck-policies a:hover {color: var(--ck-text);text-decoration: underline;text-underline-offset: 2px;}

        /* ---------- Order summary ---------- */
        .ck-summary-toggle {display: none;}
        .ck-items {display: flex;flex-direction: column;gap: 16px;margin: 0 0 22px;}
        .ck-item {display: flex;align-items: center;gap: 14px;}
        .ck-item__thumb {position: relative;width: 64px;height: 64px;flex-shrink: 0;border: 1px solid var(--ck-line);border-radius: var(--ck-radius);background: #fff;}
        .ck-item__thumb img {width: 100%;height: 100%;object-fit: cover;display: block;border-radius: 11px;}
        .ck-item__qty {position: absolute;top: -9px;right: -9px;min-width: 21px;height: 21px;padding: 0 6px;border-radius: 11px;background: #000;color: #fff;font-size: 12px;font-weight: 600;display: grid;place-items: center;box-sizing: border-box;}
        .ck-item__info {flex: 1;min-width: 0;}
        .ck-item__title {font-size: 14px;font-weight: 400;margin: 0;line-height: 19px;}
        .ck-item__meta {font-size: 12px;color: #666;margin: 2px 0 0;line-height: 16px;}
        .ck-item__meta p {margin: 0;}
        .ck-item__price {flex-shrink: 0;font-size: 14px;font-weight: 400;white-space: nowrap;margin: 0;}
        .ck-coupon {display: flex;align-items: center;gap: 6px;margin: 0 0 6px;padding-right: 6px;border: 1px solid var(--ck-line);border-radius: var(--ck-radius);background: #fff;}
        .ck-coupon:focus-within {border-color: var(--ck-accent);box-shadow: 0 0 0 1px var(--ck-accent);}
        .ck-coupon .ck-float {flex: 1;}
        .ck-coupon .ck-input {border: 0;box-shadow: none;height: 47px;}
        .ck-coupon button {height: 35px;padding: 0 10px;border: 0;border-radius: 8px;background: var(--ck-grey);color: var(--ck-text);font-size: 14px;font-weight: 600;cursor: pointer;}
        .ck-coupon button:hover {background: #e9e9e9;}
        .ck-coupon-remove {background: none;border: none;color: var(--ck-accent);font-size: 12px;cursor: pointer;padding: 0;margin: 4px 0 0;text-decoration: underline;text-underline-offset: 2px;}
        .ck-rows {display: flex;flex-direction: column;gap: 8px;margin-top: 20px;}
        .ck-row {display: flex;align-items: center;justify-content: space-between;gap: 12px;font-size: 14px;line-height: 19px;}
        .ck-row > span:first-child {display: inline-flex;align-items: center;gap: 6px;}
        .ck-row > span:last-child {text-align: right;}
        .ck-row .ck-help {position: relative;right: auto;top: auto;transform: none;width: 15px;height: 15px;}
        .ck-row .ck-help__tip {left: -8px;right: auto;}
        .ck-row--total {margin-top: 8px;font-size: 18px;font-weight: 600;line-height: 24px;}
        .ck-row__ccy {font-size: 12px;font-weight: 400;color: var(--ck-muted);margin-right: 6px;}
        @media (max-width: 999px) {
            .ck {grid-template-columns: 1fr;min-height: 0;}
            .ck-side {order: -1;padding: 0;border-bottom: 1px solid var(--ck-line);}
            .ck-side__inner {max-width: 540px;margin: 0 auto;position: static;}
            .ck-summary-toggle {display: flex;width: 100%;align-items: center;gap: 8px;padding: 16px 20px;background: none;border: 0;font-size: 14px;color: var(--ck-accent);cursor: pointer;}
            .ck-summary-toggle__label {display: inline-flex;align-items: center;gap: 8px;}
            .ck-summary-toggle__chev {transition: transform .2s ease;}
            .ck-summary-toggle[aria-expanded="true"] .ck-summary-toggle__chev {transform: rotate(180deg);}
            .ck-summary-toggle__total {margin-left: auto;font-size: 18px;font-weight: 600;color: var(--ck-text);}
            .ck-summary-body {padding: 4px 20px 24px;}
            .ck-summary-body[data-collapsed="true"] {display: none;}
            .ck-main {padding: 24px 20px 48px;}
            .ck-main__inner {max-width: 540px;margin: 0 auto;}
        }
        @media (max-width: 560px) {
            .ck-accepts .pay-badge svg {width: 44px;height: 28px;}
            .ck-option .pay-badge:nth-child(n+4) {display: none;}
        }
    </style>

    @php
        $builtInDispatch = $shippingOptions->count() === 1 && \App\Services\ShippingService::isBuiltInToken((string) $shippingOptions->first()->id);
        $currencyCode = $totals['currency'];
        $isStripe = fn ($method) => str_contains((string) $method, 'stripe');
        $dispatchOption = $builtInDispatch ? $shippingOptions->first() : null;
        $freeOver = trim((string) setting('free_shipping_over', config('ordering.free_shipping_over')));
        $freeOverLabel = $freeOver !== '' && is_numeric($freeOver) ? setting('store_currency_symbol', '$').number_format((float) $freeOver, 2) : null;
        $shippingTip = $freeOverLabel ? 'Free shipping — on orders over '.$freeOverLabel.'.' : 'Shipping is calculated from your order.';
    @endphp
    <div class="ck">
        {{-- ============ Left: contact, delivery, payment ============ --}}
        <div class="ck-main">
            <div class="ck-main__inner">
                <div class="ck-accepts">
                    <p class="ck-accepts__label">We accept</p>
                    @include('components.payment-badges')
                    <p class="ck-accepts__note">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        Card and wallet payments are processed securely by Stripe
                    </p>
                </div>
                <div class="ck-divider" aria-hidden="true">Checkout</div>

                <div id="checkout-message" role="alert" class="ck-alert" tabindex="-1"></div>
                @if($totals['has_unavailable'])
                    <p role="alert" class="ck-alert">Some cart items are unavailable in {{ $currencyCode }}. <a href="{{ route('cart.index') }}">Review your cart</a>.</p>
                @endif

                <form id="checkout-form" action="{{ route('checkout.place-order') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <x-honeypot />
                    <input type="hidden" name="idempotency_key" value="{{ $checkoutKey }}">
                    <input type="hidden" name="review_token" value="">

                    {{-- Contact --}}
                    <fieldset class="ck-section">
                        <div class="ck-section__head">
                            <legend class="ck-section__title">Contact</legend>
                            @guest('web')<a href="{{ route('login') }}">Sign in</a>@endguest
                        </div>
                        <div class="ck-float ck-float--help">
                            <input id="email" name="email" type="email" class="ck-input" placeholder="Email" required autocomplete="email" value="{{ old('email', auth('web')->user()?->email) }}">
                            <label for="email">Email</label>
                            <span class="ck-help" tabindex="0" role="note" aria-label="Why we need your email"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/><circle cx="12" cy="17.5" r=".6" fill="currentColor"/></svg><span class="ck-help__tip">We'll send your order confirmation and production updates here.</span></span>
                        </div>
                        {{-- Not part of the order request: when ticked, the email is sent to the newsletter after the order is placed. --}}
                        <label class="ck-check"><input type="checkbox" id="news-opt-in" data-no-review> Email me with news and offers</label>
                    </fieldset>

                    {{-- Delivery address --}}
                    <fieldset class="ck-section">
                        <div class="ck-section__head"><legend class="ck-section__title">Delivery</legend></div>
                        <div class="ck-grid">
                            <div class="ck-float ck-full">
                                @php($selectedCountry = \App\Support\Countries::code(old('country', $defaultAddr?->country ?: setting('store_country_code', config('site.country_code', 'PK')))))
                                <select id="country" name="country" class="ck-input" required autocomplete="country-name">
                                    <option value="" disabled @selected(! $selectedCountry)>Select your country</option>
                                    @foreach(\App\Support\Countries::NAMES as $code => $countryName)
                                        <option value="{{ $countryName }}" @selected($code === $selectedCountry)>{{ $countryName }}</option>
                                    @endforeach
                                </select>
                                <label for="country">Country/Region</label>
                            </div>
                            <div class="ck-float">
                                <input id="first_name" name="first_name" type="text" class="ck-input" placeholder="First name" required maxlength="100" autocomplete="given-name" value="{{ old('first_name', $defaultAddr?->first_name) }}">
                                <label for="first_name">First name</label>
                            </div>
                            <div class="ck-float">
                                <input id="last_name" name="last_name" type="text" class="ck-input" placeholder="Last name" required maxlength="100" autocomplete="family-name" value="{{ old('last_name', $defaultAddr?->last_name) }}">
                                <label for="last_name">Last name</label>
                            </div>
                            {{-- The order stores one address line: "Address" and "Apartment" are joined into address_line. --}}
                            <input type="hidden" name="address_line" value="{{ old('address_line', $defaultAddr?->address_line) }}">
                            <div class="ck-float ck-full">
                                <input id="address_main" type="text" class="ck-input" placeholder="Address" required maxlength="400" autocomplete="address-line1" value="{{ old('address_line', $defaultAddr?->address_line) }}">
                                <label for="address_main">Address</label>
                            </div>
                            <div class="ck-float ck-full">
                                <input id="address_apt" type="text" class="ck-input" placeholder="Apartment" maxlength="90" autocomplete="address-line2">
                                <label for="address_apt">Apartment, suite, etc. (optional)</label>
                            </div>
                            <div class="ck-float">
                                <input id="city" name="city" type="text" class="ck-input" placeholder="City" required maxlength="100" autocomplete="address-level2" value="{{ old('city', $defaultAddr?->city) }}">
                                <label for="city">City</label>
                            </div>
                            <div class="ck-float">
                                <input id="postal_code" name="postal_code" type="text" class="ck-input" placeholder="Postal code" maxlength="30" autocomplete="postal-code" value="{{ old('postal_code') }}">
                                <label for="postal_code">Postal code (optional)</label>
                            </div>
                            <div class="ck-float ck-float--help ck-full">
                                <input id="phone" name="phone" type="tel" class="ck-input" placeholder="Phone" required maxlength="20" autocomplete="tel" value="{{ old('phone', $defaultAddr?->phone) }}">
                                <label for="phone">Phone</label>
                                <span class="ck-help" tabindex="0" role="note" aria-label="Why we need your phone"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/><circle cx="12" cy="17.5" r=".6" fill="currentColor"/></svg><span class="ck-help__tip">The courier uses it to arrange delivery of your order.</span></span>
                            </div>
                        </div>
                    </fieldset>

                    {{-- Delivery method: hidden when the store uses built-in "ships after production" (no delivery plugin) --}}
                    <fieldset class="ck-section" id="shipping-section" @if($builtInDispatch) hidden @endif>
                        <div class="ck-section__head"><legend class="ck-section__title ck-section__title--sm">Shipping method</legend></div>
                        <div id="shipping-options" class="ck-options" role="radiogroup" aria-label="Shipping method">
                            @foreach($shippingOptions as $option)
                                <label class="ck-option">
                                    <input type="radio" name="shipping_option" value="{{ $option->id }}" required @checked((string) old('shipping_option', $defaultShippingOption) === (string) $option->id || $shippingOptions->count() === 1)>
                                    <span class="ck-option__label">{{ $option->name }}</span>
                                    <span class="ck-option__price">{{ format_price($option->delivery_fee) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Built-in dispatch: nothing to choose, but show the method and its price like other stores do. --}}
                    <div class="ck-section" id="dispatch-section" @unless($builtInDispatch) hidden @endunless>
                        <div class="ck-section__head"><h2 class="ck-section__title ck-section__title--sm">Shipping method</h2></div>
                        <div class="ck-options">
                            <div class="ck-option ck-option--static">
                                <span class="ck-option__label"><span data-dispatch-name>{{ $dispatchOption?->name ?? 'Standard shipping' }}</span><small>Made to order, then shipped by tracked courier{{ $freeOverLabel ? ' · free over '.$freeOverLabel : '' }}</small></span>
                                <span class="ck-option__price" data-dispatch-fee>{{ $dispatchOption && (float) $totals['delivery_fee'] > 0 ? format_price($totals['delivery_fee']) : 'FREE' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Payment --}}
                    <fieldset class="ck-section">
                        <div class="ck-section__head"><legend class="ck-section__title">Payment</legend></div>
                        <p class="ck-section__sub">All transactions are secure and encrypted.</p>
                        @if(! $paymentChoices)
                            <p role="alert" class="ck-alert">No payment method supports {{ $currencyCode }}. Please contact the store.</p>
                        @endif
                        <div class="ck-options" @if(! $paymentChoices) hidden @endif>
                            <div id="payment-options" role="radiogroup" aria-label="Payment method">
                                @foreach($paymentChoices as $method => $choice)
                                    <label class="ck-option">
                                        <input type="radio" name="payment_method" value="{{ $method }}" required @checked((string) old('payment_method') === (string) $method || count($paymentChoices) === 1)>
                                        <span class="ck-option__label">{{ $choice['instructions']->label }}</span>
                                        @if($isStripe($method))@include('components.payment-badges', ['only' => ['visa', 'mastercard', 'amex', 'unionpay']])@endif
                                    </label>
                                @endforeach
                            </div>
                            <div id="stripe-panel" class="ck-pay-panel" hidden>
                                <svg class="ck-pay-panel__icon" width="44" height="30" viewBox="0 0 44 30" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="1" y="1" width="32" height="22" rx="3"/><path d="M1 7h32"/><path d="M28 21h14m-4-4 4 4-4 4"/></svg>
                                <p>After you click “Pay now”, you'll go to Stripe's secure page to pay by card, Apple Pay or Google Pay. Your card details are never shared with us.</p>
                            </div>
                        </div>
                        <p id="payment-instructions" class="ck-payment-instructions"></p>
                        <div id="receipt-field" class="ck-receipt" hidden>
                            <label for="payment_receipt">Payment receipt (image)</label>
                            <input id="payment_receipt" name="payment_receipt" type="file" accept="image/*" disabled>
                        </div>
                    </fieldset>

                    {{-- Order note --}}
                    <div class="ck-section">
                        <details class="ck-note" @if(old('order_notes')) open @endif>
                            <summary>Add an order note</summary>
                            <div class="ck-float">
                                <textarea id="order_notes" name="order_notes" class="ck-input" placeholder="Order note" maxlength="1000">{{ old('order_notes') }}</textarea>
                                <label for="order_notes">Anything we should know about your order or delivery?</label>
                            </div>
                        </details>
                    </div>

                    <label class="ck-terms">
                        <input type="checkbox" name="accept_terms" value="1" required>
                        <span>I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener">terms &amp; conditions</a> and the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">privacy policy</a></span>
                    </label>

                    {{-- One button: pressing it checks the final total with the server first, then goes to Stripe. --}}
                    <button id="confirm-order" type="submit" class="ck-btn"><span data-confirm-label>Pay now</span></button>
                    <p class="ck-btn__hint">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        You'll complete payment on Stripe's secure page.
                    </p>
                </form>

                <nav class="ck-policies" aria-label="Store policies">
                    <a href="{{ route('returns') }}">Refund policy</a>
                    <a href="{{ route('shipping') }}">Shipping</a>
                    <a href="{{ route('privacy') }}">Privacy policy</a>
                    <a href="{{ route('terms') }}">Terms of service</a>
                    <a href="{{ route('contact') }}">Contact</a>
                </nav>
            </div>
        </div>

        {{-- ============ Right: order summary ============ --}}
        <aside class="ck-side" aria-label="Order summary">
            <div class="ck-side__inner">
                <button type="button" class="ck-summary-toggle" aria-expanded="false" aria-controls="ck-summary-body">
                    <span class="ck-summary-toggle__label">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                        <span data-toggle-text>Show order summary</span>
                        <svg class="ck-summary-toggle__chev" width="12" height="8" viewBox="0 0 12 8" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M1 1l5 5 5-5"/></svg>
                    </span>
                    <span class="ck-summary-toggle__total" data-toggle-total>{{ format_price($totals['grand_total']) }}</span>
                </button>
                <div id="ck-summary-body" class="ck-summary-body">
                    <div class="ck-items">
                        @foreach($items as $item)
                            <div class="ck-item">
                                <div class="ck-item__thumb">
                                    <img src="{{ $item->product?->main_image_url ?? theme_asset('images/placeholder.svg') }}" alt="{{ $item->product?->title }}" loading="lazy">
                                    <span class="ck-item__qty" aria-label="Quantity {{ $item->quantity }}">{{ $item->quantity }}</span>
                                </div>
                                <div class="ck-item__info">
                                    <p class="ck-item__title">{{ $item->product?->title }}</p>
                                    @include('components.item-configuration', ['item' => $item, 'class' => 'ck-item__meta', 'labelClass' => '', 'optionClass' => '', 'titleClass' => '', 'adjustmentClass' => ''])
                                </div>
                                <p class="ck-item__price">{{ format_price($item->line_total ?? $item->price, $item->currency) }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- The promo input has no name, so it is never part of the order request itself --}}
                    <div class="ck-coupon">
                        <div class="ck-float">
                            <input id="coupon-code" class="ck-input" placeholder="Discount code" value="{{ $totals['coupon']?->code }}">
                            <label for="coupon-code">Discount code</label>
                        </div>
                        <button id="apply-coupon" type="button">Apply</button>
                    </div>
                    @if($totals['coupon'])
                        <button id="remove-coupon" type="button" class="ck-coupon-remove">Remove discount code</button>
                    @endif

                    {{-- Totals (server-rendered, replaced by the live quote on review) --}}
                    <div id="review-summary" aria-live="polite" class="ck-rows">
                        <div class="ck-row"><span>Subtotal</span><span>{{ format_price($totals['subtotal']) }}</span></div>
                        @if((float) $totals['discount'] > 0)
                            <div class="ck-row"><span>Discount</span><span>−{{ format_price($totals['discount']) }}</span></div>
                        @endif
                        <div class="ck-row"><span>Shipping <span class="ck-help" tabindex="0" role="note" aria-label="Shipping details"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/><circle cx="12" cy="17.5" r=".6" fill="currentColor"/></svg><span class="ck-help__tip">{{ $shippingTip }}</span></span></span><span>{{ $builtInDispatch ? ((float) $totals['delivery_fee'] > 0 ? format_price($totals['delivery_fee']) : 'FREE') : 'Enter shipping address' }}</span></div>
                        @if((float) $totals['tax'] > 0)
                            <div class="ck-row"><span>Tax</span><span>{{ format_price($totals['tax']) }}</span></div>
                        @endif
                        <div class="ck-row ck-row--total"><span>Total</span><span><span class="ck-row__ccy">{{ $currencyCode }}</span>{{ format_price($totals['grand_total']) }}</span></div>
                    </div>

                </div>
            </div>
        </aside>
    </div>

    <template id="shipping-help-template"><span class="ck-help" tabindex="0" role="note" aria-label="Shipping details"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/><circle cx="12" cy="17.5" r=".6" fill="currentColor"/></svg><span class="ck-help__tip">{{ $shippingTip }}</span></span></template>
    <template id="card-badges-template">@include('components.payment-badges', ['only' => ['visa', 'mastercard', 'amex', 'unionpay']])</template>
    <script>
    (() => {
        const form = document.getElementById('checkout-form');
        const message = document.getElementById('checkout-message');
        const confirm = document.getElementById('confirm-order');
        const confirmLabel = confirm.querySelector('[data-confirm-label]');
        const summary = document.getElementById('review-summary');
        const toggleTotal = document.querySelector('[data-toggle-total]');
        const reviewToken = form.elements.review_token;
        const terms = form.elements.accept_terms;
        const isStripe = id => String(id).includes('stripe');
        const money = (minor, currency) => {
            try { return new Intl.NumberFormat('en-US', {style: 'currency', currency}).format(minor / 100); }
            catch { return `${currency} ${(minor / 100).toFixed(2)}`; }
        };
        let payments = @js(collect($paymentChoices)->map(fn ($choice, $method) => ['id' => $method, 'label' => $choice['instructions']->label, 'instructions' => $choice['instructions']->instructions, 'requires_receipt' => $choice['instructions']->requiresReceipt])->values());
        let busy = false, changeRevision = 0, reviewedForm = null, originalPlacement = null;
        // The total the customer is looking at; payment only starts when the server quote matches it.
        let shownTotalMinor = @js((int) round((float) $totals['grand_total'] * 100));
        // Fields that never change the price: ticking the terms box must not throw away a finished review.
        const ignored = ['review_token', 'payment_receipt', '_token', 'accept_terms'];
        const snapshot = () => JSON.stringify([...new FormData(form).entries()].filter(([key]) => !ignored.includes(key)));
        const invalidate = () => {
            changeRevision++;
            reviewToken.value = '';
            reviewedForm = null;
        };
        const showError = error => { message.textContent = error.message; message.focus(); };
        const post = async (url, data) => {
            const response = await fetch(url, {method: 'POST', body: data, headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            const result = await response.json().catch(() => ({}));
            if (!response.ok) { const error = new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Please review checkout again.'); error.status = response.status; throw error; }
            return result;
        };
        const paymentInfo = () => {
            const selected = payments.find(payment => String(payment.id) === String(form.elements.payment_method?.value));
            const stripe = selected && isStripe(selected.id);
            document.getElementById('stripe-panel').hidden = !stripe;
            document.getElementById('payment-instructions').textContent = stripe ? '' : (selected?.instructions || '');
            const receipt = form.elements.payment_receipt;
            receipt.disabled = !selected?.requires_receipt;
            receipt.required = !!selected?.requires_receipt;
            document.getElementById('receipt-field').hidden = receipt.disabled;
        };
        // Rebuild the delivery / payment option rows (keeps the current choice when still available).
        const renderOptions = (wrapId, name, values) => {
            const wrap = document.getElementById(wrapId);
            const previous = form.elements[name]?.value;
            wrap.replaceChildren();
            values.forEach(value => {
                const label = document.createElement('label'); label.className = 'ck-option';
                const input = document.createElement('input');
                input.type = 'radio'; input.name = name; input.value = value.id; input.required = true;
                // A single available choice is selected for the customer.
                input.checked = String(value.id) === String(previous) || values.length === 1;
                const text = document.createElement('span'); text.className = 'ck-option__label'; text.textContent = value.label;
                label.append(input, text);
                if (value.price) { const price = document.createElement('span'); price.className = 'ck-option__price'; price.textContent = value.price; label.append(price); }
                if (value.badges) label.append(document.getElementById('card-badges-template').content.cloneNode(true));
                wrap.append(label);
            });
        };
        // "Address" + "Apartment" are joined into the single address_line the order stores.
        const addressMain = document.getElementById('address_main');
        const addressApt = document.getElementById('address_apt');
        const joinAddress = () => { form.elements.address_line.value = [addressMain.value.trim(), addressApt.value.trim()].filter(Boolean).join(', '); };
        [addressMain, addressApt].forEach(field => field.addEventListener('input', joinAddress));
        const newsOptIn = document.getElementById('news-opt-in');
        const subscribeNews = () => {
            if (!newsOptIn.checked) return;
            const data = new FormData();
            ['_token', 'email', 'website', '_form_started_at'].forEach(name => { if (form.elements[name]) data.set(name, form.elements[name].value); });
            data.set('name', form.elements.first_name.value);
            fetch(@js(route('newsletter.subscribe')), {method: 'POST', body: data, keepalive: true, headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}}).catch(() => {});
        };
        form.addEventListener('input', event => { if (event.target.hasAttribute('data-no-review')) return; if (!ignored.includes(event.target.name)) invalidate(); });
        form.addEventListener('change', event => { if (event.target.hasAttribute('data-no-review')) return; if (![...ignored, 'country', 'postal_code'].includes(event.target.name)) invalidate(); paymentInfo(); });
        const reviewData = () => { const data = new FormData(form); data.delete('payment_receipt'); data.delete('accept_terms'); return data; };
        const options = async () => {
            invalidate();
            const version = changeRevision;
            try {
                const data = await post(@js(route('checkout.options')), reviewData());
                if (version !== changeRevision) return;
                renderOptions('shipping-options', 'shipping_option', data.shipping.map(option => ({id: option.id, label: option.label, price: option.fee_minor ? money(option.fee_minor, data.currency) : 'FREE'})));
                // Built-in "ships after production" needs no customer choice, so its step stays hidden.
                const builtInOnly = data.shipping.length === 1 && data.shipping[0].id === @js(\App\Services\ShippingService::DISPATCH_PROVIDER.':'.\App\Services\ShippingService::DISPATCH_OPTION);
                document.getElementById('shipping-section').hidden = builtInOnly;
                document.getElementById('dispatch-section').hidden = !builtInOnly;
                if (builtInOnly) document.querySelector('[data-dispatch-name]').textContent = data.shipping[0].label;
                payments = data.payments;
                renderOptions('payment-options', 'payment_method', payments.map(payment => ({id: payment.id, label: payment.label, badges: isStripe(payment.id)})));
                paymentInfo();
                message.textContent = !payments.length ? `No payment method supports ${data.currency}. Please contact the store.` : (!data.shipping.length ? 'No delivery option is available for this destination.' : '');
            } catch (error) { showError(error); }
        };
        form.elements.country.addEventListener('change', options);
        form.elements.postal_code.addEventListener('change', options);
        // Ask the server for the final total and show it; returns the quote, or null when it failed.
        const review = async () => {
            invalidate();
            const version = changeRevision;
            try {
                const result = await post(@js(route('checkout.quote')), reviewData());
                if (version !== changeRevision) return null;
                const quote = result.quote;
                payments = payments.map(payment => payment.id === form.elements.payment_method.value ? {...payment, ...quote.payment.instructions} : payment);
                paymentInfo();
                const builtIn = document.getElementById('shipping-section').hidden;
                summary.replaceChildren();
                [['Subtotal', quote.subtotal_minor], ['Discount', -quote.discount_minor], ['Shipping', quote.shipping.fee_minor], ['Tax', quote.tax_minor], ['Total', quote.total_minor]]
                    .filter(([label, minor]) => !(['Discount', 'Tax'].includes(label) && minor === 0))
                    .forEach(([label, minor]) => {
                        const row = document.createElement('div'); row.className = label === 'Total' ? 'ck-row ck-row--total' : 'ck-row';
                        const left = document.createElement('span'); left.textContent = label;
                        if (label === 'Shipping' && builtIn) { left.append(' ', document.getElementById('shipping-help-template').content.cloneNode(true)); document.querySelector('[data-dispatch-fee]').textContent = minor === 0 ? 'FREE' : money(minor, quote.currency); }
                        const right = document.createElement('span');
                        if (label === 'Total') { const ccy = document.createElement('span'); ccy.className = 'ck-row__ccy'; ccy.textContent = quote.currency; right.append(ccy); }
                        right.append(label === 'Shipping' && minor === 0 ? (builtIn ? 'FREE' : 'Free') : `${minor < 0 ? '−' : ''}${money(Math.abs(minor), quote.currency)}`);
                        row.append(left, right);
                        summary.append(row);
                    });
                toggleTotal.textContent = money(quote.total_minor, quote.currency);
                reviewToken.value = result.review_token;
                reviewedForm = snapshot();
                return quote;
            } catch (error) { showError(error); return null; }
        };
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            joinAddress();
            if (!originalPlacement && !form.reportValidity()) return;
            busy = true; confirm.disabled = true; message.textContent = '';
            if (!originalPlacement && (!reviewToken.value || snapshot() !== reviewedForm)) {
                confirmLabel.textContent = 'Checking your total…';
                const quote = await review();
                confirmLabel.textContent = 'Pay now';
                if (!quote) { busy = false; confirm.disabled = false; return; }
                // Never charge a different amount than the one on screen without showing it first.
                if (quote.total_minor !== shownTotalMinor) {
                    shownTotalMinor = quote.total_minor;
                    busy = false; confirm.disabled = false;
                    showError(new Error(`Your total has been updated to ${money(quote.total_minor, quote.currency)}. Check your order summary, then press “Pay now” again.`));
                    return;
                }
            }
            // Retain the exact confirmed request after an uncertain network outcome.
            originalPlacement ||= new FormData(form);
            confirmLabel.textContent = 'Processing…';
            try {
                const result = await post(form.action, originalPlacement);
                subscribeNews();
                if (result.payment_action?.type === 'redirect') {
                    const payment = new URL(result.payment_action.url, location.origin);
                    if (payment.origin !== location.origin) throw new Error('Invalid payment continuation URL.');
                    confirmLabel.textContent = 'Opening secure payment…';
                    location.assign(payment.href);
                    return;
                }
                const next = result.next_url ? new URL(result.next_url, location.origin) : null;
                if (next && next.origin === location.origin) { location.assign(next.href); return; }
                form.hidden = true;
                message.replaceChildren(document.createTextNode('Order placed. '));
                const tracking = new URL(result.tracking_url, location.origin);
                if (tracking.origin === location.origin) { const link = document.createElement('a'); link.href = tracking.href; link.textContent = 'View your order'; message.append(link); }
            } catch (error) {
                showError(error);
                // A known server rejection allows a fresh review; a network error keeps the exact request for replay.
                if (error.status && error.status < 500) { originalPlacement = null; invalidate(); confirmLabel.textContent = 'Pay now'; }
                else { confirmLabel.textContent = 'Retry payment'; message.textContent += ' The confirmation outcome is unknown. Retry the original request or reload to check your existing order.'; }
            } finally { busy = false; confirm.disabled = false; }
        });
        document.getElementById('apply-coupon').addEventListener('click', async () => {
            invalidate();
            const data = new FormData(form); data.set('code', document.getElementById('coupon-code').value);
            try { const result = await post(@js(route('cart.coupon')), data); if (!result.success) throw new Error(result.message); if(result.idempotency_key) form.elements.idempotency_key.value = result.idempotency_key; message.textContent = 'Discount applied. Your new total is shown before you pay.'; }
            catch(error) { showError(error); }
        });
        document.getElementById('remove-coupon')?.addEventListener('click', async () => {
            invalidate(); const data = new FormData(form); data.set('_method', 'DELETE');
            try { const result = await post(@js(route('cart.coupon.remove')), data); if(result.idempotency_key) form.elements.idempotency_key.value = result.idempotency_key; document.getElementById('coupon-code').value = ''; message.textContent = 'Discount removed. Your new total is shown before you pay.'; }
            catch(error) { showError(error); }
        });
        // Phones: the order summary folds into a bar above the form.
        const toggle = document.querySelector('.ck-summary-toggle');
        const body = document.getElementById('ck-summary-body');
        const compact = window.matchMedia('(max-width: 999px)');
        const setOpen = open => {
            toggle.setAttribute('aria-expanded', String(open));
            body.dataset.collapsed = String(!open);
            toggle.querySelector('[data-toggle-text]').textContent = open ? 'Hide order summary' : 'Show order summary';
        };
        toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
        setOpen(!compact.matches);
        compact.addEventListener('change', event => setOpen(!event.matches));
        paymentInfo();
    })();
    </script>
</x-app-layout>
