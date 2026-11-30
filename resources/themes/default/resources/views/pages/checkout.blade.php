<x-app-layout title="Secure Checkout">
    <style>
        /* ---------- Checkout: numbered steps on the left, sticky order box on the right ---------- */
        .ck-page {max-width: 1180px;margin: 0 auto;padding: 28px 20px 96px;color: #17120f;}
        .ck-crumbs {display: flex;flex-wrap: wrap;gap: 8px;font-size: 12px;color: #8a8a8a;margin: 0 0 22px;padding: 0;list-style: none;}
        .ck-crumbs li + li::before {content: '/';margin-right: 8px;color: #c9c9c9;}
        .ck-crumbs a {color: #6f6f6f;text-decoration: none;}
        .ck-crumbs a:hover {color: #17120f;}
        .ck-crumbs [aria-current] {color: #17120f;font-weight: 600;}
        .ck-head {margin-bottom: 26px;}
        .ck-head h1 {font-size: clamp(30px, 4vw, 44px);font-weight: 800;letter-spacing: 0.01em;text-transform: uppercase;line-height: 1;margin: 0;}
        .ck-head h1::after {content: '';display: block;width: 40px;height: 3px;background: #17120f;margin-top: 16px;}
        .ck-head p {font-size: 14px;color: #6f6f6f;margin: 18px 0 0;}
        #checkout-message:empty {display: none;}
        .ck-alert {border: 1px solid #ececec;border-left: 3px solid #17120f;background: #fafafa;padding: 12px 16px;font-size: 13px;line-height: 1.5;margin-bottom: 20px;}
        .ck-alert a {color: #17120f;text-decoration: underline;text-underline-offset: 2px;}
        .ck-login {font-size: 13px;color: #6f6f6f;margin: 0 0 18px;}
        .ck-login a {color: #17120f;font-weight: 600;text-decoration: underline;text-underline-offset: 2px;}
        .ck-layout {display: grid;grid-template-columns: minmax(0, 1fr) 380px;gap: 40px;align-items: start;}

        /* ---------- Numbered step boxes (numbers follow the visible steps automatically) ---------- */
        #checkout-form {counter-reset: ck-step;}
        .ck-step {border: 1px solid #e5e5e5;background: #fff;padding: 26px 24px 24px;margin: 0 0 18px;min-width: 0;}
        .ck-step[hidden] {display: none;}
        .ck-step__title {display: flex;align-items: center;gap: 12px;font-size: 18px;font-weight: 800;letter-spacing: 0.04em;text-transform: uppercase;margin: 0 0 20px;padding: 0;float: left;width: 100%;}
        .ck-step__title + * {clear: both;}
        .ck-step__title::before {counter-increment: ck-step;content: counter(ck-step);display: inline-grid;place-items: center;width: 26px;height: 26px;flex-shrink: 0;background: #17120f;color: #fff;font-size: 13px;font-weight: 800;letter-spacing: 0;}
        .ck-grid {display: grid;grid-template-columns: 1fr 1fr;gap: 16px;}
        .ck-field {display: flex;flex-direction: column;gap: 7px;}
        .ck-field--full {grid-column: 1 / -1;}
        .ck-field label {font-size: 12.5px;font-weight: 600;color: #373737;}
        .ck-field label .ck-opt {font-weight: 400;color: #8a8a8a;}
        .ck-hint {font-size: 11.5px;line-height: 1.5;color: #8a8a8a;margin: 0;}
        .ck-input {width: 100%;height: 46px;padding: 0 13px;border: 1px solid #dcdcdc;border-radius: 0;background: #fff;font-size: 14px;font-family: inherit;color: #17120f;box-sizing: border-box;transition: border-color 0.15s ease, box-shadow 0.15s ease;}
        textarea.ck-input {height: auto;min-height: 84px;padding: 11px 13px;resize: vertical;line-height: 1.5;}
        select.ck-input {-webkit-appearance: none;appearance: none;cursor: pointer;padding-right: 36px;background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%2317120f' stroke-width='1.6'/%3E%3C/svg%3E");background-repeat: no-repeat;background-position: right 14px center;}
        .ck-input:focus {outline: none;border-color: #17120f;box-shadow: 0 0 0 1px #17120f;}
        .ck-input:user-invalid {border-color: #c0392b;}

        /* Choice cards (delivery + payment) */
        .ck-options {display: flex;flex-direction: column;gap: 10px;}
        .ck-option {display: flex;align-items: center;gap: 12px;padding: 15px 16px;border: 1px solid #dcdcdc;cursor: pointer;font-size: 14px;font-weight: 600;transition: border-color 0.15s ease, box-shadow 0.15s ease;}
        .ck-option:has(input:checked) {border-color: #17120f;box-shadow: 0 0 0 1px #17120f;}
        .ck-option input {accent-color: #17120f;width: 17px;height: 17px;margin: 0;flex-shrink: 0;}
        .ck-option__label {flex: 1;}
        .ck-option__price {font-weight: 700;white-space: nowrap;}
        .ck-payment-instructions {font-size: 12.5px;line-height: 1.55;color: #6f6f6f;margin: 12px 0 0;white-space: pre-line;}
        .ck-payment-instructions:empty {display: none;}
        .ck-cards {display: flex;gap: 6px;margin-top: 12px;}
        .ck-cards span {border: 1px solid #e5e5e5;padding: 3px 7px;font-size: 10px;font-weight: 800;letter-spacing: 0.06em;color: #6f6f6f;}
        .ck-receipt {margin-top: 14px;display: flex;flex-direction: column;gap: 7px;}
        .ck-receipt label {font-size: 12.5px;font-weight: 600;}
        .ck-file {font-size: 13px;}

        /* Promo code */
        .ck-coupon {display: flex;margin-top: 16px;}
        .ck-coupon input {flex: 1;min-width: 0;height: 46px;padding: 0 13px;border: 1px solid #dcdcdc;border-right: 0;background: #fff;font-size: 14px;font-family: inherit;color: #17120f;box-sizing: border-box;}
        .ck-coupon input:focus {outline: none;border-color: #17120f;}
        .ck-coupon button {height: 46px;padding: 0 20px;border: 1px solid #17120f;background: #17120f;color: #fff;font-size: 12px;font-weight: 800;letter-spacing: 0.1em;text-transform: uppercase;cursor: pointer;font-family: inherit;}
        .ck-coupon button:hover {background: #000;}
        .ck-coupon-remove {background: none;border: none;color: #6f6f6f;font-size: 12px;cursor: pointer;padding: 0;margin: 10px 0 0;text-decoration: underline;text-underline-offset: 2px;font-family: inherit;}
        .ck-coupon-remove:hover {color: #17120f;}

        /* Terms + actions under the form */
        .ck-terms {display: flex;align-items: flex-start;gap: 10px;font-size: 13.5px;line-height: 1.5;margin: 6px 0 18px;cursor: pointer;}
        .ck-terms input {accent-color: #17120f;width: 17px;height: 17px;margin: 1px 0 0;flex-shrink: 0;}
        .ck-terms a {color: #17120f;text-decoration: underline;text-underline-offset: 2px;}
        .ck-actions {display: flex;flex-direction: column;gap: 10px;}
        .ck-btn {width: 100%;height: 52px;border: 1.5px solid #17120f;font-size: 13px;font-weight: 800;letter-spacing: 0.1em;text-transform: uppercase;cursor: pointer;font-family: inherit;transition: background 0.15s ease, color 0.15s ease, opacity 0.15s ease;}
        .ck-btn--solid {background: #17120f;color: #fff;}
        .ck-btn--solid:hover:not(:disabled) {background: #000;}
        .ck-btn--solid:disabled {background: #9a9794;border-color: #9a9794;cursor: not-allowed;}
        .ck-btn--ghost {background: #fff;color: #17120f;}
        .ck-btn--ghost:hover:not(:disabled) {background: #17120f;color: #fff;}
        .ck-btn--ghost:disabled {opacity: 0.45;cursor: not-allowed;}
        .ck-back {display: inline-flex;align-items: center;gap: 8px;margin-top: 20px;font-size: 13px;color: #6f6f6f;text-decoration: none;}
        .ck-back:hover {color: #17120f;}

        /* ---------- Right: order box ---------- */
        .ck-summary {position: sticky;top: 110px;border: 1px solid #e5e5e5;background: #fafafa;padding: 24px;}
        .ck-summary-title {font-size: 20px;font-weight: 800;letter-spacing: 0.04em;text-transform: uppercase;margin: 0 0 18px;}
        .ck-items {display: flex;flex-direction: column;gap: 16px;padding: 8px 8px 18px 0;border-bottom: 1px solid #e5e5e5;max-height: 340px;overflow-y: auto;}
        .ck-item {display: flex;align-items: center;gap: 14px;}
        .ck-item__thumb {position: relative;width: 58px;height: 58px;flex-shrink: 0;border: 1px solid #e5e5e5;background: #fff;}
        .ck-item__thumb img {width: 100%;height: 100%;object-fit: cover;display: block;}
        .ck-item__qty {position: absolute;top: -8px;right: -8px;min-width: 20px;height: 20px;padding: 0 5px;border-radius: 10px;background: #17120f;color: #fff;font-size: 11px;font-weight: 700;display: grid;place-items: center;box-sizing: border-box;}
        .ck-item__info {flex: 1;min-width: 0;}
        .ck-item__title {font-size: 13.5px;font-weight: 700;margin: 0 0 3px;line-height: 1.35;}
        .ck-item__meta {font-size: 12px;color: #8a8a8a;margin: 0;}
        .ck-item__price {flex-shrink: 0;font-size: 13.5px;font-weight: 700;white-space: nowrap;margin: 0;}
        .ck-rows {padding-top: 16px;display: flex;flex-direction: column;gap: 11px;}
        .ck-row {display: flex;align-items: baseline;justify-content: space-between;gap: 12px;font-size: 13.5px;color: #555;}
        .ck-row span:last-child {color: #17120f;font-weight: 600;text-align: right;}
        .ck-row--total {margin-top: 6px;padding-top: 16px;border-top: 1px solid #e5e5e5;font-size: 17px;font-weight: 800;text-transform: uppercase;letter-spacing: 0.03em;color: #17120f;}
        .ck-row--total span:last-child {font-size: 22px;font-weight: 800;}
        .ck-rows__note {font-size: 12px;line-height: 1.5;color: #8a8a8a;margin: 4px 0 0;}
        .ck-secure {display: flex;align-items: center;justify-content: center;gap: 7px;font-size: 12px;color: #6f6f6f;margin: 18px 0 0;padding-top: 16px;border-top: 1px solid #e5e5e5;}

        @media (max-width: 960px) {
            .ck-layout {grid-template-columns: 1fr;gap: 24px;}
            .ck-summary {position: static;order: -1;}
        }
        @media (max-width: 560px) {
            .ck-page {padding-top: 18px;}
            .ck-grid {grid-template-columns: 1fr;}
            .ck-step {padding: 20px 16px;}
        }
    </style>

    @php($builtInDispatch = $shippingOptions->count() === 1 && \App\Services\ShippingService::isBuiltInToken((string) $shippingOptions->first()->id))
    <div class="ck-page">
        <nav aria-label="Breadcrumb">
            <ol class="ck-crumbs">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('cart.index') }}">Cart</a></li>
                <li><span aria-current="page">Checkout</span></li>
            </ol>
        </nav>
        <header class="ck-head">
            <h1>Checkout</h1>
            <p>Prices in {{ $totals['currency'] }}. Review the final total before you confirm.</p>
        </header>
        <div id="checkout-message" role="alert" class="ck-alert" tabindex="-1"></div>
        @if($totals['has_unavailable'])
            <p role="alert" class="ck-alert">Some cart items are unavailable in {{ $totals['currency'] }}. <a href="{{ route('cart.index') }}">Review your cart</a>.</p>
        @endif

        <div class="ck-layout">
            {{-- ============ Left: numbered checkout steps ============ --}}
            <div>
                @guest('web')
                    <p class="ck-login">Already have an account? <a href="{{ route('login') }}">Log in</a> for a faster checkout.</p>
                @endguest

                <form id="checkout-form" action="{{ route('checkout.place-order') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <x-honeypot />
                    <input type="hidden" name="idempotency_key" value="{{ $checkoutKey }}">
                    <input type="hidden" name="review_token" value="">

                    {{-- Contact --}}
                    <fieldset class="ck-step">
                        <legend class="ck-step__title">Contact</legend>
                        <div class="ck-grid">
                            <div class="ck-field ck-field--full"><label for="email">E-mail</label>
                                <input id="email" name="email" type="email" class="ck-input" required autocomplete="email" value="{{ old('email', auth('web')->user()?->email) }}">
                                <p class="ck-hint">We'll send your order confirmation and production updates here.</p></div>
                            <div class="ck-field ck-field--full"><label for="phone">Phone <span class="ck-opt">(for delivery updates)</span></label>
                                <input id="phone" name="phone" type="tel" class="ck-input" required maxlength="20" autocomplete="tel" value="{{ old('phone', $defaultAddr?->phone) }}"></div>
                        </div>
                    </fieldset>

                    {{-- Delivery address --}}
                    <fieldset class="ck-step">
                        <legend class="ck-step__title">Delivery address</legend>
                        <div class="ck-grid">
                            <div class="ck-field"><label for="first_name">First name</label>
                                <input id="first_name" name="first_name" type="text" class="ck-input" required maxlength="100" autocomplete="given-name" value="{{ old('first_name', $defaultAddr?->first_name) }}"></div>
                            <div class="ck-field"><label for="last_name">Last name</label>
                                <input id="last_name" name="last_name" type="text" class="ck-input" required maxlength="100" autocomplete="family-name" value="{{ old('last_name', $defaultAddr?->last_name) }}"></div>
                            <div class="ck-field ck-field--full"><label for="address_line">Address</label>
                                <textarea id="address_line" name="address_line" class="ck-input" required maxlength="500" autocomplete="street-address" placeholder="House / flat number, street, area">{{ old('address_line', $defaultAddr?->address_line) }}</textarea></div>
                            <div class="ck-field"><label for="city">City</label>
                                <input id="city" name="city" type="text" class="ck-input" required maxlength="100" autocomplete="address-level2" value="{{ old('city', $defaultAddr?->city) }}"></div>
                            <div class="ck-field"><label for="postal_code">Postal code <span class="ck-opt">(optional)</span></label>
                                <input id="postal_code" name="postal_code" type="text" class="ck-input" maxlength="30" autocomplete="postal-code" value="{{ old('postal_code') }}"></div>
                            <div class="ck-field ck-field--full"><label for="country">Country</label>
                                @php($selectedCountry = \App\Support\Countries::code(old('country', $defaultAddr?->country ?: setting('store_country_code', config('site.country_code', 'PK')))))
                                <select id="country" name="country" class="ck-input" required autocomplete="country-name">
                                    <option value="" disabled @selected(! $selectedCountry)>Select your country</option>
                                    @foreach(\App\Support\Countries::NAMES as $code => $countryName)
                                        <option value="{{ $countryName }}" @selected($code === $selectedCountry)>{{ $countryName }}</option>
                                    @endforeach
                                </select></div>
                        </div>
                    </fieldset>

                    {{-- Delivery method: hidden when the store uses built-in "ships after production" (no delivery plugin) --}}
                    <fieldset class="ck-step" id="shipping-section" @if($builtInDispatch) hidden @endif>
                        <legend class="ck-step__title">Delivery method</legend>
                        <div id="shipping-options" class="ck-options" role="radiogroup" aria-label="Delivery method">
                            @foreach($shippingOptions as $option)
                                <label class="ck-option">
                                    <input type="radio" name="shipping_option" value="{{ $option->id }}" required @checked((string) old('shipping_option', $defaultShippingOption) === (string) $option->id || $shippingOptions->count() === 1)>
                                    <span class="ck-option__label">{{ $option->name }}</span>
                                    <span class="ck-option__price">{{ format_price($option->delivery_fee) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Payment --}}
                    <fieldset class="ck-step">
                        <legend class="ck-step__title">Payment</legend>
                        @if(! $paymentChoices)
                            <p role="alert" class="ck-alert">No payment method supports {{ $totals['currency'] }}. Please contact the store.</p>
                        @endif
                        <div id="payment-options" class="ck-options" role="radiogroup" aria-label="Payment method">
                            @foreach($paymentChoices as $method => $choice)
                                <label class="ck-option">
                                    <input type="radio" name="payment_method" value="{{ $method }}" required @checked((string) old('payment_method') === (string) $method || count($paymentChoices) === 1)>
                                    <span class="ck-option__label">{{ $choice['instructions']->label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p id="payment-instructions" class="ck-payment-instructions"></p>
                        <div class="ck-cards" aria-hidden="true" @if(! $paymentChoices) hidden @endif><span>VISA</span><span>MASTERCARD</span><span>AMEX</span><span>APPLE PAY</span><span>GOOGLE PAY</span></div>
                        <div id="receipt-field" class="ck-receipt" hidden>
                            <label for="payment_receipt">Payment receipt (image)</label>
                            <input id="payment_receipt" name="payment_receipt" type="file" accept="image/*" class="ck-file" disabled>
                        </div>
                    </fieldset>

                    {{-- Notes & promo --}}
                    <fieldset class="ck-step">
                        <legend class="ck-step__title">Notes &amp; promo</legend>
                        <div class="ck-field ck-field--full">
                            <label for="order_notes">Order notes <span class="ck-opt">(optional)</span></label>
                            <textarea id="order_notes" name="order_notes" class="ck-input" maxlength="1000" placeholder="Anything we should know about your order or delivery?">{{ old('order_notes') }}</textarea>
                        </div>
                        {{-- The promo input has no name, so it is never part of the order request itself --}}
                        <div class="ck-coupon">
                            <input id="coupon-code" placeholder="Promo code" aria-label="Promo code" value="{{ $totals['coupon']?->code }}">
                            <button id="apply-coupon" type="button">Apply</button>
                        </div>
                        @if($totals['coupon'])
                            <button id="remove-coupon" type="button" class="ck-coupon-remove">Remove promo code</button>
                        @endif
                    </fieldset>

                    <label class="ck-terms">
                        <input type="checkbox" name="accept_terms" value="1" required>
                        <span>I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener">terms &amp; conditions</a> and the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">privacy policy</a></span>
                    </label>

                    <div class="ck-actions">
                        <button id="review-order" type="button" class="ck-btn ck-btn--ghost">Review final total</button>
                        <button id="confirm-order" type="submit" class="ck-btn ck-btn--solid" disabled>Confirm order</button>
                    </div>
                </form>
                <a href="{{ route('cart.index') }}" class="ck-back">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                    Back to cart
                </a>
            </div>

            {{-- ============ Right: Your order ============ --}}
            <aside class="ck-summary" aria-label="Your order">
                <h2 class="ck-summary-title">Your order</h2>
                <div class="ck-items">
                    @foreach($items as $item)
                        <div class="ck-item">
                            <div class="ck-item__thumb">
                                <img src="{{ $item->product?->main_image_url ?? asset('images/placeholder.svg') }}" alt="{{ $item->product?->title }}" loading="lazy">
                                <span class="ck-item__qty">{{ $item->quantity }}</span>
                            </div>
                            <div class="ck-item__info">
                                <p class="ck-item__title">{{ $item->product?->title }}</p>
                                <p class="ck-item__meta">{{ $item->weight }}</p>
                            </div>
                            <p class="ck-item__price">{{ format_price($item->price, $item->currency) }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Totals (server-rendered, replaced by the live quote on review) --}}
                <div id="review-summary" aria-live="polite" class="ck-rows">
                    <div class="ck-row"><span>Subtotal</span><span>{{ format_price($totals['subtotal']) }}</span></div>
                    @if((float) $totals['discount'] > 0)
                        <div class="ck-row"><span>Discount</span><span>−{{ format_price($totals['discount']) }}</span></div>
                    @endif
                    <div class="ck-row"><span>Shipping</span><span>{{ $builtInDispatch ? ((float) $totals['delivery_fee'] > 0 ? format_price($totals['delivery_fee']) : 'Free shipping') : 'Select a delivery method' }}</span></div>
                    @if((float) $totals['tax'] > 0)
                        <div class="ck-row"><span>Tax</span><span>{{ format_price($totals['tax']) }}</span></div>
                    @endif
                    <div class="ck-row ck-row--total"><span>Estimated total</span><span>{{ format_price($totals['grand_total']) }}</span></div>
                    <p class="ck-rows__note">Press “Review final total” to confirm delivery, discounts and tax.</p>
                </div>
                <p class="ck-secure">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    Secure payment
                </p>
            </aside>
        </div>
    </div>
    <script>
    (() => {
        const form = document.getElementById('checkout-form');
        const message = document.getElementById('checkout-message');
        const confirm = document.getElementById('confirm-order');
        const reviewButton = document.getElementById('review-order');
        const summary = document.getElementById('review-summary');
        const reviewToken = form.elements.review_token;
        const terms = form.elements.accept_terms;
        let payments = @js(collect($paymentChoices)->map(fn ($choice, $method) => ['id' => $method, 'label' => $choice['instructions']->label, 'instructions' => $choice['instructions']->instructions, 'requires_receipt' => $choice['instructions']->requiresReceipt])->values());
        let busy = false, changeRevision = 0, reviewedForm = null, originalPlacement = null;
        // Fields that never change the price: ticking the terms box must not throw away a finished review.
        const ignored = ['review_token', 'payment_receipt', '_token', 'accept_terms'];
        const snapshot = () => JSON.stringify([...new FormData(form).entries()].filter(([key]) => !ignored.includes(key)));
        const invalidate = () => {
            changeRevision++;
            reviewToken.value = '';
            confirm.disabled = !originalPlacement;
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
            const selected = payments.find(payment => payment.id === form.elements.payment_method?.value);
            document.getElementById('payment-instructions').textContent = selected?.instructions || '';
            const receipt = form.elements.payment_receipt;
            receipt.disabled = !selected?.requires_receipt;
            receipt.required = !!selected?.requires_receipt;
            document.getElementById('receipt-field').hidden = receipt.disabled;
        };
        // Rebuild the delivery / payment option cards (keeps the current choice when still available).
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
                wrap.append(label);
            });
        };
        form.addEventListener('input', event => { if (!ignored.includes(event.target.name)) invalidate(); });
        form.addEventListener('change', event => { if (![...ignored, 'country', 'postal_code'].includes(event.target.name)) invalidate(); paymentInfo(); });
        const reviewData = () => { const data = new FormData(form); data.delete('payment_receipt'); data.delete('accept_terms'); return data; };
        const options = async () => {
            invalidate();
            const version = changeRevision;
            try {
                const data = await post(@js(route('checkout.options')), reviewData());
                if (version !== changeRevision) return;
                renderOptions('shipping-options', 'shipping_option', data.shipping.map(option => ({id: option.id, label: option.label, price: `${data.currency} ${(option.fee_minor / 100).toFixed(2)}`})));
                // Built-in "ships after production" needs no customer choice, so its step stays hidden.
                document.getElementById('shipping-section').hidden = data.shipping.length === 1 && data.shipping[0].id === @js(\App\Services\ShippingService::DISPATCH_PROVIDER.':'.\App\Services\ShippingService::DISPATCH_OPTION);
                payments = data.payments;
                renderOptions('payment-options', 'payment_method', payments.map(payment => ({id: payment.id, label: payment.label})));
                paymentInfo();
                message.textContent = !payments.length ? `No payment method supports ${data.currency}. Please contact the store.` : (!data.shipping.length ? 'No delivery option is available for this destination.' : '');
            } catch (error) { showError(error); }
        };
        form.elements.country.addEventListener('change', options);
        form.elements.postal_code.addEventListener('change', options);
        reviewButton.addEventListener('click', async () => {
            if (originalPlacement) { showError(new Error('Retry the original confirmation or reload to check your existing order first.')); return; }
            // The receipt and terms are needed to place the order, not to see the price.
            const receipt = form.elements.payment_receipt;
            const receiptRequired = receipt.required; receipt.required = false; terms.required = false;
            const valid = form.reportValidity(); receipt.required = receiptRequired; terms.required = true;
            if (busy || !valid) return;
            invalidate();
            const version = changeRevision;
            busy = true; reviewButton.disabled = true; message.textContent = '';
            try {
                const result = await post(@js(route('checkout.quote')), reviewData());
                if (version !== changeRevision) return;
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
                        const right = document.createElement('span');
                        right.textContent = label === 'Shipping' && minor === 0 ? (builtIn ? 'Free shipping' : 'Free') : `${minor < 0 ? '−' : ''}${quote.currency} ${(Math.abs(minor) / 100).toFixed(2)}`;
                        row.append(left, right);
                        summary.append(row);
                    });
                reviewToken.value = result.review_token;
                reviewedForm = snapshot();
                confirm.disabled = false;
                message.textContent = 'Your final total is ready. Tick the terms box and press “Confirm order”.';
            } catch (error) { showError(error); }
            finally { busy = false; reviewButton.disabled = false; }
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            if (!originalPlacement && (!reviewToken.value || snapshot() !== reviewedForm)) { invalidate(); showError(new Error('Review the final total before confirming.')); return; }
            if (!terms.checked) { terms.reportValidity(); return; }
            busy = true; confirm.disabled = true;
            // Retain the exact confirmed request after an uncertain network outcome.
            originalPlacement ||= new FormData(form);
            try {
                const result = await post(form.action, originalPlacement);
                if (result.payment_action?.type === 'redirect') {
                    const payment = new URL(result.payment_action.url, location.origin);
                    if (payment.origin !== location.origin) throw new Error('Invalid payment continuation URL.');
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
                if (error.status && error.status < 500) { originalPlacement = null; invalidate(); confirm.textContent = 'Confirm order'; }
                else { confirm.textContent = 'Retry original confirmation'; message.textContent += ' The confirmation outcome is unknown. Retry the original request or reload to check your existing order.'; }
            } finally { busy = false; confirm.disabled = !originalPlacement && !reviewToken.value; }
        });
        document.getElementById('apply-coupon').addEventListener('click', async () => {
            invalidate();
            const data = new FormData(form); data.set('code', document.getElementById('coupon-code').value);
            try { const result = await post(@js(route('cart.coupon')), data); if (!result.success) throw new Error(result.message); if(result.idempotency_key) form.elements.idempotency_key.value = result.idempotency_key; message.textContent = 'Promo code applied. Press “Review final total” to see your new total.'; }
            catch(error) { showError(error); }
        });
        document.getElementById('remove-coupon')?.addEventListener('click', async () => {
            invalidate(); const data = new FormData(form); data.set('_method', 'DELETE');
            try { const result = await post(@js(route('cart.coupon.remove')), data); if(result.idempotency_key) form.elements.idempotency_key.value = result.idempotency_key; document.getElementById('coupon-code').value = ''; message.textContent = 'Promo code removed. Press “Review final total” to see your new total.'; }
            catch(error) { showError(error); }
        });
        paymentInfo();
    })();
    </script>
</x-app-layout>
