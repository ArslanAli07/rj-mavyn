{{--
    Payment marks for the methods Stripe Checkout offers this store: card brands shown in its card field
    (Visa, Mastercard, American Express, UnionPay) plus the Apple Pay / Google Pay wallets that Stripe shows
    on supported devices. Only list methods the Stripe account accepts.

    @include('components.payment-badges', ['class' => 'extra-class', 'label' => 'Accepted payment methods'])
--}}
@php($badgeList = $only ?? ['visa', 'mastercard', 'amex', 'unionpay', 'applepay', 'googlepay'])
<ul class="pay-badges {{ $class ?? '' }}" aria-label="{{ $label ?? 'Accepted payment methods' }}">
    @foreach($badgeList as $badge)
        <li class="pay-badge pay-badge--{{ $badge }}">
            @switch($badge)
                @case('visa')
                    <svg viewBox="0 0 38 24" role="img" aria-label="Visa"><rect x=".5" y=".5" width="37" height="23" rx="3.5" fill="#fff" stroke="#d9d9d9"/><path fill="#1434CB" d="M15.6 16.3h-2.1l1.3-8.1h2.1l-1.3 8.1zm7.7-7.9a5.2 5.2 0 0 0-1.9-.3c-2.1 0-3.5 1.1-3.5 2.7 0 1.2 1 1.8 1.9 2.2.9.4 1.2.7 1.2 1.1 0 .6-.7.8-1.3.8-.9 0-1.4-.1-2.1-.5l-.3-.1-.3 1.8c.5.2 1.4.4 2.4.4 2.2 0 3.6-1.1 3.6-2.8 0-.9-.6-1.6-1.8-2.2-.7-.4-1.2-.6-1.2-1 0-.4.4-.7 1.2-.7.7 0 1.2.1 1.6.3l.2.1.3-1.8zm5.4-.2h-1.6c-.5 0-.9.1-1.1.7l-3.1 7.4h2.2l.4-1.2h2.7l.3 1.2h1.9l-1.7-8.1zm-2.6 5.2.8-2.3.5 2.3h-1.3zM11.8 8.2l-2 5.5-.2-1.1c-.4-1.3-1.6-2.6-2.9-3.3l1.9 7h2.2l3.3-8.1h-2.3z"/><path fill="#F7A600" d="M7.8 8.2H4.4v.2c2.6.7 4.3 2.3 5 4.2l-.7-3.6c-.1-.6-.5-.8-.9-.8z"/></svg>
                    @break
                @case('mastercard')
                    <svg viewBox="0 0 38 24" role="img" aria-label="Mastercard"><rect x=".5" y=".5" width="37" height="23" rx="3.5" fill="#fff" stroke="#d9d9d9"/><circle cx="15" cy="12" r="6.6" fill="#EB001B"/><circle cx="23" cy="12" r="6.6" fill="#F79E1B"/><path fill="#FF5F00" d="M19 6.8a6.6 6.6 0 0 1 0 10.4 6.6 6.6 0 0 1 0-10.4z"/></svg>
                    @break
                @case('amex')
                    <svg viewBox="0 0 38 24" role="img" aria-label="American Express"><rect width="38" height="24" rx="4" fill="#016FD0"/><text x="19" y="15.2" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="8.4" font-weight="700" letter-spacing=".3" fill="#fff">AMEX</text></svg>
                    @break
                @case('unionpay')
                    <svg viewBox="0 0 38 24" role="img" aria-label="UnionPay"><rect x=".5" y=".5" width="37" height="23" rx="3.5" fill="#fff" stroke="#d9d9d9"/><path fill="#E21836" d="M9.4 4h7.2c1 0 1.6.8 1.4 1.8l-3.3 13.6c-.2 1-1.2 1.6-2.2 1.6H5.3c-1 0-1.6-.8-1.4-1.8L7.2 5.6C7.4 4.7 8.4 4 9.4 4z"/><path fill="#00447C" d="M16 4h8.3c1 0 .6.8.4 1.8l-3.3 13.6c-.2 1-.2 1.6-1.2 1.6h-8.3c-1 0-1.6-.8-1.4-1.8l3.3-13.6C14 4.7 15 4 16 4z"/><path fill="#007B84" d="M24 4h7.2c1 0 1.6.8 1.4 1.8l-3.3 13.6c-.2 1-1.2 1.6-2.2 1.6h-7.2c-1 0-1.6-.8-1.4-1.8l3.3-13.6C22 4.7 23 4 24 4z"/><text x="19" y="14.4" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="5.6" font-weight="700" fill="#fff">UnionPay</text></svg>
                    @break
                @case('applepay')
                    <svg viewBox="0 0 38 24" role="img" aria-label="Apple Pay"><rect x=".5" y=".5" width="37" height="23" rx="3.5" fill="#fff" stroke="#1a1a1a"/><path fill="#000" d="M10.3 8.4c-.3.4-.9.7-1.4.7-.1-.6.2-1.1.5-1.5.3-.4.9-.7 1.4-.7 0 .5-.2 1.1-.5 1.5zm.5.8c-.8 0-1.4.4-1.8.4s-1-.4-1.6-.4c-.8 0-1.6.5-2 1.2-.9 1.5-.2 3.7.6 4.9.4.6.9 1.2 1.5 1.2s.8-.4 1.6-.4c.7 0 .9.4 1.6.4s1-.6 1.4-1.2c.4-.7.6-1.3.6-1.4 0 0-1.2-.5-1.2-1.9 0-1.2 1-1.7 1-1.8-.5-.8-1.4-.9-1.7-1z"/><text x="24.5" y="15.4" text-anchor="middle" font-family="-apple-system, 'Helvetica Neue', Arial, sans-serif" font-size="8.6" font-weight="600" fill="#000">Pay</text></svg>
                    @break
                @case('googlepay')
                    <svg viewBox="0 0 38 24" role="img" aria-label="Google Pay"><rect x=".5" y=".5" width="37" height="23" rx="3.5" fill="#fff" stroke="#d9d9d9"/><path fill="#4285F4" d="M14.6 12.1c0-.4 0-.7-.1-1h-4.3v1.9h2.5a2.1 2.1 0 0 1-.9 1.4v1.1h1.5c.8-.8 1.3-2 1.3-3.4z"/><path fill="#34A853" d="M10.2 16.6c1.2 0 2.3-.4 3-1.1l-1.5-1.1c-.4.3-.9.4-1.5.4-1.1 0-2.1-.8-2.4-1.8H6.3v1.2a4.6 4.6 0 0 0 3.9 2.4z"/><path fill="#FBBC04" d="M7.8 13c-.2-.5-.2-1.1 0-1.7v-1.2H6.3a4.6 4.6 0 0 0 0 4.1L7.8 13z"/><path fill="#EA4335" d="M10.2 9.5c.7 0 1.3.2 1.7.7l1.3-1.3a4.4 4.4 0 0 0-3-1.2c-1.8 0-3.3 1-4 2.5L7.8 11.4c.3-1.1 1.3-1.9 2.4-1.9z"/><text x="25.2" y="15.2" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="7.6" font-weight="500" fill="#5f6368">Pay</text></svg>
                    @break
            @endswitch
        </li>
    @endforeach
</ul>
