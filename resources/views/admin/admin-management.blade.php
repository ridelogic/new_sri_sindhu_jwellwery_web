@extends('admin.layouts.master')

@section('content')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>Admin Accounts</h2>
        </div>
        <p class="text-muted mb-4">Super Admin only. Create and manage the accounts that can sign in to this admin panel.</p>

        <!-- CREATE FORM -->
        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <h6 class="mb-3">Create Admin Account</h6>
                <form method="POST" action="{{ route('admin.admins.store') }}">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" minlength="8" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select" required>
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fa fa-plus"></i> Create
                            </button>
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
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($admins as $admin)
                    <tr>
                        <td>{{ $admin->id }}</td>
                        <td>{{ $admin->name }}</td>
                        <td>{{ $admin->email }}</td>
                        <td>
                            @if($admin->role === 'super_admin')
                                <span class="badge bg-primary">Super Admin</span>
                            @else
                                <span class="badge bg-secondary">Admin</span>
                            @endif
                        </td>
                        <td>
                            @if($admin->status)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </td>
                        <td>{{ $admin->created_at ? $admin->created_at->format('d-m-Y') : '—' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.admins.toggle-status', $admin->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $admin->status ? 0 : 1 }}">
                                <button type="submit" class="btn btn-sm {{ $admin->status ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                    {{ $admin->status ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">No admin accounts found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

    </div>
    </div>

@endsection
