@extends('emails.layout')

@section('title', 'Order Confirmation — '.$order->store_name)

@section('content')
    @php
        $ink = '#17120f';
        $muted = '#6f6f6f';
        $line = '#e4e4e1';
        $soft = '#f7f7f5';
        $font = "font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;";
        $label = "$font font-size: 10px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: $muted;";
        $address = collect([$order->delivery_address, $order->delivery_area, $order->delivery_city, $order->delivery_postal_code, $order->delivery_country])->filter()->implode(', ');
        $itemCount = $order->items->sum('quantity');
    @endphp

    {{-- Greeting --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        <tr>
            <td class="heading-sm" style="{{ $font }} font-size: 22px; font-weight: bold; color: {{ $ink }}; padding: 0 0 8px;">Thank you for your order, {{ $order->customer_name }}</td>
        </tr>
        <tr>
            <td style="{{ $font }} font-size: 14px; line-height: 1.6; color: {{ $muted }}; padding: 0 0 22px;">
                We have received your order and will start preparing it. Every piece is made to order, and we will email you as it moves through production and dispatch.
            </td>
        </tr>
    </table>

    {{-- Order facts: one label/value pair per row, so nothing runs together on a phone --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; background: {{ $soft }}; border: 1px solid {{ $line }}; border-radius: 4px; margin-bottom: 28px;">
        <tr>
            <td style="{{ $font }} padding: 16px 18px 6px;">
                <div style="{{ $label }} margin-bottom: 3px;">Order number</div>
                <div style="font-size: 14px; font-weight: bold; color: {{ $ink }}; word-break: break-all;">{{ $order->order_number }}</div>
            </td>
        </tr>
        <tr>
            <td style="{{ $font }} padding: 10px 18px 6px;">
                <div style="{{ $label }} margin-bottom: 3px;">Payment</div>
                <div style="font-size: 14px; color: {{ $ink }};">{{ $order->payment_method_label }}</div>
            </td>
        </tr>
        <tr>
            <td style="{{ $font }} padding: 10px 18px 16px;">
                <div style="{{ $label }} margin-bottom: 3px;">Ship to</div>
                <div style="font-size: 14px; line-height: 1.5; color: {{ $ink }};">{{ $address ?: '—' }}</div>
            </td>
        </tr>
    </table>

    {{-- Items --}}
    <div style="{{ $label }} padding: 0 0 8px; border-bottom: 1px solid {{ $ink }};">Your order · {{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        @foreach($order->items as $item)
            <tr>
                <td style="{{ $font }} padding: 16px 10px 16px 0; border-bottom: 1px solid {{ $line }}; vertical-align: top;">
                    <div style="font-size: 14px; font-weight: bold; color: {{ $ink }}; line-height: 1.4;">{{ $item->product_title }}</div>
                    <div style="font-size: 12px; color: {{ $muted }}; line-height: 1.7; margin-top: 4px;">
                        @if($item->variant_name)Size: <span style="color: {{ $ink }};">{{ $item->variant_name }}</span><br>@endif
                        @foreach(($item->options_snapshot ?? []) as $option)
                            {{ $option['group_name'] ?? 'Option' }}: <span style="color: {{ $ink }};">{{ $option['value_name'] ?? '' }}</span>@if(!empty($option['price_adjustment']) && (float) $option['price_adjustment'] != 0) ({{ (float) $option['price_adjustment'] > 0 ? '+' : '' }}{{ order_price($order, $option['price_adjustment']) }})@endif<br>
                        @endforeach
                        @foreach(\App\Services\ProductCustomizationService::lines($item->customization) as $custom)
                            {{ $custom['label'] }}: <span style="color: {{ $ink }};">{{ $custom['value'] }}</span><br>
                        @endforeach
                        @if($item->special_request)Note: <span style="color: {{ $ink }};">{{ $item->special_request }}</span><br>@endif
                        Qty {{ $item->quantity }}
                    </div>
                </td>
                <td width="80" style="{{ $font }} padding: 16px 0; border-bottom: 1px solid {{ $line }}; vertical-align: top; text-align: right; font-size: 14px; font-weight: bold; color: {{ $ink }}; white-space: nowrap;">{{ order_price($order, $item->total_price) }}</td>
            </tr>
        @endforeach
    </table>

    {{-- Totals --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; margin: 6px 0 28px;">
        @foreach(array_filter([
            ['Subtotal', order_price($order, $order->subtotal)],
            $order->discount_amount > 0 ? ['Discount', '−'.order_price($order, $order->discount_amount)] : null,
            ['Shipping', $order->delivery_fee_label],
            $order->tax_amount > 0 ? ['Tax', order_price($order, $order->tax_amount)] : null,
        ]) as [$name, $value])
            <tr>
                <td style="{{ $font }} padding: 6px 0; font-size: 13px; color: {{ $muted }};">{{ $name }}</td>
                <td style="{{ $font }} padding: 6px 0; font-size: 13px; color: {{ $ink }}; text-align: right; white-space: nowrap;">{{ $value }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="{{ $font }} padding: 12px 0 0; border-top: 1px solid {{ $line }}; font-size: 14px; font-weight: bold; color: {{ $ink }};">Total</td>
            <td style="{{ $font }} padding: 12px 0 0; border-top: 1px solid {{ $line }}; font-size: 18px; font-weight: bold; color: {{ $ink }}; text-align: right; white-space: nowrap;">{{ order_price($order, $order->grand_total) }}</td>
        </tr>
    </table>

    @if($order->needs_measurements)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; margin-bottom: 28px;">
            <tr>
                <td style="{{ $font }} padding: 16px 18px; background: {{ $soft }}; border-left: 3px solid {{ $ink }}; font-size: 13px; line-height: 1.6; color: {{ $ink }};">
                    <div style="font-size: 14px; font-weight: bold; margin-bottom: 4px;">Next step: send your measurements</div>
                    Your order includes a Custom Size or made-to-measure piece. Please send your body measurements with order number <strong style="word-break: break-all;">{{ $order->order_number }}</strong> so we can start production.
                    <div style="margin-top: 10px;">
                        <a href="{{ route('guide.how-to-measure') }}" style="color: {{ $ink }}; font-weight: bold;">How to measure</a> &nbsp;·&nbsp;
                        <a href="{{ route('guide.measurement-form', ['order' => $order->order_number]) }}" style="color: {{ $ink }}; font-weight: bold;">Send your measurements</a>
                    </div>
                </td>
            </tr>
        </table>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        {{-- Manual methods (bank transfer, wallets) have instructions; card gateways and COD do not. --}}
        @if($order->payment_method !== 'cod' && ! ($order->payment_instructions_snapshot['gateway'] ?? false))
            <tr>
                <td align="center" style="padding: 0 0 12px;">
                    <a href="{{ route('checkout.payment-instructions', $order->id) }}" style="{{ $font }} display: inline-block; background: #ffffff; color: {{ $ink }}; border: 1px solid {{ $ink }}; text-decoration: none; padding: 12px 26px; border-radius: 4px; font-size: 12px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;">View Payment Instructions</a>
                </td>
            </tr>
        @endif
        <tr>
            <td align="center" style="padding: 0 0 4px;">
                <a href="{{ route('orders.track-guest', $order->tracking_token) }}" style="{{ $font }} display: inline-block; background: {{ $ink }}; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 4px; font-size: 12px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;">Track your order</a>
            </td>
        </tr>
        <tr>
            <td align="center" style="{{ $font }} padding: 12px 0 0; font-size: 12px; color: {{ $muted }}; line-height: 1.5;">Questions about your order? Just reply to this email.</td>
        </tr>
    </table>
@endsection
