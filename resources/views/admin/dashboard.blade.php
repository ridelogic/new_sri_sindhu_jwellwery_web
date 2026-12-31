@extends('admin.layouts.master')

@section('content')
    <div class="dashboard">

        <div class="dashboard-header">
            <h3>Dashboard</h3>
        </div>

        {{-- SUCCESS MESSAGE --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- ERROR MESSAGE --}}
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- GOLD SELLING PRICE NOT CONFIGURED WARNING --}}
        {{-- Gold Selling Price now always mirrors Gold 22K from the Daily Rates page — no --}}
        {{-- separate configuration exists, so this only warns when even that rate is missing. --}}
        @if(!$siteinfo || !$siteinfo->effectiveGoldSellingPrice() || $siteinfo->effectiveGoldSellingPrice() <= 0)
            <div class="alert alert-warning" role="alert">
                <strong>Gold rate is not set.</strong>
                Cash payments and online (Razorpay) payments cannot credit gold until a Gold 22K rate
                is set on the <a href="{{ route('admin.rates') }}">Daily Rates page</a> — every such
                payment will be blocked rather than guessing a rate.
            </div>
        @else
            <div class="alert alert-info" role="alert">
                Gold Selling Price: <strong>₹{{ number_format($siteinfo->effectiveGoldSellingPrice(), 2) }}</strong>
                / Silver Selling Price: <strong>₹{{ number_format($siteinfo->effectiveSilverSellingPrice(), 2) }}</strong>
                — always linked to Gold 22K and Silver on the
                <a href="{{ route('admin.rates') }}">Daily Rates page</a>, no separate configuration needed.
            </div>
        @endif

        {{-- STATS --}}
        <div class="stats-grid six-stats">

            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fa fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $users_count }}</h3>
                    <p>Total Customers</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-coins"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $active_schemes_count }}</h3>
                    <p>Active Savings Plans</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-layer-group"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $active_enrollments_count }}</h3>
                    <p>Active Enrolled Customers</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fa fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3>&#8377;{{ number_format($total_payments_amount, 0) }}</h3>
                    <p>Total Payments Collected</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-hourglass-half"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $pending_cash_verification_count }}</h3>
                    <p>Pending Cash Verification</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-gem"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ number_format($gold_credited_grams, 3) }}g</h3>
                    <p>Gold Credited</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fa fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3>&#8377;{{ number_format($total_cash_collections, 0) }}</h3>
                    <p>Total Cash Collections</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-hourglass-half"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $pending_upi_payments_count }}</h3>
                    <p>Pending UPI Payments</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fa fa-qrcode"></i>
                </div>
                <div class="stat-info">
                    <h3>&#8377;{{ number_format($verified_upi_collections, 0) }}</h3>
                    <p>Verified UPI Collections</p>
                </div>
            </div>

        </div>

        <div class="stats-grid two-stats mt-3">

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-list"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $schemes_count }}</h3>
                    <p>Total Schemes</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $pending_exchange_count }}</h3>
                    <p>Pending Exchange Approvals</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-check"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $approved_exchange_count }}</h3>
                    <p>Approved Exchanges</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-xmark"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $rejected_exchange_count }}</h3>
                    <p>Rejected Exchanges</p>
                </div>
            </div>

        </div>

        {{-- QUICK RATES GLANCE --}}
        <div class="card mt-4 shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">Today's Rates (Website)</h5>
            </div>
            <div class="card-body">
                @if($siteinfo && $siteinfo->gold_rate_22k)
                    <p class="mb-1"><strong>Gold 22K:</strong> &#8377;{{ number_format($siteinfo->gold_rate_22k, 2) }} / gram</p>
                    <p class="text-muted small mb-2">
                        {{ $siteinfo->gold_rate_22k_updated_at ? 'Updated ' . $siteinfo->gold_rate_22k_updated_at->format('d-M-Y h:i A') : 'Not updated yet' }}
                    </p>
                @else
                    <p class="text-muted mb-2">Gold 22K rate not entered yet.</p>
                @endif

                @if($siteinfo && $siteinfo->gold_rate_24k)
                    <p class="mb-1"><strong>Gold 24K:</strong> &#8377;{{ number_format($siteinfo->gold_rate_24k, 2) }} / gram</p>
                    <p class="text-muted small mb-2">
                        {{ $siteinfo->gold_rate_24k_updated_at ? 'Updated ' . $siteinfo->gold_rate_24k_updated_at->format('d-M-Y h:i A') : 'Not updated yet' }}
                    </p>
                @else
                    <p class="text-muted mb-2">Gold 24K rate not entered yet.</p>
                @endif

                @if($siteinfo && $siteinfo->silver_rate)
                    <p class="mb-1"><strong>Silver:</strong> &#8377;{{ number_format($siteinfo->silver_rate, 2) }} / gram</p>
                    <p class="text-muted small mb-0">
                        {{ $siteinfo->silver_rate_updated_at ? 'Updated ' . $siteinfo->silver_rate_updated_at->format('d-M-Y h:i A') : 'Not updated yet' }}
                    </p>
                @else
                    <p class="text-muted mb-0">Silver rate not entered yet.</p>
                @endif

                @if(session('admin.role') === 'super_admin')
                    <a href="{{ route('admin.rates') }}" class="btn-back mt-3 d-inline-block">
                        Manage Daily Rates &rarr;
                    </a>
                @endif
            </div>
        </div>

        {{-- MOBILE APP RATES & BANNER — visible to Admin + Super Admin so banners
             can be managed by either role; the logo/splash sub-form inside stays
             Super Admin only. Gold 22K, Gold 24K and Silver are no longer entered
             here — the Website Daily Rates page (siteinfo.gold_rate_22k /
             gold_rate_24k / silver_rate) is the single source of truth for all
             gold/silver rates, including the mobile app's rate API. --}}
        <div class="card mt-4 shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">Mobile App Rates &amp; Banner</h5>
            </div>

            <div class="card-body">

                @if(session('admin.role') === 'super_admin')
                <p class="text-muted small mb-4">
                    Gold 22K, Gold 24K and Silver rates are managed on the
                    <a href="{{ route('admin.rates') }}">Daily Rates page</a> — the
                    mobile app's Gold Rate automatically follows Gold 22K from there.
                </p>
                @endif

                {{-- BANNER IMAGES FORM — Admin + Super Admin --}}
                <form method="POST" action="{{ route('admin.dashboard.banners.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
                            data-bs-target="#bannerUploadSection" aria-expanded="false" aria-controls="bannerUploadSection">
                            Upload Banners
                        </button>
                    </div>

                    {{-- BANNER UPLOAD CARD --}}
                    <div class="collapse" id="bannerUploadSection">
                        <div class="card card-body shadow-sm">
                            <div class="row g-3">
                                {{-- CLOSE BUTTON --}}
                                <div class="col-12 text-end mt-3">
                                    <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#bannerUploadSection" aria-expanded="true"
                                        aria-controls="bannerUploadSection">
                                        Close
                                    </button>
                                </div>

                                {{-- Banner Image --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image (PNG / JPG)</label>
                                    <input type="file" name="banner_image" class="form-control">
                                    @if(!empty($siteinfo->banner_image))
                                        <div class="mt-2">
                                            <img src="{{ asset($siteinfo->banner_image) }}" height="80" class="rounded border">
                                            <div class="form-check d-inline-block ms-2 align-middle">
                                                <input class="form-check-input" type="checkbox" value="1" name="remove_banner_image" id="remove_banner_image">
                                                <label class="form-check-label" for="remove_banner_image">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Banner Image 1 --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image 1 (PNG / JPG)</label>
                                    <input type="file" name="banner_image1" class="form-control">
                                    @if(!empty($siteinfo->banner_image1))
                                        <div class="mt-2">
                                            <img src="{{ asset($siteinfo->banner_image1) }}" height="80" class="rounded border">
                                            <div class="form-check d-inline-block ms-2 align-middle">
                                                <input class="form-check-input" type="checkbox" value="1" name="remove_banner_image1" id="remove_banner_image1">
                                                <label class="form-check-label" for="remove_banner_image1">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Banner Image 2 --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image 2 (PNG / JPG)</label>
                                    <input type="file" name="banner_image2" class="form-control">
                                    @if(!empty($siteinfo->banner_image2))
                                        <div class="mt-2">
                                            <img src="{{ asset($siteinfo->banner_image2) }}" height="80" class="rounded border">
                                            <div class="form-check d-inline-block ms-2 align-middle">
                                                <input class="form-check-input" type="checkbox" value="1" name="remove_banner_image2" id="remove_banner_image2">
                                                <label class="form-check-label" for="remove_banner_image2">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Banner Image 3 --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image 3 (PNG / JPG)</label>
                                    <input type="file" name="banner_image3" class="form-control">
                                    @if(!empty($siteinfo->banner_image3))
                                        <div class="mt-2">
                                            <img src="{{ asset($siteinfo->banner_image3) }}" height="80" class="rounded border">
                                            <div class="form-check d-inline-block ms-2 align-middle">
                                                <input class="form-check-input" type="checkbox" value="1" name="remove_banner_image3" id="remove_banner_image3">
                                                <label class="form-check-label" for="remove_banner_image3">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="col-12 text-end">
                                    <button class="btn btn-primary px-4" type="submit">Save Banners</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                @if(session('admin.role') === 'super_admin')
                <hr class="my-4">

                {{-- LOGO / SPLASH IMAGES FORM — Super Admin only --}}
                <form method="POST" action="{{ route('admin.dashboard.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
                            data-bs-target="#photoUploadSection" aria-expanded="false" aria-controls="photoUploadSection">
                            Upload Logo / Splash
                        </button>
                    </div>

                    {{-- PHOTO UPLOAD CARD --}}
                    <div class="collapse" id="photoUploadSection">
                        <div class="card card-body shadow-sm">
                            <div class="row g-3">
                                {{-- CLOSE BUTTON --}}
                                <div class="col-12 text-end mt-3">
                                    <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#photoUploadSection" aria-expanded="true"
                                        aria-controls="photoUploadSection">
                                        Close
                                    </button>
                                </div>

                                {{-- Logo Image --}}
                                <div class="col-md-6">
                                    <label class="form-label">Logo Image (PNG / JPG)</label>
                                    <input type="file" name="logo_image" class="form-control">
                                    @if(!empty($siteinfo->logo_image))
                                        <img src="{{ asset($siteinfo->logo_image) }}" height="80" class="mt-2 rounded border">
                                    @endif
                                </div>

                                {{-- Splash Image --}}
                                <div class="col-md-6">
                                    <label class="form-label">Splash Image (PNG / JPG)</label>
                                    <input type="file" name="splash_image" class="form-control">
                                    @if(!empty($siteinfo->splash_image))
                                        <img src="{{ asset($siteinfo->splash_image) }}" height="80" class="mt-2 rounded border">
                                    @endif
                                </div>

                                <div class="col-12 text-end">
                                    <button class="btn btn-primary px-4" type="submit">Save Logo &amp; Splash</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                @endif

            </div>
        </div>

    </div>
@endsection