@php
    $emailBrand = $brand ?? (isset($order) ? ($order->brand_snapshot ?? \App\Services\StoreIdentity::snapshot()) : \App\Services\StoreIdentity::snapshot());
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>@yield('title', $emailBrand['name'])</title>
    <style>
        /* Brand: matches storefront theme */
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f4f2;
            margin: 0;
            padding: 0;
            color: #17120f;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border: 1px solid #e4e4e1;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(23, 18, 15, 0.06);
        }
        .header {
            background-color: #17120f;
            padding: 30px;
            text-align: center;
            border-bottom: 0;
        }
        .header h1 {
            color: #ffffff;
            font-size: 24px;
            margin: 0;
            letter-spacing: 1px;
        }
        .header p {
            color: #bdbdbd;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 5px 0 0 0;
        }
        .body {
            padding: 30px;
        }
        .welcome {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #17120f;
        }
        .intro {
            font-size: 14px;
            color: #6f6f6f;
            line-height: 1.6;
            margin-bottom: 25px;
        }
        .button {
            display: inline-block;
            background-color: #17120f;
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-top: 15px;
            text-align: center;
        }
        .footer {
            background-color: #f7f7f5;
            padding: 20px;
            text-align: center;
            font-size: 11px;
            color: #6f6f6f;
            border-top: 1px solid #e4e4e1;
        }
        .social-links {
            margin-top: 15px;
        }
        .social-link {
            display: inline-block;
            margin: 0 8px;
            color: #17120f;
            text-decoration: none;
            font-weight: bold;
        }

        /* Order Confirmation & Update specifics */
        .summary-box {
            background-color: #f4f4f2;
            border: 1px solid #e4e4e1;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 25px;
            font-size: 13px;
        }
        .summary-row {
            display: block;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .summary-row:last-child {
            margin-bottom: 0;
        }
        .summary-label {
            color: #6f6f6f;
        }
        .summary-value {
            font-weight: bold;
            color: #17120f;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 13px;
        }
        .table th {
            text-align: left;
            padding: 10px;
            border-bottom: 2px solid #e4e4e1;
            color: #17120f;
            font-weight: bold;
        }
        .table td {
            padding: 12px 10px;
            border-bottom: 1px solid #f7f7f5;
            color: #17120f;
        }
        .total-box {
            border-top: 2px solid #e4e4e1;
            padding-top: 15px;
            margin-top: 15px;
            text-align: right;
            font-size: 15px;
            font-weight: bold;
            color: #17120f;
        }
        .total-value {
            color: #17120f;
            font-size: 18px;
        }

        /* Welcome Email specifics */
        .features-box {
            background-color: #f4f4f2;
            border: 1px solid #e4e4e1;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .feature-item {
            margin-bottom: 12px;
            font-size: 13px;
            line-height: 1.5;
            color: #6f6f6f;
        }
        .feature-item:last-child {
            margin-bottom: 0;
        }
        .feature-title {
            font-weight: bold;
            color: #17120f;
        }

        /* Forgot Password specifics */
        .warning-box {
            background-color: #f7f7f5;
            border: 1px solid #e4e4e1;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 25px;
            font-size: 13px;
            color: #6f6f6f;
            line-height: 1.5;
        }
        .break-link {
            font-size: 11px;
            color: #6f6f6f;
            word-break: break-all;
            margin-top: 20px;
            text-align: center;
        }

        /* Order Status Update specifics */
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            font-weight: bold;
            font-size: 14px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 25px;
        }
        .status-pending { background-color: #FFC857; color: #17120f; }
        .status-confirmed { background-color: #bdbdbd; color: #17120f; }
        .status-preparing { background-color: #f7f7f5; color: #17120f; }
        .status-out_for_delivery { background-color: #bdbdbd; color: #17120f; }
        .status-delivered { background-color: #d7eadb; color: #17120f; }
        .status-cancelled { background-color: #fee2e2; color: #991b1b; }

        .progress-container {
            margin: 30px 0;
            text-align: center;
        }
        .steps {
            display: table;
            width: 100%;
            table-layout: fixed;
            margin: 0 auto;
            padding: 0;
        }
        .step {
            display: table-cell;
            text-align: center;
            position: relative;
            font-size: 11px;
            color: #6f6f6f;
        }
        .step-icon {
            width: 24px;
            height: 24px;
            line-height: 24px;
            border-radius: 50%;
            background-color: #f7f7f5;
            color: #6f6f6f;
            margin: 0 auto 8px auto;
            font-weight: bold;
            font-size: 12px;
            position: relative;
            z-index: 2;
        }
        .step.active {
            color: #17120f;
            font-weight: bold;
        }
        .step.active .step-icon {
            background-color: #17120f;
            color: #ffffff;
        }
        .step::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 4px;
            background-color: #e4e4e1;
            top: 10px;
            left: 50%;
            z-index: 1;
        }
        .step:last-child::after {
            display: none;
        }
        .step.completed::after {
            background-color: #17120f;
        }
        .admin-note {
            background-color: #f4f4f2;
            border-left: 4px solid #17120f;
            padding: 15px;
            margin-bottom: 25px;
            font-size: 13px;
            font-style: italic;
            color: #17120f;
            border-radius: 0 12px 12px 0;
        }
        /* Phones: edge-to-edge card, tighter padding, smaller logo. Gmail, Apple Mail and Outlook apps honour this. */
        @media only screen and (max-width: 620px) {
            .container { margin: 0 !important; border-radius: 0 !important; border-left: 0 !important; border-right: 0 !important; }
            .header { padding: 22px 16px !important; }
            .header img { width: 160px !important; height: 68px !important; }
            .body { padding: 24px 18px !important; }
            .footer { padding: 18px 16px !important; }
            .stack-sm { display: block !important; width: 100% !important; box-sizing: border-box; }
            .stack-sm-divider { border-left: 0 !important; border-top: 1px solid #e4e4e1 !important; }
            .hide-sm { display: none !important; }
            .heading-sm { font-size: 20px !important; }
        }
    </style>
</head>
<body>

    <div class="container">
        {{-- Header branding --}}
        <div class="header">
            @php
                $storeLogoUrl = app(\App\Services\Media\ContentMediaService::class)->branding('site_logo')['url'] ?? null;
            @endphp
            @if(! $storeLogoUrl)
                {{-- PNG, not SVG: Gmail and Outlook do not render SVG images. White artwork for the dark header. --}}
                <img src="{{ asset('brand/logo-white.png') }}" alt="{{ $emailBrand['name'] }}" width="208" height="88" style="display: block; margin: 0 auto; width: 208px; height: 88px; border: 0;">
            @else
            <table align="center" border="0" cellpadding="0" cellspacing="0" style="margin: 0 auto; text-align: left;">
                <tr>
                    <td style="padding-right: 12px; vertical-align: middle;">
                        @if($storeLogoUrl)
                            <img src="{{ $storeLogoUrl }}" alt="{{ setting('site_name', 'Store') }} Logo" width="45" height="45" style="height: 45px; width: 45px; border-radius: 50%; display: block;">
                        @endif
                    </td>
                    <td style="vertical-align: middle; line-height: 1.2;">
                        <span style="color: #ffffff; font-size: 24px; font-weight: bold; letter-spacing: 1px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; display: block;">{{ $emailBrand['name'] }}</span>
                        <span style="color: #bdbdbd; font-size: 11px; text-transform: uppercase; letter-spacing: 2px; margin-top: 4px; display: block; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; padding-left: 3px;">{{ $emailBrand['tagline'] ?? '' }}</span>
                    </td>
                </tr>
            </table>
            @endif
        </div>

        {{-- Email Body --}}
        <div class="body">
            @yield('content')
        </div>

        {{-- Footer --}}
        <div class="footer">
            <p>© {{ date('Y') }} {{ $emailBrand['name'] }}. All rights reserved.</p>
            @php
                $emailAddress = trim((string) ($emailBrand['address'] ?? ''));
                $emailFacebook = trim((string) setting('facebook_url'));
                $emailInstagram = trim((string) setting('instagram_url'));
                $emailTiktok = trim((string) setting('tiktok_url'));
                $emailWhatsapp = preg_replace('/[^0-9]/', '', (string) setting('site_whatsapp'));
            @endphp
            @if($emailAddress)
                <p>{{ $emailAddress }}</p>
            @endif
            @if($emailFacebook || $emailInstagram || $emailTiktok || $emailWhatsapp)
            <div class="social-links">
                @if($emailFacebook)
                    <a href="{{ $emailFacebook }}" class="social-link">Facebook</a>
                @endif
                @if($emailInstagram)
                    <a href="{{ $emailInstagram }}" class="social-link">Instagram</a>
                @endif
                @if($emailTiktok)
                    <a href="{{ $emailTiktok }}" class="social-link">TikTok</a>
                @endif
                @if($emailWhatsapp)
                    <a href="https://wa.me/{{ $emailWhatsapp }}" class="social-link">WhatsApp</a>
                @endif
            </div>
            @endif
        </div>
    </div>

</body>
</html>
