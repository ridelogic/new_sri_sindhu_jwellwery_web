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

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>Add Customer</h2>
        </div>
        <p class="text-muted mb-4">
            For customers who visit the shop directly. This creates (or finds) their account so it is
            automatically recognised later if they install the mobile app with the same mobile number.
        </p>

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.customers.store') }}">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                            <input type="text" name="mobile_no" value="{{ old('mobile_no') }}" class="form-control"
                                   maxlength="10" pattern="[0-9]{10}" placeholder="10-digit mobile number" required>
                            <small class="text-muted">If this number is already registered, the existing customer will be shown instead of creating a duplicate.</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" value="{{ old('address') }}" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" value="{{ old('city') }}" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <input type="text" name="state" value="{{ old('state') }}" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Landmark</label>
                            <input type="text" name="landmark" value="{{ old('landmark') }}" class="form-control">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.users') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-user-plus"></i> Create Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

@endsection
