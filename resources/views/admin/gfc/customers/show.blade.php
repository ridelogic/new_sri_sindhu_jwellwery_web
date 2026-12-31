@extends('admin.layouts.master')

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center">
            <h2>{{ $customer->customer_name }} <small class="text-muted">({{ $customer->customer_code }})</small></h2>
            <a href="{{ route('admin.gfc.customers') }}" class="btn-back">&larr; Back to Customer Management</a>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Customer Details</h5>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.gfc.customers.edit', $customer->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-pen"></i> Edit
                    </a>
                    <form method="POST" action="{{ route('admin.gfc.customers.toggle-status', $customer->id) }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="{{ $customer->status ? 0 : 1 }}">
                        <button type="submit" class="btn btn-sm btn-secondary">
                            {{ $customer->status ? 'Deactivate Customer' : 'Activate Customer' }}
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3"><strong>Mobile:</strong> {{ $customer->mobile_number }}</div>
                    <div class="col-md-3"><strong>Alternate Mobile:</strong> {{ $customer->alternate_mobile ?? '—' }}</div>
                    <div class="col-md-3"><strong>Email:</strong> {{ $customer->email ?? '—' }}</div>
                    <div class="col-md-3">
                        <strong>Status:</strong>
                        @if($customer->status)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-danger">Inactive</span>
                        @endif
                    </div>
                    <div class="col-md-3"><strong>Date of Birth:</strong> {{ optional($customer->date_of_birth)->format('d-m-Y') ?? '—' }}</div>
                    <div class="col-md-3"><strong>Gender:</strong> {{ $customer->gender ?? '—' }}</div>
                    <div class="col-md-6"><strong>Address:</strong> {{ $customer->address ?? '—' }}</div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Golden Family Club Membership</h5></div>
            <div class="card-body">
                @if($customer->membership)
                    <div class="row g-3">
                        <div class="col-md-3">
                            <strong>Membership ID:</strong> {{ $customer->membership->membership_code }}
                        </div>
                        <div class="col-md-3">
                            <strong>Status:</strong>
                            @if($customer->membership->status)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <strong>Available Points:</strong> {{ number_format($pointsBalance) }}
                        </div>
                        <div class="col-md-3">
                            <strong>Member Since:</strong> {{ $customer->membership->created_at->format('d-m-Y') }}
                        </div>
                    </div>

                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <a href="{{ route('admin.gfc.purchases.create', ['golden_family_member_id' => $customer->membership->id]) }}" class="btn btn-primary">
                            <i class="fa fa-receipt"></i> Record Purchase
                        </a>
                        <a href="{{ route('admin.gfc.redemption.create', ['golden_family_member_id' => $customer->membership->id]) }}" class="btn btn-outline-primary">
                            <i class="fa fa-gift"></i> Redeem Points
                        </a>
                        <form method="POST" action="{{ route('admin.gfc.members.toggle-status', $customer->membership->id) }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="status" value="{{ $customer->membership->status ? 0 : 1 }}">
                            <button type="submit" class="btn btn-secondary">
                                {{ $customer->membership->status ? 'Deactivate Membership' : 'Activate Membership' }}
                            </button>
                        </form>
                    </div>
                @else
                    <p class="text-muted">This customer does not have a Golden Family Club membership yet. Membership is free.</p>
                    <form method="POST" action="{{ route('admin.gfc.members.store') }}">
                        @csrf
                        <input type="hidden" name="golden_family_customer_id" value="{{ $customer->id }}">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-id-card"></i> Create GFC Membership
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Purchase History</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table scheme-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bill No.</th>
                                <th>Amount</th>
                                <th>Reward %</th>
                                <th>Points Awarded</th>
                                <th>Entered By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchases as $purchase)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d-m-Y') }}</td>
                                    <td>{{ $purchase->bill_number }}</td>
                                    <td>&#8377;{{ number_format($purchase->purchase_amount, 2) }}</td>
                                    <td>{{ $purchase->reward_percentage_applied }}%</td>
                                    <td>{{ $purchase->points_awarded }}</td>
                                    <td>{{ optional($purchase->enteredBy)->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No purchases recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Redemption History</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table scheme-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bill Reference</th>
                                <th>Points Redeemed</th>
                                <th>Discount</th>
                                <th>Payable Amount</th>
                                <th>Processed By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($redemptions as $redemption)
                                <tr>
                                    <td>{{ $redemption->created_at->format('d-m-Y h:i A') }}</td>
                                    <td>{{ $redemption->bill_reference ?? '-' }}</td>
                                    <td>{{ $redemption->points_redeemed }}</td>
                                    <td>&#8377;{{ number_format($redemption->discount_amount, 2) }}</td>
                                    <td>{{ $redemption->payable_amount !== null ? '₹' . number_format($redemption->payable_amount, 2) : '-' }}</td>
                                    <td>{{ optional($redemption->createdBy)->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No redemptions recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><h5 class="mb-0">Points Ledger History</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table scheme-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Bill No.</th>
                                <th>Points</th>
                                <th>Balance After</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ledgerEntries as $entry)
                                <tr>
                                    <td>{{ $entry->created_at->format('d-m-Y h:i A') }}</td>
                                    <td>
                                        @if($entry->transaction_type === 'credit')
                                            <span class="badge bg-success">Credit</span>
                                        @elseif($entry->transaction_type === 'debit')
                                            <span class="badge bg-danger">Debit</span>
                                        @else
                                            <span class="badge bg-secondary">Adjustment</span>
                                        @endif
                                    </td>
                                    <td>{{ optional($entry->purchase)->bill_number ?? optional($entry->redemption)->bill_reference ?? '-' }}</td>
                                    <td>{{ $entry->points }}</td>
                                    <td>{{ $entry->balance_after }}</td>
                                    <td>{{ $entry->description }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No points transactions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
    </div>
@endsection
