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

            <!-- HEADER -->
            <div class="scheme-header">
                <h2>Scheme Management</h2>

                @if(session('admin.role') === 'super_admin')
                    <a href="{{ route('admin.schemes.add') }}" class="btn-add-scheme">
                        <i class="fa fa-plus"></i> Add Scheme
                    </a>
                @endif
            </div>

            <!-- FILTER BAR -->
            <div class="card scheme-filter-card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.schemes') }}">
                        <div class="row g-2 align-items-end">

                            <!-- Plan Name -->
                            <div class="col-md-3">
                                <select name="plan" class="form-select">
                                    <option value="">Select Plan</option>
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->plan_name }}" {{ request('plan') == $plan->plan_name ? 'selected' : '' }}>
                                            {{ $plan->plan_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Scheme Type -->
                            <div class="col-md-2">
                                <select name="scheme_type" class="form-select">
                                    <option value="">Scheme Type</option>

                                    <option value="saving" {{ request('scheme_type') == 'saving' ? 'selected' : '' }}>
                                        Saving
                                    </option>

                                    <option value="exchange" {{ request('scheme_type') == 'exchange' ? 'selected' : '' }}>
                                        Exchange
                                    </option>
                                </select>
                            </div>


                            <!-- Tenure Unit -->
                            <div class="col-md-2">
                                <select name="tenure_unit" class="form-select">
                                    <option value="">Tenure Unit</option>
                                    <option value="Days" {{ request('tenure_unit') == 'Days' ? 'selected' : '' }}>Days
                                    </option>
                                    <option value="Weeks" {{ request('tenure_unit') == 'Weeks' ? 'selected' : '' }}>Weeks
                                    </option>
                                    <option value="Months" {{ request('tenure_unit') == 'Months' ? 'selected' : '' }}>Months
                                    </option>
                                    <option value="Years" {{ request('tenure_unit') == 'Years' ? 'selected' : '' }}>Years
                                    </option>
                                </select>
                            </div>

                            <!-- Status -->
                            <div class="col-md-2">
                                <select name="status" class="form-select">
                                    <option value="">Status</option>
                                    <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Active
                                    </option>
                                    <option value="Inactive" {{ request('status') == 'Inactive' ? 'selected' : '' }}>Inactive
                                    </option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-filter"></i>
                                </button>
                                <a href="{{ route('admin.schemes') }}" class="btn btn-outline-secondary">
                                    Reset
                                </a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <!-- TABLE -->
            <div class="table-responsive">
                <table class="table scheme-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Plan Name</th>
                            <th>Tenure Unit</th>
                            <th>Plan tenure</th>
                            <th>Min Amount(₹)/Gold(g)</th>
                            <th>Scheme Type</th>
                            <th>Status</th>
                            <th>Created Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($schemes as $index => $scheme)
                            <tr>
                                <td>{{ $schemes->firstItem() + $index }}</td>

                                <td>
                                    <a href="{{ route('admin.schemes.view', $scheme->id) }}" class="scheme-link">
                                        {{ $scheme->plan_name }}
                                    </a>
                                </td>

                                <td>
                                    <span class="badge bg-info">
                                        {{ $scheme->plan_tenure_unit }}
                                    </span>
                                </td>
                                <td>
                                    <span class="">
                                        {{ $scheme->max_tenure }}
                                    </span>
                                </td>

                                <td>
                                    @if(!empty($scheme->min_amount) && $scheme->min_amount > 0)
                                        ₹{{ number_format($scheme->min_amount, 2) }}
                                    @elseif(!empty($scheme->min_gold))
                                        {{ number_format($scheme->min_gold, 2) }} g
                                    @else
                                        -
                                    @endif
                                </td>


                                <td>
                                    {{ $scheme->scheme_type }}
                                </td>

                                <td>
                                    @if($scheme->plan_status === 'Active')
                                        <span class="badge badge-active">Active</span>
                                    @else
                                        <span class="badge badge-inactive">Inactive</span>
                                    @endif
                                </td>

                                <td>{{ $scheme->created_at->format('d-m-Y') }}</td>

                                <td>
                                    @if(session('admin.role') === 'super_admin')
                                        <a href="{{ route('admin.schemes.edit', $scheme->id) }}" class="btn-edit">
                                            <i class="fa fa-pen"></i>
                                        </a>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center">No schemes found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                @if ($schemes->hasPages())
                    <div class="pagination-wrapper mt-4">
                        {{ $schemes->links('pagination::bootstrap-5') }}
                    </div>
                @endif

            </div>

        </div>
    </div>

@endsection