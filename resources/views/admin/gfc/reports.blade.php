@extends('admin.layouts.master')

@section('content')
    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2>Golden Family Club — Purchase History</h2>
            <a href="{{ route('admin.gfc.reports.export', request()->query()) }}" class="btn btn-outline-secondary">
                <i class="fa fa-file-csv"></i> Export CSV
            </a>
        </div>

        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ url()->current() }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label">From Date</label>
                            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">To Date</label>
                            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Membership ID</label>
                            <select name="golden_family_member_id" class="form-select">
                                <option value="">All Members</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}" @selected((string) request('golden_family_member_id') === (string) $m->id)>
                                        {{ $m->membership_code }} — {{ optional($m->customer)->customer_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Mobile Number</label>
                            <input type="text" name="mobile_no" value="{{ request('mobile_no') }}" class="form-control" placeholder="Mobile">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Bill Number</label>
                            <input type="text" name="bill_number" value="{{ request('bill_number') }}" class="form-control" placeholder="Bill No.">
                        </div>
                        <div class="col-md-1 d-flex gap-2">
                            <button class="btn btn-primary"><i class="fa fa-filter"></i></button>
                            <a href="{{ url()->current() }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="stats-grid two-stats mb-4">
            <div class="stat-card">
                <div class="stat-icon revenue"><i class="fa fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3>&#8377;{{ number_format($totalAmount, 2) }}</h3>
                    <p>Total Purchase Amount (filtered)</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa fa-star"></i></div>
                <div class="stat-info">
                    <h3>{{ number_format($totalPoints) }}</h3>
                    <p>Total Points Awarded (filtered)</p>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table scheme-table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Member</th>
                        <th>Customer</th>
                        <th>Bill No.</th>
                        <th>Amount</th>
                        <th>Reward %</th>
                        <th>Points</th>
                        <th>Entered By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d-m-Y') }}</td>
                            <td><a href="{{ route('admin.gfc.customers.show', $purchase->golden_family_customer_id) }}">{{ $purchase->member->membership_code }}</a></td>
                            <td>{{ optional($purchase->member->customer)->customer_name }}</td>
                            <td>{{ $purchase->bill_number }}</td>
                            <td>&#8377;{{ number_format($purchase->purchase_amount, 2) }}</td>
                            <td>{{ $purchase->reward_percentage_applied }}%</td>
                            <td>{{ $purchase->points_awarded }}</td>
                            <td>{{ optional($purchase->enteredBy)->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No purchases found for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper mt-4">
            {{ $purchases->links('pagination::bootstrap-5') }}
        </div>

    </div>
    </div>
@endsection
