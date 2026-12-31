@extends('admin.layouts.master')

@section('content')
    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2>Golden Family Club — Member Reports</h2>
            <a href="{{ route('admin.gfc.reports.members.export', request()->query()) }}" class="btn btn-outline-secondary">
                <i class="fa fa-file-csv"></i> Export CSV
            </a>
        </div>

        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ url()->current() }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Mobile Number</label>
                            <input type="text" name="mobile_no" value="{{ request('mobile_no') }}" class="form-control" placeholder="Mobile">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Customer Name</label>
                            <input type="text" name="name" value="{{ request('name') }}" class="form-control" placeholder="Name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Membership ID</label>
                            <input type="text" name="membership_code" value="{{ request('membership_code') }}" class="form-control" placeholder="SSJGM-GFC-...">
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button class="btn btn-primary"><i class="fa fa-filter"></i> Filter</button>
                            <a href="{{ url()->current() }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table scheme-table align-middle">
                <thead>
                    <tr>
                        <th>Membership ID</th>
                        <th>Customer</th>
                        <th>Mobile</th>
                        <th>Status</th>
                        <th>Total Purchase Value</th>
                        <th>Points Earned</th>
                        <th>Points Adjusted</th>
                        <th>Available Balance</th>
                        <th>Last Purchase</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        <tr>
                            <td><a href="{{ route('admin.gfc.customers.show', $member->golden_family_customer_id) }}">{{ $member->membership_code }}</a></td>
                            <td>{{ optional($member->customer)->customer_name }}</td>
                            <td>{{ optional($member->customer)->mobile_number }}</td>
                            <td>
                                @if($member->status)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>&#8377;{{ number_format($member->total_purchase_value, 2) }}</td>
                            <td>{{ number_format($member->points_earned) }}</td>
                            <td>{{ number_format($member->points_adjusted) }}</td>
                            <td><strong>{{ number_format($member->available_balance) }}</strong></td>
                            <td>{{ $member->last_purchase_date?->format('d-m-Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No members match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper mt-4">
            {{ $members->links('pagination::bootstrap-5') }}
        </div>

    </div>
    </div>
@endsection
