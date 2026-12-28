<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }} | Gold Savings Plans</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* ===================== DESIGN TOKENS ===================== */
        :root {
            --maroon-900: #3A0C18;
            --maroon-800: #581226;
            --maroon-700: #731A33;
            --gold-600: #A9802E;
            --gold-500: #C19A3C;
            --gold-300: #E3C878;
            --ivory-50: #FBF6EE;
            --ivory-100: #F4E9D9;
            --cream-white: #FFFDF9;
            --ink-900: #2A1810;
            --ink-600: #6B5648;
            --on-dark: #F3E6D8;
            --on-dark-muted: #CBAE9C;
            --hairline: rgba(169, 128, 46, 0.35);
            --header-height: 130px;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Inter', Arial, sans-serif;
            background-color: var(--ivory-50);
            color: var(--ink-900);
            line-height: 1.6;
        }

        h1, h2, h3, .brand-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-weight: 700;
            margin: 0;
        }

        a { color: inherit; }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

        section {
            padding: 112px 0;
        }

        section.alt {
            background-color: var(--ivory-100);
        }

        section.on-dark {
            background: var(--maroon-900);
            color: var(--on-dark);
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

        section.on-dark .eyebrow { color: var(--gold-300); }

        .section-head {
            text-align: center;
            max-width: 640px;
            margin: 0 auto 56px;
        }

        .section-head h2 {
            font-size: 37px;
            color: var(--maroon-800);
            margin-bottom: 14px;
        }

        section.on-dark .section-head h2 { color: #fff; }

        .section-head p {
            color: var(--ink-600);
            font-size: 16px;
            margin: 0;
        }

        section.on-dark .section-head p { color: var(--on-dark-muted); }

        .divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin: 0 auto 18px;
            width: 140px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--gold-500);
        }

        .divider span {
            width: 6px;
            height: 6px;
            background: var(--gold-500);
            transform: rotate(45deg);
            flex-shrink: 0;
        }

        /* ===================== HEADER (2-row, Aurielle-style) ===================== */
        header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: var(--maroon-900);
            color: var(--on-dark);
        }

        .header-utility {
            border-bottom: 1px solid rgba(227, 200, 120, 0.18);
        }

        .header-utility-inner {
            max-width: 1240px;
            margin: 0 auto;
            padding: 8px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            font-size: 11px;
            letter-spacing: 0.6px;
            color: var(--on-dark-muted);
        }

        .header-utility-tagline {
            text-transform: uppercase;
            letter-spacing: 1.4px;
            font-weight: 600;
            color: var(--gold-300);
        }

        .header-utility-contact {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .header-utility-contact a {
            text-decoration: none;
            color: var(--on-dark-muted);
            font-weight: 500;
        }

        .header-utility-contact a:hover { color: var(--gold-300); }

        /* Single combined brand + navigation row */
        .header-main-inner {
            max-width: 1240px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 28px;
            position: relative;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            flex-shrink: 0;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #fff;
            border: 1px solid var(--gold-300);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .brand-name {
            font-size: 22px;
            letter-spacing: 0.6px;
            color: #fff;
            white-space: nowrap;
        }

        nav.main-nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        nav.main-nav a {
            text-decoration: none;
            color: var(--on-dark);
            font-weight: 500;
            font-size: 13px;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            transition: color 0.2s;
        }

        nav.main-nav a:hover {
            color: var(--gold-300);
        }

        .nav-toggle-label {
            display: none;
            cursor: pointer;
            width: 26px;
            height: 18px;
            position: relative;
            flex-shrink: 0;
        }

        .nav-toggle-label span,
        .nav-toggle-label span::before,
        .nav-toggle-label span::after {
            content: '';
            position: absolute;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--on-dark);
        }

        .nav-toggle-label span { top: 8px; }
        .nav-toggle-label span::before { top: -8px; }
        .nav-toggle-label span::after { top: 8px; }

        #nav-toggle { display: none; }

        /* ===================== HERO (full-bleed image slider) ===================== */
        .hero-slider {
            position: relative;
            width: 100%;
            min-height: 640px;
            overflow: hidden;
            background: var(--maroon-900);
        }

        .hero-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            visibility: hidden;
            transition: opacity 1.1s ease;
            z-index: 1;
        }

        .hero-slide.is-active {
            opacity: 1;
            visibility: visible;
            z-index: 2;
        }

        .hero-slide img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        /* Burgundy gradient overlay — strongest over the text column, fading
           out toward the image so the photograph stays the dominant visual. */
        .hero-slide::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg,
                rgba(42, 9, 18, 0.86) 0%,
                rgba(42, 9, 18, 0.62) 32%,
                rgba(58, 12, 24, 0.22) 55%,
                rgba(58, 12, 24, 0) 72%);
            z-index: 1;
        }

        .hero-slide .container {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            align-items: center;
        }

        .hero-slide-copy { max-width: 520px; padding: 90px 0; }

        .hero-slide-copy h1 {
            font-size: 52px;
            color: #FFFDF9;
            margin: 0 0 18px;
            line-height: 1.14;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 18px rgba(0,0,0,0.25);
        }

        .hero-slide-copy p {
            font-size: 17px;
            color: var(--on-dark);
            margin-bottom: 32px;
            max-width: 440px;
        }

        .hero-slide-copy .btn-primary .arrow {
            display: inline-block;
            margin-left: 6px;
            transition: transform 0.2s ease;
        }

        .hero-slide-copy .btn-primary:hover .arrow { transform: translateX(3px); }

        .btn {
            display: inline-block;
            padding: 14px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: 0.2s;
        }

        .btn-primary {
            background-color: var(--gold-500);
            color: var(--maroon-900);
        }

        .btn-primary:hover { background-color: var(--gold-300); }

        .btn-outline {
            border: 1px solid var(--gold-300);
            color: #fff;
        }

        .btn-outline:hover { background-color: rgba(255,255,255,0.08); }

        /* Hero-slide-only button styling (shared .btn-primary / .btn-outline
           used elsewhere on the page stay untouched). */
        .hero-slide-copy .btn {
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-size: 13px;
        }

        .hero-slide-copy .btn-primary {
            background-color: var(--gold-500);
            color: var(--maroon-900);
        }

        .hero-slide-copy .btn-primary:hover { background-color: var(--gold-300); }

        /* Navigation arrows */
        .hero-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 3;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid rgba(243,230,216,0.5);
            background: rgba(42,9,18,0.3);
            color: #FFFDF9;
            font-size: 20px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.2s;
            backdrop-filter: blur(2px);
        }

        .hero-arrow:hover { background: rgba(42,9,18,0.55); border-color: var(--gold-300); }
        .hero-arrow.prev { left: 24px; }
        .hero-arrow.next { right: 24px; }

        /* Slide indicators */
        .hero-dots {
            position: absolute;
            left: 50%;
            bottom: 26px;
            transform: translateX(-50%);
            z-index: 3;
            display: flex;
            gap: 10px;
        }

        .hero-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            border: 1px solid rgba(243,230,216,0.7);
            background: transparent;
            padding: 0;
            cursor: pointer;
            transition: 0.2s;
        }

        .hero-dot.is-active { background: var(--gold-300); border-color: var(--gold-300); }

        /* Subtle trust strip beneath the slider */
        .hero-trust-bar {
            background: var(--ivory-50);
            border-bottom: 1px solid var(--hairline);
        }

        .hero-trust {
            display: flex;
            gap: 28px;
            flex-wrap: wrap;
            justify-content: center;
            padding: 18px 0;
        }

        .hero-trust-item {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 12px;
            color: var(--ink-600);
        }

        .hero-trust-item .glyph {
            color: var(--gold-600);
            font-size: 15px;
        }

        /* ===================== COLLECTIONS-STYLE SECTION ===================== */
        .collections-wrap {
            position: relative;
        }

        .collections-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 44px 36px;
        }

        .collection-item {
            width: 190px;
            text-align: center;
        }

        .collection-circle {
            position: relative;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 20px;
            background: linear-gradient(160deg, var(--maroon-800), var(--maroon-900));
            border: 1px solid var(--gold-500);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold-300);
            font-family: 'Playfair Display', serif;
            box-shadow: 0 10px 24px rgba(58, 12, 24, 0.18);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .collection-circle .glyph {
            font-size: 26px;
        }

        .collection-circle .karat {
            font-size: 26px;
            font-weight: 700;
        }

        .collection-item:hover .collection-circle {
            transform: translateY(-6px);
            box-shadow: 0 14px 30px rgba(58, 12, 24, 0.22);
        }

        .collection-item h3 {
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--maroon-800);
            margin-bottom: 6px;
        }

        .collection-item p {
            font-size: 13px;
            color: var(--ink-600);
            margin: 0 0 8px;
        }

        .collection-item a {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: var(--gold-600);
            text-decoration: none;
        }

        .collection-item a:hover { color: var(--maroon-800); }

        /* ===================== RATE BAR (header) ===================== */
        .rate-bar {
            background: var(--maroon-900);
            border-top: 1px solid rgba(227, 200, 120, 0.15);
            border-bottom: 2px solid var(--gold-500);
        }

        .rate-bar-inner {
            max-width: 1240px;
            margin: 0 auto;
            padding: 9px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            row-gap: 4px;
            column-gap: 18px;
        }

        .rate-bar-items {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            justify-content: center;
        }

        .rate-bar-item {
            display: flex;
            align-items: baseline;
            gap: 7px;
            padding: 0 16px;
            border-left: 1px solid rgba(227, 200, 120, 0.25);
            white-space: nowrap;
        }

        .rate-bar-item:first-child { border-left: none; }

        .rate-bar-label {
            font-size: 10.5px;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            color: var(--gold-300);
            font-weight: 600;
        }

        .rate-bar-value {
            font-size: 13.5px;
            font-weight: 600;
            color: #FFFDF9;
        }

        .rate-bar-updated {
            font-size: 10.5px;
            color: var(--on-dark-muted);
            padding-left: 16px;
            border-left: 1px solid rgba(227, 200, 120, 0.25);
            white-space: nowrap;
        }

        /* ===================== PLANS ===================== */
        .plans-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 36px;
            justify-content: center;
            align-items: stretch;
        }

        .plan-card {
            position: relative;
            background: var(--cream-white);
            border: 1px solid var(--hairline);
            border-radius: 16px;
            padding: 42px 34px 34px;
            flex: 1 1 320px;
            max-width: 380px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(58, 12, 24, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }

        .plan-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--gold-300), var(--gold-600), var(--gold-300));
        }

        .plan-card::after {
            content: '';
            position: absolute;
            top: 18px;
            right: -22px;
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--gold-300), var(--gold-500));
            transform: rotate(45deg);
            opacity: 0.16;
        }

        .plan-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(58, 12, 24, 0.14);
            border-color: var(--gold-500);
        }

        .plan-logo {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 16px;
            border: 2px solid var(--gold-300);
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 1;
        }

        .plan-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .plan-card-top {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin: 10px 0 18px;
            position: relative;
            z-index: 1;
        }

        .plan-desc {
            font-size: 14px;
            color: var(--ink-600);
            text-align: center;
            line-height: 1.55;
            margin: 0 0 20px;
        }

        .plan-badge {
            font-size: 12px;
            color: var(--gold-600);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
        }

        .plan-chip {
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--maroon-900);
            background: linear-gradient(135deg, var(--gold-300), var(--gold-500));
            padding: 5px 12px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .plan-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            color: var(--maroon-800);
            letter-spacing: 0.3px;
            margin: 0;
            text-align: center;
        }

        .plan-amount {
            display: flex;
            flex-direction: column;
            gap: 5px;
            background: linear-gradient(135deg, var(--ivory-100), var(--ivory-50));
            border: 1px dashed var(--gold-300);
            border-radius: 10px;
            padding: 16px 18px;
            margin-bottom: 20px;
        }

        .plan-amount-label {
            font-size: 11px;
            color: var(--ink-600);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .plan-amount-value {
            font-family: 'Playfair Display', serif;
            font-size: 21px;
            font-weight: 700;
            color: var(--maroon-800);
        }

        .plan-detail {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 14px;
            padding: 11px 0;
            border-top: 1px dashed var(--hairline);
        }

        .plan-detail:first-child {
            border-top: none;
        }

        .plan-detail span:first-child {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--ink-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 12px;
        }

        .plan-detail span:first-child::before {
            content: '';
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: var(--gold-500);
            flex-shrink: 0;
        }

        .plan-detail span:last-child {
            color: var(--maroon-800);
            font-weight: 600;
            font-size: 14px;
            text-align: right;
        }

        .plan-readmore {
            margin: 4px 0 8px;
        }

        .plan-readmore summary {
            cursor: pointer;
            color: var(--gold-600);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            list-style: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .plan-readmore summary::-webkit-details-marker { display: none; }

        .plan-readmore summary::after {
            content: '\2193';
            font-size: 10px;
            transition: transform 0.2s ease;
        }

        .plan-readmore[open] summary::after {
            transform: rotate(180deg);
        }

        .plan-readmore .plan-details {
            margin-top: 14px;
        }

        .plan-playstore-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: auto;
            padding-top: 24px;
            position: relative;
            z-index: 1;
            transition: opacity 0.2s ease;
        }

        .plan-playstore-badge:hover {
            opacity: 0.85;
        }

        .plan-playstore-badge svg {
            height: 42px;
            width: auto;
        }

        .plans-empty {
            text-align: center;
            color: var(--ink-600);
        }

        /* ===================== SERVICE BENEFITS ===================== */
        .benefits-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            max-width: 1080px;
            margin: 0 auto;
        }

        .benefit-item {
            text-align: center;
            padding: 0 32px;
            border-left: 1px solid rgba(227,200,120,0.22);
        }

        .benefit-item:first-child {
            border-left: none;
        }

        .benefit-icon {
            position: relative;
            width: 78px;
            height: 78px;
            border-radius: 50%;
            border: 1px solid var(--gold-500);
            background: rgba(227,200,120,0.05);
            color: var(--gold-300);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        .benefit-icon::before {
            content: '';
            position: absolute;
            inset: 8px;
            border-radius: 50%;
            border: 1px solid rgba(227,200,120,0.3);
        }

        .benefit-icon svg {
            position: relative;
            z-index: 1;
            width: 30px;
            height: 30px;
        }

        .benefit-item h3 {
            font-size: 16px;
            letter-spacing: 0.3px;
            color: #fff;
            margin-bottom: 9px;
        }

        .benefit-item p {
            font-size: 13.5px;
            line-height: 1.7;
            color: var(--on-dark-muted);
            margin: 0;
        }

        /* ===================== HERITAGE / ABOUT ===================== */
        .heritage-grid {
            display: grid;
            grid-template-columns: 0.85fr 1.15fr;
            gap: 86px;
            align-items: center;
        }

        .heritage-visual {
            position: relative;
            aspect-ratio: 4 / 5;
            border-radius: 18px;
            background:
                radial-gradient(circle at 50% 40%, rgba(227,200,120,0.16), transparent 62%),
                linear-gradient(150deg, var(--maroon-800), var(--maroon-900));
            border: 1px solid rgba(227,200,120,0.3);
            box-shadow: 0 28px 60px rgba(58,12,24,0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .heritage-visual::before {
            content: '';
            position: absolute;
            inset: 18px;
            border: 1px solid rgba(227,200,120,0.45);
            border-radius: 12px;
            pointer-events: none;
        }

        .heritage-corner {
            position: absolute;
            width: 15px;
            height: 15px;
            border: 1px solid var(--gold-300);
            opacity: 0.9;
        }

        .heritage-corner.tl { top: 34px; left: 34px; border-right: none; border-bottom: none; }
        .heritage-corner.br { bottom: 34px; right: 34px; border-left: none; border-top: none; }

        .heritage-photo {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
        }

        .heritage-kicker {
            text-align: center;
            margin-bottom: 22px;
        }

        .heritage-lotus {
            display: block;
            width: 34px;
            height: 24px;
            margin: 0 auto 12px;
            color: var(--gold-500);
        }

        .heritage-eyebrow-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
        }

        .heritage-eyebrow-row .heritage-line {
            flex: 0 0 46px;
            height: 1px;
            background: var(--gold-500);
        }

        .heritage-copy .heritage-eyebrow-row .eyebrow {
            margin-bottom: 0;
            white-space: nowrap;
        }

        .heritage-copy h2 {
            font-size: 44px;
            letter-spacing: -0.3px;
            color: var(--maroon-800);
            margin-bottom: 22px;
        }

        .heritage-copy p {
            color: var(--ink-600);
            font-size: 16.5px;
            line-height: 1.8;
            max-width: 540px;
            margin-bottom: 28px;
        }

        .heritage-copy .btn-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--maroon-800);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 0.4px;
            border-bottom: 1px solid var(--gold-500);
            padding-bottom: 3px;
        }

        .heritage-copy .btn-link:hover { color: var(--gold-600); }

        .heritage-pillars {
            display: flex;
            gap: 36px;
            margin-top: 40px;
            padding-top: 36px;
            border-top: 1px solid var(--hairline);
            flex-wrap: wrap;
        }

        .heritage-pillar {
            display: flex;
            gap: 14px;
            align-items: flex-start;
            max-width: 220px;
        }

        .pillar-icon {
            position: relative;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            border: 1px solid var(--gold-500);
            background: rgba(169,128,46,0.05);
            color: var(--gold-600);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .pillar-icon svg { width: 19px; height: 19px; }

        .heritage-pillar h3 {
            font-size: 14.5px;
            color: var(--maroon-800);
            margin-bottom: 4px;
        }

        .heritage-pillar p {
            margin: 0;
            font-size: 13px;
            color: var(--ink-600);
        }

        /* ===================== MOBILE APP PROMOTION ===================== */
        .mobileapp-grid {
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 86px;
            align-items: center;
        }

        .mobileapp-copy h2 {
            font-size: 42px;
            letter-spacing: -0.3px;
            color: #fff;
            margin-bottom: 20px;
        }

        .mobileapp-copy p {
            color: var(--on-dark-muted);
            font-size: 16.5px;
            line-height: 1.8;
            margin-bottom: 34px;
            max-width: 500px;
        }

        .mobileapp-features {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin-bottom: 38px;
            padding-bottom: 36px;
            border-bottom: 1px solid rgba(227,200,120,0.2);
        }

        .mobileapp-feature {
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }

        .mobileapp-feature-icon {
            position: relative;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            border: 1px solid var(--gold-500);
            background: rgba(227,200,120,0.08);
            color: var(--gold-300);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .mobileapp-feature-icon svg { width: 19px; height: 19px; }

        .mobileapp-feature h3 {
            font-size: 15px;
            color: #fff;
            margin-bottom: 4px;
        }

        .mobileapp-feature p {
            margin: 0;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--on-dark-muted);
        }

        .mobileapp-badge {
            display: inline-flex;
            transition: opacity 0.2s ease;
        }

        .mobileapp-badge svg { height: 48px; width: auto; }

        .mobileapp-badge:hover { opacity: 0.85; }

        .mobileapp-badge-disabled {
            filter: grayscale(1);
            opacity: 0.55;
            cursor: not-allowed;
            pointer-events: none;
        }

        .mobileapp-visual {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .mobileapp-photo {
            width: 100%;
            max-width: 320px;
            height: auto;
            display: block;
            filter: drop-shadow(0 36px 54px rgba(0,0,0,0.45));
        }

        .mobileapp-visual-note {
            display: block;
            margin-top: 20px;
            font-size: 12.5px;
            font-style: italic;
            color: var(--on-dark-muted);
            max-width: 280px;
        }

        /* ===================== APP PROMO ===================== */
        .app-promo {
            text-align: center;
        }

        .app-promo h2 {
            color: #fff;
            font-size: 30px;
            margin-bottom: 14px;
        }

        .app-promo p {
            color: var(--on-dark-muted);
            max-width: 520px;
            margin: 0 auto 30px;
        }

        .app-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .app-buttons a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--gold-300);
            color: #fff;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
        }

        .app-buttons a:hover { background: rgba(255,255,255,0.08); }

        /* ===================== CONTACT ===================== */
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
        }

        .contact-item {
            background: var(--cream-white);
            border: 1px solid var(--hairline);
            border-radius: 10px;
            padding: 28px;
            text-align: center;
        }

        .contact-item h3 {
            font-size: 15px;
            color: var(--gold-600);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .contact-item p { margin: 4px 0; }

        .contact-item a {
            text-decoration: none;
            color: var(--maroon-800);
            font-weight: 500;
        }

        .contact-item a:hover { color: var(--gold-600); }

        /* ===================== FOOTER ===================== */
        footer {
            position: relative;
            background: var(--maroon-900);
            color: var(--on-dark-muted);
            padding: 84px 0 28px;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--gold-300), var(--gold-600), var(--gold-300));
        }

        .footer-top {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr 1fr;
            gap: 40px;
            padding-bottom: 44px;
            border-bottom: 1px solid rgba(227,200,120,0.2);
        }

        .footer-brand .brand-mark { margin-bottom: 16px; }

        .footer-brand .brand-mark img { width: 42px; height: 42px; border-radius: 50%; }

        .footer-brand .brand-name { color: #fff; font-size: 21px; display: block; margin-bottom: 12px; }

        .footer-brand p {
            margin: 0 0 22px;
            font-size: 14px;
            line-height: 1.75;
            color: var(--on-dark-muted);
            max-width: 300px;
        }

        .footer-social {
            display: flex;
            gap: 12px;
            margin-bottom: 26px;
        }

        .footer-social a {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid rgba(227,200,120,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: var(--on-dark-muted);
        }

        .footer-social a svg { width: 16px; height: 16px; }

        .footer-social a:hover { color: var(--gold-300); border-color: var(--gold-300); }

        .footer-badge {
            display: inline-flex;
        }

        .footer-badge svg { height: 36px; width: auto; }

        .footer-col h4 {
            color: #fff;
            font-size: 13px;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            margin: 0 0 22px;
        }

        .footer-col a,
        .footer-col p {
            display: block;
            text-decoration: none;
            color: var(--on-dark-muted);
            font-size: 14px;
            margin: 0 0 13px;
        }

        .footer-col a:hover { color: var(--gold-300); }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            padding-top: 24px;
            font-size: 13px;
        }

        /* ===================== RESPONSIVE ===================== */
        @media (max-width: 960px) {
            .hero-slider { min-height: 560px; }
            .hero-slide::after {
                background: linear-gradient(180deg,
                    rgba(58, 12, 24, 0.12) 0%,
                    rgba(42, 9, 18, 0.55) 55%,
                    rgba(42, 9, 18, 0.9) 100%);
            }
            .hero-slide .container { align-items: flex-end; }
            .hero-slide-copy { max-width: none; padding: 0 0 56px; text-align: center; margin: 0 auto; }
            .hero-slide-copy p { margin-left: auto; margin-right: auto; }
            .hero-slide-copy .btn { justify-content: center; }
            .hero-arrow { width: 36px; height: 36px; font-size: 17px; }
            .hero-arrow.prev { left: 12px; }
            .hero-arrow.next { right: 12px; }
            .hero-trust { justify-content: center; }

            .heritage-grid { grid-template-columns: 1fr; }
            .heritage-visual { max-width: 420px; margin: 0 auto; }

            .mobileapp-grid { grid-template-columns: 1fr; text-align: center; }
            .mobileapp-visual { order: -1; margin-bottom: 16px; }
            .mobileapp-photo { max-width: 260px; }
            .mobileapp-copy p { margin-left: auto; margin-right: auto; }
            .mobileapp-feature { text-align: left; }

            .rate-bar-updated {
                border-left: none;
                padding-left: 0;
                flex-basis: 100%;
                text-align: center;
            }

            .benefits-strip { grid-template-columns: repeat(2, 1fr); row-gap: 36px; }
            .benefit-item:nth-child(2n+1) { border-left: none; }

            .footer-top { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 767px) {
            section { padding: 64px 0; }
            .hero-slider { min-height: 480px; }
            .hero-slide-copy h1 { font-size: 32px; }
            .hero-slide-copy p { font-size: 15px; }
            .section-head h2 { font-size: 28px; }
            .heritage-copy h2, .mobileapp-copy h2 { font-size: 28px; }
            .mobileapp-photo { max-width: 220px; }
            .mobileapp-badge svg { height: 42px; }

            .heritage-eyebrow-row { gap: 10px; }
            .heritage-eyebrow-row .heritage-line { flex-basis: 18px; }
            .heritage-copy .heritage-eyebrow-row .eyebrow { white-space: normal; font-size: 11px; letter-spacing: 1px; }

            .nav-toggle-label { display: block; }

            .header-main-inner { padding: 14px 24px; }
            .brand-name { font-size: 19px; }
            .header-utility-tagline { display: none; }

            .rate-bar-inner { padding: 7px 14px; column-gap: 0; }

            nav.main-nav {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--maroon-900);
                flex-direction: column;
                align-items: center;
                gap: 0;
                padding: 0 24px;
                max-height: 0;
                overflow: hidden;
                border-bottom: 1px solid rgba(227,200,120,0.25);
                transition: max-height 0.25s ease;
            }

            nav.main-nav a {
                padding: 14px 0;
                width: 100%;
                text-align: center;
                border-top: 1px solid rgba(227,200,120,0.18);
            }

            #nav-toggle:checked ~ nav.main-nav {
                max-height: 260px;
            }

            .benefits-strip { grid-template-columns: 1fr; }
            .benefit-item { border-left: none; }
            .footer-top { grid-template-columns: 1fr; }
        }

        /* Narrow phones: an equal 3-column grid guarantees no single rate
           item can ever overflow the viewport, regardless of digit count —
           unlike flex-wrap, which can pack two borderline items onto one
           line and clip the second instead of wrapping it. */
        @media (max-width: 600px) {
            .rate-bar-inner { padding: 7px 10px; }
            .rate-bar-items {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                width: 100%;
                gap: 2px;
            }
            .rate-bar-item {
                flex-direction: column;
                align-items: center;
                gap: 2px;
                padding: 0 4px;
                border-left: 1px solid rgba(227, 200, 120, 0.25);
                white-space: normal;
                text-align: center;
            }
            .rate-bar-item:first-child { border-left: none; }
            .rate-bar-label { font-size: 9px; }
            .rate-bar-value { font-size: 12px; }
        }
    </style>
</head>
<body>

<header>
    <div class="header-utility">
        <div class="header-utility-inner">
            <span class="header-utility-tagline">Pure Gold &middot; Trusted Savings</span>
            <div class="header-utility-contact">
                @if($siteSettings->primary_mobile)
                    <a href="tel:{{ $siteSettings->primary_mobile }}">{{ $siteSettings->primary_mobile }}</a>
                @endif
                @if($siteSettings->whatsapp_link)
                    <a href="{{ $siteSettings->whatsapp_link }}" target="_blank" rel="noopener">WhatsApp Us</a>
                @endif
            </div>
        </div>
    </div>

    <div class="header-main-inner">
        <a href="{{ url('/') }}" class="brand">
            <span class="brand-mark">
                <img src="{{ asset($siteSettings->logo_image ?: 'images/logo.png') }}" alt="{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}">
            </span>
            <span class="brand-name">{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}</span>
        </a>

        <input type="checkbox" id="nav-toggle">

        <nav class="main-nav">
            <a href="#about">About</a>
            <a href="#collections">Our Offerings</a>
            <a href="{{ route('gold-rate') }}">Gold Rate</a>
            <a href="#plans">Savings Plans</a>
            @if($siteSettings->primary_mobile || $siteSettings->email || $siteSettings->office_address)
                <a href="#contact">Contact</a>
            @endif
        </nav>

        <label for="nav-toggle" class="nav-toggle-label"><span></span></label>
    </div>

    <div class="rate-bar" id="rate-bar">
        <div class="rate-bar-inner">
            <div class="rate-bar-items">
                <div class="rate-bar-item">
                    <span class="rate-bar-label">Gold 22K (1g)</span>
                    <span class="rate-bar-value">
                        @if($siteSettings->gold_rate_22k)
                            &#8377;{{ number_format($siteSettings->gold_rate_22k, 2) }}
                        @else
                            &mdash;
                        @endif
                    </span>
                </div>
                <div class="rate-bar-item">
                    <span class="rate-bar-label">Gold 24K (1g)</span>
                    <span class="rate-bar-value">
                        @if($siteSettings->gold_rate_24k)
                            &#8377;{{ number_format($siteSettings->gold_rate_24k, 2) }}
                        @else
                            &mdash;
                        @endif
                    </span>
                </div>
                <div class="rate-bar-item">
                    <span class="rate-bar-label">Silver (1g)</span>
                    <span class="rate-bar-value">
                        @if($siteSettings->silver_rate)
                            &#8377;{{ number_format($siteSettings->silver_rate, 2) }}
                        @else
                            &mdash;
                        @endif
                    </span>
                </div>
            </div>
            @php
                $rateTimestamps = array_filter([
                    $siteSettings->gold_rate_22k_updated_at,
                    $siteSettings->gold_rate_24k_updated_at,
                    $siteSettings->silver_rate_updated_at,
                ]);
                $latestRateUpdate = !empty($rateTimestamps) ? collect($rateTimestamps)->sort()->last() : null;
            @endphp
            @if($latestRateUpdate)
                <div class="rate-bar-updated">Last Updated: {{ $latestRateUpdate->format('d-M-Y h:i A') }}</div>
            @endif
        </div>
    </div>
</header>

<section class="hero-slider" id="heroSlider" aria-label="Featured jewellery and gold savings plans">
    <div class="hero-slide is-active">
        <picture>
            <source srcset="{{ asset('images/hero/slide-1.webp') }}" type="image/webp">
            <img src="{{ asset('images/hero/slide-1.jpg') }}" alt="Traditional gold necklace set with Lakshmi pendant, jhumka earrings and bangle presented on maroon velvet">
        </picture>
        <div class="container">
            <div class="hero-slide-copy">
                <h1>Your Dreams Deserve Gold</h1>
                <p>Discover the beauty of traditional gold.</p>
                <a href="#plans" class="btn btn-primary">Explore Savings Plans <span class="arrow">&rarr;</span></a>
            </div>
        </div>
    </div>
    <div class="hero-slide">
        <picture>
            <source srcset="{{ asset('images/hero/slide-2.webp') }}" type="image/webp">
            <img src="{{ asset('images/hero/slide-2.jpg') }}" alt="Gold bangles, necklace with Lakshmi pendant and jhumka earrings on ivory silk with jasmine flowers">
        </picture>
        <div class="container">
            <div class="hero-slide-copy">
                <h1>Celebrate Every Golden Moment</h1>
                <p>A beautiful journey towards your gold dreams.</p>
                <a href="#plans" class="btn btn-primary">Discover Our Plans <span class="arrow">&rarr;</span></a>
            </div>
        </div>
    </div>
    <div class="hero-slide">
        <picture>
            <source srcset="{{ asset('images/hero/slide-3.webp') }}" type="image/webp">
            <img src="{{ asset('images/hero/slide-3.jpg') }}" alt="Gold necklace and jewellery displayed on maroon silk with traditional brass lamp glow">
        </picture>
        <div class="container">
            <div class="hero-slide-copy">
                <h1>Tradition That Lasts Forever</h1>
                <p>Save today. Cherish gold tomorrow.</p>
                <a href="#plans" class="btn btn-primary">View Savings Plans <span class="arrow">&rarr;</span></a>
            </div>
        </div>
    </div>

    <button type="button" class="hero-arrow prev" id="heroPrev" aria-label="Previous slide">&#8249;</button>
    <button type="button" class="hero-arrow next" id="heroNext" aria-label="Next slide">&#8250;</button>

    <div class="hero-dots" id="heroDots">
        <button type="button" class="hero-dot is-active" data-slide="0" aria-label="Show slide 1"></button>
        <button type="button" class="hero-dot" data-slide="1" aria-label="Show slide 2"></button>
        <button type="button" class="hero-dot" data-slide="2" aria-label="Show slide 3"></button>
    </div>
</section>

<div class="hero-trust-bar">
    <div class="container">
        <div class="hero-trust">
            <div class="hero-trust-item"><span class="glyph">&#10003;</span> Transparent Pricing</div>
            <div class="hero-trust-item"><span class="glyph">&#9679;</span> Flexible Plans</div>
            <div class="hero-trust-item"><span class="glyph">&#9733;</span> Trusted Locally</div>
            <div class="hero-trust-item"><span class="glyph">&#9906;</span> Secure &amp; Insured</div>
        </div>
    </div>
</div>

<section id="collections" class="alt">
    <div class="container collections-wrap">
        <div class="section-head">
            <span class="eyebrow">What We Offer</span>
            <h2>Explore Our Gold Savings</h2>
            <p>Modern gold savings, timeless trust.</p>
        </div>

        <div class="collections-grid">
            <div class="collection-item">
                <div class="collection-circle"><span class="karat">22K</span></div>
                <h3>22K Gold</h3>
                <p>Daily rate updated by our team.</p>
                <a href="{{ route('gold-rate') }}">View Rate &rarr;</a>
            </div>
            <div class="collection-item">
                <div class="collection-circle"><span class="karat">24K</span></div>
                <h3>24K Gold</h3>
                <p>Pure gold rate, transparently shown.</p>
                <a href="{{ route('gold-rate') }}">View Rate &rarr;</a>
            </div>
            <div class="collection-item">
                <div class="collection-circle"><span class="glyph">&#8635;</span></div>
                <h3>Daily Savings</h3>
                <p>Save in small amounts, every day.</p>
                <a href="#plans">See Plans &rarr;</a>
            </div>
            <div class="collection-item">
                <div class="collection-circle"><span class="glyph">&#10003;</span></div>
                <h3>Secure Savings</h3>
                <p>Every plan managed safely in-app.</p>
                <a href="#plans">See Plans &rarr;</a>
            </div>
            <div class="collection-item">
                <div class="collection-circle"><span class="glyph">&#9742;</span></div>
                <h3>Trusted Service</h3>
                <p>Our team is here for every question.</p>
                @if($siteSettings->primary_mobile || $siteSettings->email || $siteSettings->office_address)
                    <a href="#contact">Get in Touch &rarr;</a>
                @endif
            </div>
        </div>
    </div>
</section>

<section id="plans">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Gold Savings</span>
            <h2>Our Savings Plans</h2>
            <p>Explore the plans below, then join and manage your savings through our mobile app.</p>
        </div>

        @if($plans->isNotEmpty())
            <div class="plans-grid">
                @foreach($plans as $plan)
                    <div class="plan-card">
                        <div class="plan-logo">
                            <img src="{{ asset($siteSettings->logo_image ?: 'images/logo.png') }}" alt="{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}">
                        </div>

                        <h3>{{ $plan->plan_name }}</h3>

                        <div class="plan-card-top">
                            <span class="plan-badge">{{ $plan->saving_frequency }} Savings</span>
                            @if($plan->output_type)
                                <span class="plan-chip">{{ $plan->output_type }} Payout</span>
                            @endif
                        </div>

                        <p class="plan-desc">A {{ strtolower($plan->saving_frequency) }} savings plan with {{ $plan->output_type ? strtolower($plan->output_type) . ' payout' : 'flexible payout' }}.</p>

                        <div class="plan-amount">
                            @if($plan->scheme_type === 'Exchange')
                                <span class="plan-amount-label">Gold Weight Range</span>
                                <span class="plan-amount-value">{{ number_format($plan->min_gold ?? 0, 2) }}g &ndash; {{ number_format($plan->max_gold ?? 0, 2) }}g</span>
                            @else
                                <span class="plan-amount-label">Savings Range</span>
                                <span class="plan-amount-value">&#8377;{{ number_format($plan->min_amount ?? 0, 0) }} &ndash; &#8377;{{ number_format($plan->max_amount ?? 0, 0) }}</span>
                            @endif
                        </div>

                        <details class="plan-readmore">
                            <summary>Read More</summary>
                            <div class="plan-details">
                                <div class="plan-detail">
                                    <span>Tenure</span>
                                    <span>{{ $plan->plan_tenure_unit === 'Unlimited' ? 'Unlimited' : $plan->plan_tenure . ' ' . $plan->plan_tenure_unit }}</span>
                                </div>
                                @if($plan->bonus_applicable === 'Yes')
                                    <div class="plan-detail">
                                        <span>Bonus</span>
                                        <span>{{ $plan->bonus_type }}</span>
                                    </div>
                                @endif
                                @if(!empty($plan->lock_in_period))
                                    <div class="plan-detail">
                                        <span>Lock-in Period</span>
                                        <span>{{ $plan->lock_in_period }} Month{{ $plan->lock_in_period > 1 ? 's' : '' }}</span>
                                    </div>
                                @endif
                                @if($plan->early_exit_allowed === 'Yes')
                                    <div class="plan-detail">
                                        <span>Early Exit</span>
                                        <span>Allowed</span>
                                    </div>
                                @endif
                            </div>
                        </details>

                        @if($siteSettings->playstore_url)
                            <a href="{{ $siteSettings->playstore_url }}" target="_blank" rel="noopener" class="plan-playstore-badge" aria-label="Get {{ $plan->plan_name }} on Google Play">
                                <svg viewBox="0 0 170 50" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">
                                    <rect width="170" height="50" rx="7" fill="#000000"/>
                                    <g transform="translate(14, 13)">
                                        <path d="M0 0 L12 12 L0 12 Z" fill="#00C2FF"/>
                                        <path d="M0 12 L12 12 L0 24 Z" fill="#00E676"/>
                                        <path d="M12 9 L18 12 L12 12 Z" fill="#FFC400"/>
                                        <path d="M12 12 L18 12 L12 15 Z" fill="#FF3D57"/>
                                    </g>
                                    <text x="42" y="21" fill="#ffffff" font-family="Arial, Helvetica, sans-serif" font-size="8" letter-spacing="0.6">GET IT ON</text>
                                    <text x="42" y="38" fill="#ffffff" font-family="Georgia, 'Times New Roman', serif" font-size="16" font-weight="500">Google Play</text>
                                </svg>
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="plans-empty">Our savings plans will be listed here shortly. Please check back soon.</p>
        @endif
    </div>
</section>

<section class="on-dark">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Why Sindhu Jewellery</span>
            <h2>Service Benefits</h2>
            <div class="divider"><span></span></div>
        </div>
        <div class="benefits-strip">
            <div class="benefit-item">
                <span class="benefit-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.7-3.1 8.3-7 9.3-3.9-1-7-4.6-7-9.3V6l7-3z"/><path d="M9 12.2l2 2 4-4.4"/></svg>
                </span>
                <h3>Trusted Local Brand</h3>
                <p>A name the community has relied on for genuine gold savings.</p>
            </div>
            <div class="benefit-item">
                <span class="benefit-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12.6L12.6 20 3 10.4V3h7.4L20 12.6z"/><circle cx="7.3" cy="7.3" r="1.4"/></svg>
                </span>
                <h3>Transparent Gold &amp; Silver Rates</h3>
                <p>22K, 24K and Silver rates, entered and verified by our own team daily.</p>
            </div>
            <div class="benefit-item">
                <span class="benefit-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="2.2" width="11" height="19.6" rx="2.4"/><line x1="10" y1="19" x2="14" y2="19"/><rect x="8.7" y="10.6" width="6.6" height="5.4" rx="1"/><path d="M10 10.6V9a2 2 0 1 1 4 0v1.6"/></svg>
                </span>
                <h3>Secure Mobile Experience</h3>
                <p>Join plans and make payments safely through our app.</p>
            </div>
            <div class="benefit-item">
                <span class="benefit-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4.3 13v-1.6a7.7 7.7 0 0 1 15.4 0V13"/><rect x="3" y="13" width="4" height="6.2" rx="1.4"/><rect x="17" y="13" width="4" height="6.2" rx="1.4"/><path d="M19 19.2v.9a3 3 0 0 1-3 3h-2"/></svg>
                </span>
                <h3>Always Reachable</h3>
                <p>Reach us directly with any question about your plan.</p>
            </div>
        </div>
    </div>
</section>

<section id="about" class="alt">
    <div class="container">
        <div class="heritage-grid">
            <div class="heritage-visual">
                <span class="heritage-corner tl" aria-hidden="true"></span>
                <span class="heritage-corner br" aria-hidden="true"></span>
                <img
                    src="{{ asset('images/heritage/kalash-gold-savings.png') }}"
                    alt="Traditional gold kalash overflowing with gold coins, ascending coin stacks and an upward growth arrow"
                    class="heritage-photo"
                    loading="lazy"
                >
            </div>
            <div class="heritage-copy">
                <div class="heritage-kicker">
                    <svg class="heritage-lotus" viewBox="0 0 48 32" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                        <path d="M24 30 C24 18 18 10 10 6 C14 16 18 24 24 30 Z"/>
                        <path d="M24 30 C24 18 30 10 38 6 C34 16 30 24 24 30 Z"/>
                        <path d="M24 30 C24 14 20 4 14 0 C18 12 20 22 24 30 Z"/>
                        <path d="M24 30 C24 14 28 4 34 0 C30 12 28 22 24 30 Z"/>
                        <path d="M24 30 C24 10 24 2 24 0 C24 10 24 20 24 30 Z"/>
                    </svg>
                    <div class="heritage-eyebrow-row">
                        <span class="heritage-line"></span>
                        <span class="eyebrow">Gold Savings for a Brighter Tomorrow</span>
                        <span class="heritage-line"></span>
                    </div>
                </div>
                <h2>A Smarter Way to Save in Gold.</h2>
                <p>
                    {{ $siteSettings->company_description
                        ?? 'A trusted name in gold savings, helping families save toward gold in small, regular amounts. Every rate we display is entered and verified by our own team — never an external estimate — so what you see is what you can rely on.' }}
                </p>
                @if($siteSettings->primary_mobile || $siteSettings->email || $siteSettings->office_address)
                    <a href="#contact" class="btn-link">Connect With Us &rarr;</a>
                @endif

                <div class="heritage-pillars">
                    <div class="heritage-pillar">
                        <span class="pillar-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.3l2.3 2.3 4.7-5"/></svg>
                        </span>
                        <div>
                            <h3>Transparent Pricing</h3>
                            <p>Never an automated external feed.</p>
                        </div>
                    </div>
                    <div class="heritage-pillar">
                        <span class="pillar-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="16" rx="2"/><line x1="3.5" y1="9.5" x2="20.5" y2="9.5"/><line x1="8" y1="2.5" x2="8" y2="6.5"/><line x1="16" y1="2.5" x2="16" y2="6.5"/></svg>
                        </span>
                        <div>
                            <h3>Flexible Plans</h3>
                            <p>Daily, weekly or monthly savings.</p>
                        </div>
                    </div>
                    <div class="heritage-pillar">
                        <span class="pillar-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2.5" width="10" height="19" rx="2.2"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                        </span>
                        <div>
                            <h3>Managed in the App</h3>
                            <p>Every plan tracked safely from your phone.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="gift" class="on-dark">
    <div class="container">
        <div class="mobileapp-grid">
            <div class="mobileapp-copy">
                <span class="eyebrow">Your Gold Savings, In Your Hands</span>
                <h2>Manage Your Gold Savings Anytime, Anywhere.</h2>
                <p>Track your savings, explore plans and stay on top of today's gold and silver rates — all from one secure, easy-to-use mobile app built around your gold savings journey.</p>
                <div class="mobileapp-features">
                    <div class="mobileapp-feature">
                        <span class="mobileapp-feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2.5" width="14" height="19" rx="2"/><line x1="8.5" y1="8.3" x2="15.5" y2="8.3"/><line x1="8.5" y1="12" x2="15.5" y2="12"/><line x1="8.5" y1="15.7" x2="13" y2="15.7"/></svg>
                        </span>
                        <div>
                            <h3>Explore Gold Savings Plans</h3>
                            <p>Browse every plan and choose the one that fits your goals.</p>
                        </div>
                    </div>
                    <div class="mobileapp-feature">
                        <span class="mobileapp-feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="20" x2="20" y2="20"/><rect x="6" y="13.5" width="3.2" height="6.5" rx="0.8"/><rect x="10.4" y="9.5" width="3.2" height="10.5" rx="0.8"/><rect x="14.8" y="5.5" width="3.2" height="14.5" rx="0.8"/></svg>
                        </span>
                        <div>
                            <h3>Check Live Gold &amp; Silver Rates</h3>
                            <p>22K, 24K and Silver rates updated and available at a glance.</p>
                        </div>
                    </div>
                    <div class="mobileapp-feature">
                        <span class="mobileapp-feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2.2" width="10" height="19.6" rx="2.2"/><path d="M9.3 11.6l1.9 1.9 3.6-3.9"/></svg>
                        </span>
                        <div>
                            <h3>Manage Your Savings Easily</h3>
                            <p>Make payments and follow your progress, right from your phone.</p>
                        </div>
                    </div>
                </div>
                @if($siteSettings->playstore_url)
                    <a href="{{ $siteSettings->playstore_url }}" target="_blank" rel="noopener" class="mobileapp-badge" aria-label="Get the {{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }} app on Google Play">
                        <svg viewBox="0 0 170 50" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">
                            <rect width="170" height="50" rx="7" fill="#000000"/>
                            <g transform="translate(14, 13)">
                                <path d="M0 0 L12 12 L0 12 Z" fill="#00C2FF"/>
                                <path d="M0 12 L12 12 L0 24 Z" fill="#00E676"/>
                                <path d="M12 9 L18 12 L12 12 Z" fill="#FFC400"/>
                                <path d="M12 12 L18 12 L12 15 Z" fill="#FF3D57"/>
                            </g>
                            <text x="42" y="21" fill="#ffffff" font-family="Arial, Helvetica, sans-serif" font-size="8" letter-spacing="0.6">GET IT ON</text>
                            <text x="42" y="38" fill="#ffffff" font-family="Georgia, 'Times New Roman', serif" font-size="16" font-weight="500">Google Play</text>
                        </svg>
                    </a>
                @else
                    <span class="mobileapp-badge mobileapp-badge-disabled" aria-disabled="true" title="Coming soon to Google Play">
                        <svg viewBox="0 0 170 50" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">
                            <rect width="170" height="50" rx="7" fill="#5c5c5c"/>
                            <g transform="translate(14, 13)">
                                <path d="M0 0 L12 12 L0 12 Z" fill="#9a9a9a"/>
                                <path d="M0 12 L12 12 L0 24 Z" fill="#9a9a9a"/>
                                <path d="M12 9 L18 12 L12 12 Z" fill="#9a9a9a"/>
                                <path d="M12 12 L18 12 L12 15 Z" fill="#9a9a9a"/>
                            </g>
                            <text x="42" y="21" fill="#d8d8d8" font-family="Arial, Helvetica, sans-serif" font-size="8" letter-spacing="0.6">COMING SOON</text>
                            <text x="42" y="38" fill="#d8d8d8" font-family="Georgia, 'Times New Roman', serif" font-size="16" font-weight="500">Google Play</text>
                        </svg>
                    </span>
                @endif
            </div>
            <div class="mobileapp-visual">
                <img src="{{ asset('images/app/phone-mockup.png') }}" alt="Preview of the {{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }} mobile app showing live gold and silver rates and a savings plans list — temporary placeholder screen" class="mobileapp-photo" loading="lazy">
                <span class="mobileapp-visual-note">We will replace the screen with actual application screenshots when the mobile app is ready.</span>
            </div>
        </div>
    </div>
</section>

@if($siteSettings->playstore_url)
<section id="app" class="on-dark app-promo">
    <div class="container">
        <h2>Manage Your Gold Savings On the Go</h2>
        <p>Join plans, track your savings and view live updates from our Android app.</p>
        <div class="app-buttons">
            <a href="{{ $siteSettings->playstore_url }}" target="_blank" rel="noopener">Get it on Google Play</a>
        </div>
    </div>
</section>
@endif

@if($siteSettings->primary_mobile || $siteSettings->email || $siteSettings->office_address)
<section id="contact" class="alt">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Get in Touch</span>
            <h2>Contact Us</h2>
        </div>
        <div class="contact-grid">
            @if($siteSettings->primary_mobile)
                <div class="contact-item">
                    <h3>Call Us</h3>
                    <p><a href="tel:{{ $siteSettings->primary_mobile }}">{{ $siteSettings->primary_mobile }}</a></p>
                    @if($siteSettings->secondary_mobile)
                        <p><a href="tel:{{ $siteSettings->secondary_mobile }}">{{ $siteSettings->secondary_mobile }}</a></p>
                    @endif
                </div>
            @endif

            @if($siteSettings->email)
                <div class="contact-item">
                    <h3>Email Us</h3>
                    <p><a href="mailto:{{ $siteSettings->email }}">{{ $siteSettings->email }}</a></p>
                </div>
            @endif

            @if($siteSettings->office_address)
                <div class="contact-item">
                    <h3>Visit Us</h3>
                    <p>{{ $siteSettings->office_address }}</p>
                    @if($siteSettings->maps_url)
                        <p><a href="{{ $siteSettings->maps_url }}" target="_blank" rel="noopener">View on Google Maps</a></p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
@endif

<footer>
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand">
                <span class="brand-mark">
                    <img src="{{ asset($siteSettings->logo_image ?: 'images/logo.png') }}" alt="{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}">
                </span>
                <span class="brand-name">{{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}</span>
                @if($siteSettings->footer_description)
                    <p>{{ $siteSettings->footer_description }}</p>
                @endif
                @if($siteSettings->facebook_url || $siteSettings->instagram_url || $siteSettings->youtube_url || $siteSettings->linkedin_url)
                    <div class="footer-social">
                        @if($siteSettings->facebook_url)
                            <a href="{{ $siteSettings->facebook_url }}" target="_blank" rel="noopener" aria-label="Facebook">
                                <svg viewBox="0 0 24 24"><path fill="currentColor" d="M13.5 21v-7.2h2.4l.4-2.8h-2.8V9.2c0-.8.2-1.3 1.4-1.3h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.1H8v2.8h2.5V21h3z"/></svg>
                            </a>
                        @endif
                        @if($siteSettings->instagram_url)
                            <a href="{{ $siteSettings->instagram_url }}" target="_blank" rel="noopener" aria-label="Instagram">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17" cy="7" r="1" fill="currentColor" stroke="none"/></svg>
                            </a>
                        @endif
                        @if($siteSettings->youtube_url)
                            <a href="{{ $siteSettings->youtube_url }}" target="_blank" rel="noopener" aria-label="YouTube">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2.5" y="6" width="19" height="12" rx="4"/><path fill="currentColor" stroke="none" d="M10.5 9.5l5 2.5-5 2.5z"/></svg>
                            </a>
                        @endif
                        @if($siteSettings->linkedin_url)
                            <a href="{{ $siteSettings->linkedin_url }}" target="_blank" rel="noopener" aria-label="LinkedIn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.5" y="3.5" width="17" height="17" rx="2.5"/><circle cx="7.3" cy="8.2" r="1.1" fill="currentColor" stroke="none"/><line x1="7.3" y1="10.8" x2="7.3" y2="16.5"/><path d="M11 16.5v-4a2 2 0 0 1 4 0v4"/><line x1="11" y1="10.8" x2="11" y2="16.5"/></svg>
                            </a>
                        @endif
                    </div>
                @endif
                @if($siteSettings->playstore_url)
                    <a href="{{ $siteSettings->playstore_url }}" target="_blank" rel="noopener" class="footer-badge" aria-label="Get it on Google Play">
                        <svg viewBox="0 0 170 50" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">
                            <rect width="170" height="50" rx="7" fill="#000000"/>
                            <g transform="translate(14, 13)">
                                <path d="M0 0 L12 12 L0 12 Z" fill="#00C2FF"/>
                                <path d="M0 12 L12 12 L0 24 Z" fill="#00E676"/>
                                <path d="M12 9 L18 12 L12 12 Z" fill="#FFC400"/>
                                <path d="M12 12 L18 12 L12 15 Z" fill="#FF3D57"/>
                            </g>
                            <text x="42" y="21" fill="#ffffff" font-family="Arial, Helvetica, sans-serif" font-size="8" letter-spacing="0.6">GET IT ON</text>
                            <text x="42" y="38" fill="#ffffff" font-family="Georgia, 'Times New Roman', serif" font-size="16" font-weight="500">Google Play</text>
                        </svg>
                    </a>
                @endif
            </div>

            <div class="footer-col">
                <h4>Quick Links</h4>
                <a href="#about">About Us</a>
                <a href="#collections">Our Offerings</a>
                <a href="{{ route('gold-rate') }}">Gold Rate</a>
            </div>

            @if($plans->count())
                <div class="footer-col">
                    <h4>Gold Savings Plans</h4>
                    @foreach($plans as $plan)
                        <a href="#plans">{{ $plan->plan_name }}</a>
                    @endforeach
                </div>
            @endif

            @if($siteSettings->primary_mobile || $siteSettings->whatsapp_link || $siteSettings->email || $siteSettings->office_address)
                <div class="footer-col">
                    <h4>Customer Support</h4>
                    @if($siteSettings->primary_mobile)
                        <a href="tel:{{ $siteSettings->primary_mobile }}">{{ $siteSettings->primary_mobile }}</a>
                    @endif
                    @if($siteSettings->whatsapp_link)
                        <a href="{{ $siteSettings->whatsapp_link }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
                    @endif
                    @if($siteSettings->email)
                        <a href="mailto:{{ $siteSettings->email }}">{{ $siteSettings->email }}</a>
                    @endif
                    @if($siteSettings->office_address)
                        <p>{{ $siteSettings->office_address }}</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $siteSettings->company_name ?? 'Sri Sindhu Nagaimaligai' }}. All Rights Reserved.</span>
        </div>
    </div>
</footer>

<script>
    (function () {
        var slider = document.getElementById('heroSlider');
        if (!slider) return;

        var slides = slider.querySelectorAll('.hero-slide');
        var dots = slider.querySelectorAll('.hero-dot');
        var prevBtn = document.getElementById('heroPrev');
        var nextBtn = document.getElementById('heroNext');
        var current = 0;
        var intervalId = null;
        var AUTOPLAY_MS = 5000;

        function goTo(index) {
            index = (index + slides.length) % slides.length;
            slides[current].classList.remove('is-active');
            dots[current].classList.remove('is-active');
            current = index;
            slides[current].classList.add('is-active');
            dots[current].classList.add('is-active');
        }

        function next() { goTo(current + 1); }
        function prev() { goTo(current - 1); }

        function start() {
            stop();
            intervalId = setInterval(next, AUTOPLAY_MS);
        }

        function stop() {
            if (intervalId) {
                clearInterval(intervalId);
                intervalId = null;
            }
        }

        nextBtn.addEventListener('click', function () { next(); start(); });
        prevBtn.addEventListener('click', function () { prev(); start(); });

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                goTo(parseInt(dot.getAttribute('data-slide'), 10));
                start();
            });
        });

        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', start);

        start();
    })();
</script>

</body>
</html>
