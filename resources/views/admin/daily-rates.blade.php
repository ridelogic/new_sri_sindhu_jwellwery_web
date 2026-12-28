@extends('admin.layouts.master')

@section('content')
    <div class="dashboard">

        <div class="dashboard-header">
            <h3>Daily Rates</h3>
        </div>

        {{-- SUCCESS / ERROR MESSAGES --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="row g-4 mt-1">

            {{-- GOLD 22K --}}
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Gold 22K Rate</h5>
                    </div>
                    <div class="card-body">
                        @if($siteInfo->gold_rate_22k)
                            <p class="mb-1"><strong>Current Rate:</strong> &#8377;{{ number_format($siteInfo->gold_rate_22k, 2) }} / gram</p>
                            <p class="text-muted small mb-3">
                                @if($siteInfo->gold_rate_22k_updated_at)
                                    Last updated {{ $siteInfo->gold_rate_22k_updated_at->format('d-M-Y h:i A') }}
                                @else
                                    Last updated date unavailable
                                @endif
                            </p>
                        @else
                            <p class="text-muted mb-3">Not Updated</p>
                        @endif

                        <form method="POST" action="{{ route('admin.rates.gold22k.update') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">New Gold 22K Rate (per gram)</label>
                                <input type="number" step="0.01" min="0.01" name="gold_rate_22k" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Update Rate</button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- GOLD 24K --}}
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Gold 24K Rate</h5>
                    </div>
                    <div class="card-body">
                        @if($siteInfo->gold_rate_24k)
                            <p class="mb-1"><strong>Current Rate:</strong> &#8377;{{ number_format($siteInfo->gold_rate_24k, 2) }} / gram</p>
                            <p class="text-muted small mb-3">
                                @if($siteInfo->gold_rate_24k_updated_at)
                                    Last updated {{ $siteInfo->gold_rate_24k_updated_at->format('d-M-Y h:i A') }}
                                @else
                                    Last updated date unavailable
                                @endif
                            </p>
                        @else
                            <p class="text-muted mb-3">Not Updated</p>
                        @endif

                        <form method="POST" action="{{ route('admin.rates.gold24k.update') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">New Gold 24K Rate (per gram)</label>
                                <input type="number" step="0.01" min="0.01" name="gold_rate_24k" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Update Rate</button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- SILVER RATE --}}
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Silver Rate</h5>
                    </div>
                    <div class="card-body">
                        @if($siteInfo->silver_rate)
                            <p class="mb-1"><strong>Current Rate:</strong> &#8377;{{ number_format($siteInfo->silver_rate, 2) }} / gram</p>
                            <p class="text-muted small mb-3">
                                @if($siteInfo->silver_rate_updated_at)
                                    Last updated {{ $siteInfo->silver_rate_updated_at->format('d-M-Y h:i A') }}
                                @else
                                    Last updated date unavailable
                                @endif
                            </p>
                        @else
                            <p class="text-muted mb-3">Not Updated</p>
                        @endif

                        <form method="POST" action="{{ route('admin.rates.silver.update') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">New Silver Rate (per gram)</label>
                                <input type="number" step="0.01" min="0.01" name="silver_rate" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Update Rate</button>
                        </form>
                    </div>
                </div>
            </div>

        </div>

        <p class="text-muted small mt-4">
            Gold 22K and Gold 24K here are independent, website-only rates shown in the header rate bar.
            Silver Rate is shared with the mobile app. The mobile app's own single Gold Rate is managed
            separately from the Dashboard's "Mobile App Rates &amp; Banner" card.
        </p>

    </div>
@endsection
