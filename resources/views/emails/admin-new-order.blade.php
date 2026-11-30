@extends('emails.layout')

@section('title', 'New paid order '.$order->order_number)

@section('content')
    @php
        $ink = '#17120f';
        $muted = '#6f6f6f';
        $line = '#e4e4e1';
        $soft = '#f7f7f5';
        $font = "font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;";
        $label = "$font font-size: 10px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: $muted;";
        $placed = $order->created_at
            ? \Illuminate\Support\Carbon::parse($order->created_at)->timezone(config('site.timezone', config('app.timezone')))->format('j M Y, H:i')
            : null;
        $paid = $order->payment_status === 'paid';
        $address = collect([$order->delivery_address, $order->delivery_area, $order->delivery_city, $order->delivery_postal_code, $order->delivery_country])->filter()->implode(', ');
        $itemCount = $order->items->sum('quantity');
    @endphp

    {{-- Headline --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        <tr>
            <td style="{{ $font }} padding: 0 0 6px;">
                <span style="display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 10px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; {{ $paid ? 'background: #e7f4ea; color: #1f6b35;' : 'background: #fdf3dc; color: #8a5a00;' }}">
                    {{ $paid ? 'Payment received' : 'Payment '.$order->payment_status }}
                </span>
            </td>
        </tr>
        <tr>
            <td class="heading-sm" style="{{ $font }} font-size: 24px; font-weight: bold; color: {{ $ink }}; padding: 8px 0 2px;">New order received</td>
        </tr>
        <tr>
            <td style="{{ $font }} font-size: 13px; font-weight: bold; letter-spacing: .5px; color: {{ $ink }}; padding: 0 0 4px; word-break: break-all;">{{ $order->order_number }}</td>
        </tr>
        <tr>
            <td style="{{ $font }} font-size: 13px; color: {{ $muted }}; padding: 0 0 24px; line-height: 1.5;">
                {{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }} · {{ order_price($order, $order->grand_total) }}@if($placed) · Placed {{ $placed }}@endif
            </td>
        </tr>
    </table>

    {{-- Order details first: what was bought --}}
    <div style="{{ $label }} padding: 0 0 8px; border-bottom: 1px solid {{ $ink }};">Order details</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; margin-bottom: 4px;">
        @foreach($order->items as $item)
            <tr>
                <td style="{{ $font }} padding: 16px 12px 16px 0; border-bottom: 1px solid {{ $line }}; vertical-align: top;">
                    <div style="font-size: 14px; font-weight: bold; color: {{ $ink }}; line-height: 1.4;">{{ $item->product_title }}</div>
                    <div style="font-size: 12px; color: {{ $muted }}; line-height: 1.7; margin-top: 4px;">
                        @if($item->variant_name)Size: <span style="color: {{ $ink }};">{{ $item->variant_name }}</span><br>@endif
                        @foreach(($item->options_snapshot ?? []) as $option)
                            {{ $option['group_name'] ?? 'Option' }}: <span style="color: {{ $ink }};">{{ $option['value_name'] ?? '' }}</span>@if(!empty($option['price_adjustment']) && (float) $option['price_adjustment'] != 0) ({{ (float) $option['price_adjustment'] > 0 ? '+' : '' }}{{ order_price($order, $option['price_adjustment']) }})@endif<br>
                        @endforeach
                        @foreach(\App\Services\ProductCustomizationService::lines($item->customization) as $custom)
                            {{ $custom['label'] }}: <span style="color: {{ $ink }};">{{ $custom['value'] }}</span><br>
                        @endforeach
                        SKU {{ $item->product_sku ?: '—' }} · {{ order_price($order, $item->unit_price) }} each
                    </div>
                    @if($item->special_request)
                        <div style="margin-top: 10px; padding: 10px 12px; background: {{ $soft }}; border-left: 3px solid {{ $ink }}; font-size: 12px; color: {{ $ink }}; line-height: 1.5;">
                            <span style="{{ $label }} display: block; margin-bottom: 3px;">Order instructions</span>{{ $item->special_request }}
                        </div>
                    @endif
                </td>
                <td width="40" style="{{ $font }} padding: 16px 0; border-bottom: 1px solid {{ $line }}; vertical-align: top; text-align: center; font-size: 13px; color: {{ $muted }}; white-space: nowrap;">× {{ $item->quantity }}</td>
                <td width="90" style="{{ $font }} padding: 16px 0 16px 12px; border-bottom: 1px solid {{ $line }}; vertical-align: top; text-align: right; font-size: 14px; font-weight: bold; color: {{ $ink }}; white-space: nowrap;">{{ order_price($order, $item->total_price) }}</td>
            </tr>
        @endforeach
    </table>

    {{-- Totals --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; margin-bottom: 32px;">
        @foreach(array_filter([
            ['Subtotal', order_price($order, $order->subtotal)],
            $order->discount_amount > 0 ? ['Discount', '−'.order_price($order, $order->discount_amount)] : null,
            ['Shipping', $order->delivery_fee_label],
            $order->tax_amount > 0 ? ['Tax', order_price($order, $order->tax_amount)] : null,
        ]) as [$name, $value])
            <tr>
                <td style="{{ $font }} padding: 6px 0; font-size: 13px; color: {{ $muted }}; text-align: right;">{{ $name }}</td>
                <td width="120" style="{{ $font }} padding: 6px 0; font-size: 13px; color: {{ $ink }}; text-align: right;">{{ $value }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="{{ $font }} padding: 12px 0 0; border-top: 1px solid {{ $line }}; font-size: 14px; font-weight: bold; color: {{ $ink }}; text-align: right;">Total paid</td>
            <td width="120" style="{{ $font }} padding: 12px 0 0; border-top: 1px solid {{ $line }}; font-size: 18px; font-weight: bold; color: {{ $ink }}; text-align: right;">{{ order_price($order, $order->grand_total) }}</td>
        </tr>
    </table>

    {{-- Customer and shipping below the order --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; background: {{ $soft }}; border: 1px solid {{ $line }}; border-radius: 4px;">
        <tr>
            <td class="stack-sm" width="50%" style="{{ $font }} padding: 18px 20px; vertical-align: top; font-size: 13px; line-height: 1.6; color: {{ $ink }};">
                <div style="{{ $label }} margin-bottom: 8px;">Customer</div>
                <strong>{{ $order->customer_name }}</strong><br>
                <a href="mailto:{{ $order->customer_email }}" style="color: {{ $ink }}; text-decoration: underline;">{{ $order->customer_email }}</a>
                @if($order->customer_phone)<br><a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}" style="color: {{ $ink }}; text-decoration: none;">{{ $order->customer_phone }}</a>@endif
            </td>
            <td class="stack-sm stack-sm-divider" width="50%" style="{{ $font }} padding: 18px 20px; vertical-align: top; font-size: 13px; line-height: 1.6; color: {{ $ink }}; border-left: 1px solid {{ $line }};">
                <div style="{{ $label }} margin-bottom: 8px;">Ship to</div>
                {{ $address ?: '—' }}
            </td>
        </tr>
        <tr>
            <td colspan="2" style="{{ $font }} padding: 14px 20px; border-top: 1px solid {{ $line }}; font-size: 13px; color: {{ $ink }};">
                <span style="{{ $label }}">Payment</span>&nbsp;&nbsp;{{ $order->payment_method_label }} · {{ ucfirst((string) $order->payment_status) }}
            </td>
        </tr>
        @if($order->order_notes)
            <tr>
                <td colspan="2" style="{{ $font }} padding: 14px 20px; border-top: 1px solid {{ $line }}; font-size: 13px; line-height: 1.5; color: {{ $ink }};">
                    <div style="{{ $label }} margin-bottom: 4px;">Customer notes</div>
                    {{ $order->order_notes }}
                </td>
            </tr>
        @endif
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        <tr>
            <td align="center" style="padding: 28px 0 4px;">
                <a href="{{ route('admin.orders.show', $order->id) }}" style="{{ $font }} display: inline-block; background: {{ $ink }}; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 4px; font-size: 12px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;">View order in admin</a>
            </td>
        </tr>
        <tr>
            <td align="center" style="{{ $font }} padding: 10px 0 0; font-size: 11px; color: {{ $muted }};">Reply to this email to contact the customer directly.</td>
        </tr>
    </table>
@endsection
