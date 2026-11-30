@extends('emails.layout')

@section('title', 'Order Status Update — '.$order->store_name)

@section('content')
    @php
        $ink = '#17120f';
        $muted = '#6f6f6f';
        $line = '#e4e4e1';
        $soft = '#f7f7f5';
        $font = "font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;";
        $label = "$font font-size: 10px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: $muted;";
        $steps = ['confirmed' => 'Confirmed', 'preparing' => 'In production', 'out_for_delivery' => 'Shipped', 'delivered' => 'Delivered'];
        $reached = array_search($order->status, array_keys($steps), true);
        $reached = $reached === false ? ($order->status === 'pending' ? 0 : -1) : $reached;
        $address = collect([$order->delivery_address, $order->delivery_area, $order->delivery_city, $order->delivery_postal_code, $order->delivery_country])->filter()->implode(', ');
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        <tr>
            <td class="heading-sm" style="{{ $font }} font-size: 22px; font-weight: bold; color: {{ $ink }}; padding: 0 0 8px;">Your order is {{ strtolower($order->status_label) }}</td>
        </tr>
        <tr>
            <td style="{{ $font }} font-size: 14px; line-height: 1.6; color: {{ $muted }}; padding: 0 0 24px;">Hello {{ $order->customer_name }}, here is the latest on your order.</td>
        </tr>
    </table>

    {{-- Progress: real table cells so the four steps stay in one row on every phone --}}
    @if($order->status !== 'cancelled')
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; table-layout: fixed; margin-bottom: 28px;">
            <tr>
                @foreach(array_values($steps) as $i => $stepLabel)
                    @php $done = $i <= $reached; @endphp
                    <td style="{{ $font }} padding: 0 2px; vertical-align: top; text-align: center;">
                        <div style="height: 4px; background: {{ $done ? $ink : $line }}; border-radius: 2px; margin-bottom: 8px;"></div>
                        <div style="font-size: 11px; line-height: 1.3; color: {{ $done ? $ink : $muted }}; font-weight: {{ $i === $reached ? 'bold' : 'normal' }};">{{ $stepLabel }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @else
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; margin-bottom: 24px;">
            <tr><td style="{{ $font }} padding: 12px 16px; background: #fdecec; color: #991b1b; font-size: 13px; border-radius: 4px;">This order has been cancelled. Reply to this email if you have any questions.</td></tr>
        </table>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; background: {{ $soft }}; border: 1px solid {{ $line }}; border-radius: 4px; margin-bottom: 28px;">
        <tr>
            <td style="{{ $font }} padding: 16px 18px 6px;">
                <div style="{{ $label }} margin-bottom: 3px;">Order number</div>
                <div style="font-size: 14px; font-weight: bold; color: {{ $ink }}; word-break: break-all;">{{ $order->order_number }}</div>
            </td>
        </tr>
        <tr>
            <td style="{{ $font }} padding: 10px 18px 6px;">
                <div style="{{ $label }} margin-bottom: 3px;">Order total</div>
                <div style="font-size: 14px; color: {{ $ink }};">{{ order_price($order, $order->grand_total) }}</div>
            </td>
        </tr>
        <tr>
            <td style="{{ $font }} padding: 10px 18px 16px;">
                <div style="{{ $label }} margin-bottom: 3px;">Ship to</div>
                <div style="font-size: 14px; line-height: 1.5; color: {{ $ink }};">{{ $address ?: '—' }}</div>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
        <tr>
            <td align="center">
                <a href="{{ route('orders.track-guest', $order->tracking_token) }}" style="{{ $font }} display: inline-block; background: {{ $ink }}; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 4px; font-size: 12px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;">Track your order</a>
            </td>
        </tr>
        <tr>
            <td align="center" style="{{ $font }} padding: 12px 0 0; font-size: 12px; color: {{ $muted }};">Questions? Just reply to this email.</td>
        </tr>
    </table>
@endsection
