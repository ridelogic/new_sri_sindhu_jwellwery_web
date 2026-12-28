<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gold &amp; Silver Rate Today | {{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --maroon-900: #3A0C18;
            --maroon-800: #581226;
            --gold-600: #A9802E;
            --gold-500: #C19A3C;
            --gold-300: #E3C878;
            --ivory-50: #FBF6EE;
            --ivory-100: #F4E9D9;
            --ink-900: #2A1810;
            --ink-600: #6B5648;
            --hairline: rgba(169, 128, 46, 0.35);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Inter', Arial, sans-serif;
            background-color: var(--ivory-50);
            color: var(--ink-900);
            line-height: 1.6;
        }

        h1, h2, .brand-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-weight: 700;
            margin: 0;
        }

        a { color: inherit; text-decoration: none; }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 24px;
        }

        header {
            background: var(--maroon-900);
            color: var(--ivory-50);
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 0;
        }

        .brand { display: flex; align-items: center; gap: 12px; color: #fff; }
        .brand img { height: 40px; width: 40px; border-radius: 50%; object-fit: cover; }
        .brand-name { font-size: 20px; }

        .back-home {
            border: 1px solid var(--gold-500);
            color: var(--gold-300);
            padding: 8px 18px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
        }
        .back-home:hover { background: var(--gold-500); color: var(--maroon-900); }

        .page-hero {
            padding: 56px 0 40px;
            text-align: center;
        }

        .eyebrow {
            display: inline-block;
            font-size: 13px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--gold-600);
            font-weight: 600;
            margin-bottom: 14px;
        }

        .page-hero h1 {
            font-size: 36px;
            color: var(--maroon-800);
        }

        .page-hero p {
            margin-top: 12px;
            color: var(--ink-600);
            font-size: 16px;
        }

        .rate-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            padding: 0 0 72px;
        }

        .rate-card {
            background: #fff;
            border: 1px solid var(--hairline);
            border-radius: 16px;
            padding: 32px 28px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(58, 12, 24, 0.06);
        }

        .rate-card .metal-label {
            font-size: 13px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--gold-600);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .rate-card .metal-value {
            font-size: 34px;
            font-weight: 700;
            color: var(--maroon-900);
            font-family: 'Playfair Display', Georgia, serif;
        }

        .rate-card .metal-unit {
            font-size: 14px;
            color: var(--ink-600);
            margin-top: 4px;
        }

        .rate-card .metal-updated {
            margin-top: 16px;
            font-size: 12.5px;
            color: var(--ink-600);
            border-top: 1px dashed var(--hairline);
            padding-top: 12px;
        }

        footer {
            background: var(--maroon-900);
            color: var(--ivory-100);
            padding: 28px 0;
            text-align: center;
            font-size: 13.5px;
        }

        footer a { color: var(--gold-300); }
    </style>
</head>
<body>

<header>
    <div class="container header-inner">
        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset($siteSettings->logo_image ?: 'images/logo.png') }}" alt="{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}">
            <span class="brand-name">{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}</span>
        </a>
        <a href="{{ url('/') }}" class="back-home">&larr; Back to Home</a>
    </div>
</header>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Today's Rate</span>
        <h1>Gold &amp; Silver Rate</h1>
        <p>Transparent daily rates, updated directly by our team &mdash; priced per 1 gram.</p>
    </div>
</section>

<div class="container">
    <div class="rate-cards">

        <div class="rate-card">
            <div class="metal-label">Gold 22K</div>
            <div class="metal-value">
                @if($siteSettings->gold_rate_22k)
                    &#8377;{{ number_format($siteSettings->gold_rate_22k, 2) }}
                @else
                    &mdash;
                @endif
            </div>
            <div class="metal-unit">per 1 gram</div>
            <div class="metal-updated">
                @if($siteSettings->gold_rate_22k_updated_at)
                    Last Updated: {{ $siteSettings->gold_rate_22k_updated_at->format('d-M-Y h:i A') }}
                @else
                    Not updated yet
                @endif
            </div>
        </div>

        <div class="rate-card">
            <div class="metal-label">Gold 24K</div>
            <div class="metal-value">
                @if($siteSettings->gold_rate_24k)
                    &#8377;{{ number_format($siteSettings->gold_rate_24k, 2) }}
                @else
                    &mdash;
                @endif
            </div>
            <div class="metal-unit">per 1 gram</div>
            <div class="metal-updated">
                @if($siteSettings->gold_rate_24k_updated_at)
                    Last Updated: {{ $siteSettings->gold_rate_24k_updated_at->format('d-M-Y h:i A') }}
                @else
                    Not updated yet
                @endif
            </div>
        </div>

        <div class="rate-card">
            <div class="metal-label">Silver</div>
            <div class="metal-value">
                @if($siteSettings->silver_rate)
                    &#8377;{{ number_format($siteSettings->silver_rate, 2) }}
                @else
                    &mdash;
                @endif
            </div>
            <div class="metal-unit">per 1 gram</div>
            <div class="metal-updated">
                @if($siteSettings->silver_rate_updated_at)
                    Last Updated: {{ $siteSettings->silver_rate_updated_at->format('d-M-Y h:i A') }}
                @else
                    Not updated yet
                @endif
            </div>
        </div>

    </div>
</div>

<footer>
    <div class="container">
        &copy; {{ date('Y') }} {{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}. All Rights Reserved.
        &middot; <a href="{{ url('/') }}">Back to Home</a>
    </div>
</footer>

</body>
</html>
