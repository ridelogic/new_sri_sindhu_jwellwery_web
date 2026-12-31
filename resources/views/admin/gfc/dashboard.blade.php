@extends('admin.layouts.master')

@section('content')
    <div class="dashboard">

        <div class="dashboard-header">
            <h3>Golden Family Club — Dashboard</h3>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- STATS --}}
        <div class="stats-grid eight-stats">

            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fa fa-user-group"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $totalMembers }}</h3>
                    <p>Total Memberships</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-user-check"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $activeMembers }}</h3>
                    <p>Active Memberships</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-user-xmark"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ $inactiveMembers }}</h3>
                    <p>Inactive Memberships</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fa fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3>&#8377;{{ number_format($totalPurchaseValue, 0) }}</h3>
                    <p>Total Purchase Value</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-receipt"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ number_format($totalPurchaseTransactions) }}</h3>
                    <p>Total Purchase Transactions</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ number_format($totalPointsCredited) }}</h3>
                    <p>Total Points Credited</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-sliders"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ number_format($totalPointsAdjusted) }}</h3>
                    <p>Total Points Adjusted</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-coins"></i>
                </div>
                <div class="stat-info">
                    <h3>{{ number_format($totalAvailablePoints) }}</h3>
                    <p>Current Outstanding Points</p>
                </div>
            </div>

        </div>

        <div class="row g-3 mt-2">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Members</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table scheme-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Membership ID</th>
                                        <th>Customer</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentMembers as $member)
                                        <tr>
                                            <td><a href="{{ route('admin.gfc.customers.show', $member->golden_family_customer_id) }}">{{ $member->membership_code }}</a></td>
                                            <td>{{ optional($member->customer)->customer_name }}</td>
                                            <td>
                                                @if($member->status)
                                                    <span class="badge bg-success">Active</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactive</span>
                                                @endif
                                            </td>
                                            <td>{{ $member->created_at->format('d-m-Y') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">No members enrolled yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Purchases</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table scheme-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Bill No.</th>
                                        <th>Amount</th>
                                        <th>Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPurchases as $purchase)
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.gfc.customers.show', $purchase->golden_family_customer_id) }}">
                                                    {{ $purchase->member->membership_code }}
                                                </a>
                                                <div class="text-muted small">{{ optional($purchase->member->customer)->customer_name }}</div>
                                            </td>
                                            <td>{{ $purchase->bill_number }}</td>
                                            <td>&#8377;{{ number_format($purchase->purchase_amount, 2) }}</td>
                                            <td>{{ $purchase->points_awarded }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">No purchases recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Points Transactions</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table scheme-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Type</th>
                                        <th>Points</th>
                                        <th>Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentLedgerEntries as $entry)
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.gfc.customers.show', $entry->golden_family_customer_id) }}">
                                                    {{ $entry->member->membership_code }}
                                                </a>
                                                <div class="text-muted small">{{ optional($entry->member->customer)->customer_name }}</div>
                                            </td>
                                            <td>
                                                @if($entry->transaction_type === 'credit')
                                                    <span class="badge bg-success">Credit</span>
                                                @elseif($entry->transaction_type === 'debit')
                                                    <span class="badge bg-danger">Debit</span>
                                                @else
                                                    <span class="badge bg-secondary">Adjustment</span>
                                                @endif
                                            </td>
                                            <td>{{ $entry->points }}</td>
                                            <td>{{ $entry->balance_after }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">No points transactions yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
