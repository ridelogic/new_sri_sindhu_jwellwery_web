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
        @if(!$siteinfo || !$siteinfo->gold_selling_price || $siteinfo->gold_selling_price <= 0)
            <div class="alert alert-warning" role="alert">
                <strong>Gold Selling Price is not set.</strong>
                Cash payments and online (Razorpay) payments cannot credit gold until this is configured
                — every such payment will be blocked rather than guessing a rate.
                This value is not editable from this Dashboard right now, pending a business decision
                on which gold purity it should apply to.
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

        {{-- MOBILE APP RATES & BANNER (Super Admin only) — the ONLY three public rate
             fields in the app: Gold 22K, Gold 24K and Silver. These are the exact same
             siteinfo.gold_rate_22k / gold_rate_24k / silver_rate columns shown on the
             website header, the public Gold Rate page and the mobile rate API — a
             single source of truth, kept separate from wallet-credit selling price below. --}}
        @if(session('admin.role') === 'super_admin')
        <div class="card mt-4 shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">Mobile App Rates &amp; Banner</h5>
            </div>

            <div class="card-body">

                {{-- PUBLIC RATES FORM — one button, three independent fields --}}
                <form method="POST" action="{{ route('admin.dashboard.rates.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Gold 22K (&#8377; / gram)</label>
                            <input type="number" step="0.01" min="0.01" name="gold_rate_22k"
                                value="{{ $siteinfo->gold_rate_22k ?? '' }}" class="form-control" required>
                            <div class="form-text">
                                @if($siteinfo && $siteinfo->gold_rate_22k)
                                    Current: &#8377;{{ number_format($siteinfo->gold_rate_22k, 2) }} / gram
                                    &mdash; {{ $siteinfo->gold_rate_22k_updated_at ? 'Updated ' . $siteinfo->gold_rate_22k_updated_at->format('d-M-Y h:i A') : 'not updated yet' }}
                                @else
                                    Not set yet
                                @endif
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Gold 24K (&#8377; / gram)</label>
                            <input type="number" step="0.01" min="0.01" name="gold_rate_24k"
                                value="{{ $siteinfo->gold_rate_24k ?? '' }}" class="form-control" required>
                            <div class="form-text">
                                @if($siteinfo && $siteinfo->gold_rate_24k)
                                    Current: &#8377;{{ number_format($siteinfo->gold_rate_24k, 2) }} / gram
                                    &mdash; {{ $siteinfo->gold_rate_24k_updated_at ? 'Updated ' . $siteinfo->gold_rate_24k_updated_at->format('d-M-Y h:i A') : 'not updated yet' }}
                                @else
                                    Not set yet
                                @endif
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Silver (&#8377; / gram)</label>
                            <input type="number" step="0.01" min="0.01" name="silver_rate"
                                value="{{ $siteinfo->silver_rate ?? '' }}" class="form-control" required>
                            <div class="form-text">
                                @if($siteinfo && $siteinfo->silver_rate)
                                    Current: &#8377;{{ number_format($siteinfo->silver_rate, 2) }} / gram
                                    &mdash; {{ $siteinfo->silver_rate_updated_at ? 'Updated ' . $siteinfo->silver_rate_updated_at->format('d-M-Y h:i A') : 'not updated yet' }}
                                @else
                                    Not set yet
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 text-end">
                        <button class="btn btn-primary px-4" type="submit">Update Rates</button>
                    </div>
                </form>

                <hr class="my-4">

                {{-- BANNER / LOGO IMAGES FORM — independent of the rates above --}}
                <form method="POST" action="{{ route('admin.dashboard.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
                            data-bs-target="#photoUploadSection" aria-expanded="false" aria-controls="photoUploadSection">
                            Upload Photos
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

                                {{-- Banner Image --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image (PNG / JPG)</label>
                                    <input type="file" name="banner_image" class="form-control">
                                    @if(!empty($siteinfo->banner_image))
                                        <img src="{{ asset($siteinfo->banner_image) }}" height="80" class="mt-2 rounded border">
                                    @endif
                                </div>

                                {{-- Banner Image 1 --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image 1 (PNG / JPG)</label>
                                    <input type="file" name="banner_image1" class="form-control">
                                    @if(!empty($siteinfo->banner_image1))
                                        <img src="{{ asset($siteinfo->banner_image1) }}" height="80"
                                            class="mt-2 rounded border">
                                    @endif
                                </div>

                                {{-- Banner Image 2 --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image 2 (PNG / JPG)</label>
                                    <input type="file" name="banner_image2" class="form-control">
                                    @if(!empty($siteinfo->banner_image2))
                                        <img src="{{ asset($siteinfo->banner_image2) }}" height="80"
                                            class="mt-2 rounded border">
                                    @endif
                                </div>

                                {{-- Banner Image 3 --}}
                                <div class="col-md-6">
                                    <label class="form-label">Banner Image 3 (PNG / JPG)</label>
                                    <input type="file" name="banner_image3" class="form-control">
                                    @if(!empty($siteinfo->banner_image3))
                                        <img src="{{ asset($siteinfo->banner_image3) }}" height="80"
                                            class="mt-2 rounded border">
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
                                    <button class="btn btn-primary px-4" type="submit">Save Banner &amp; Images</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        @endif

    </div>
@endsection