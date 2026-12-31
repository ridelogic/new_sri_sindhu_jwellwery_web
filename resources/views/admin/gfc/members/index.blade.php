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

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center">
            <h2>Golden Family Club — Membership Management</h2>
            <a href="{{ route('admin.gfc.customers') }}" class="btn btn-primary">
                <i class="fa fa-user-group"></i> Go to Customer Management
            </a>
        </div>
        <p class="text-muted mb-4">
            A membership is created from a GFC customer's profile page. Search GFC Customer Management
            to find or add a customer, then open their profile to create a membership.
        </p>

        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ url()->current() }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Membership ID, name or mobile number">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                <option value="">All</option>
                                <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button class="btn btn-primary"><i class="fa fa-filter"></i></button>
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
                        <th>Membership Code</th>
                        <th>Customer</th>
                        <th>Mobile</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>View</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        <tr>
                            <td>{{ $member->membership_code }}</td>
                            <td>{{ optional($member->customer)->customer_name }}</td>
                            <td>{{ optional($member->customer)->mobile_number }}</td>
                            <td>
                                @if($member->status)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-danger">Inactive</span>
                                @endif
                            </td>
                            <td>{{ $member->created_at->format('d-m-Y') }}</td>
                            <td>
                                <a href="{{ route('admin.gfc.customers.show', $member->golden_family_customer_id) }}">
                                    <button class="badge bg-primary">View</button>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No Golden Family Club memberships yet.</td></tr>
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
