@extends('admin.layouts.master')

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center">
            <h2>Golden Family Club — Customer Management</h2>
            <a href="{{ route('admin.gfc.customers.create') }}" class="btn btn-primary">
                <i class="fa fa-user-plus"></i> Add GFC Customer
            </a>
        </div>
        <p class="text-muted mb-4">
            This is GFC's own, independent customer database. It does not include Gold Savings Scheme
            customers, and GFC customers never appear in Scheme Customer Management.
        </p>

        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ url()->current() }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, mobile number or customer code">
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
                        <th>Customer Code</th>
                        <th>Customer Name</th>
                        <th>Mobile Number</th>
                        <th>Membership Status</th>
                        <th>Membership ID</th>
                        <th>Available Points</th>
                        <th>Total Purchase Value</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>{{ $customer->customer_code }}</td>
                            <td>{{ $customer->customer_name }}</td>
                            <td>{{ $customer->mobile_number }}</td>
                            <td>
                                @if($customer->membership)
                                    @if($customer->membership->status)
                                        <span class="badge bg-success">Active Member</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive Member</span>
                                    @endif
                                @else
                                    <span class="badge bg-light text-dark">No Membership</span>
                                @endif
                            </td>
                            <td>{{ optional($customer->membership)->membership_code ?? '—' }}</td>
                            <td>{{ number_format($customer->available_points) }}</td>
                            <td>&#8377;{{ number_format($customer->total_purchase_value, 2) }}</td>
                            <td>
                                <a href="{{ route('admin.gfc.customers.show', $customer->id) }}" class="badge bg-primary">View</a>
                                <a href="{{ route('admin.gfc.customers.edit', $customer->id) }}" class="badge bg-warning text-dark">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No GFC customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper mt-4">
            {{ $customers->links('pagination::bootstrap-5') }}
        </div>

    </div>
    </div>
@endsection
