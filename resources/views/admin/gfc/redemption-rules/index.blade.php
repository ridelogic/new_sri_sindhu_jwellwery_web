@extends('admin.layouts.master')

@section('content')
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

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>Golden Family Club — Redemption Rules</h2>
        </div>
        <p class="text-muted mb-4">
            Configuration only — no conversion value is hardcoded, and no customer redemption
            is processed here. Each rule is one row: a minimum points threshold and its
            corresponding rupee discount.
        </p>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Add Rule</h5></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.gfc.redemption-rules.store') }}">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Minimum Points Required <span class="text-danger">*</span></label>
                            <input type="number" min="1" name="points_required" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Discount Amount (&#8377;) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="discount_amount" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Add Rule</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table scheme-table align-middle">
                <thead>
                    <tr>
                        <th>Points Required</th>
                        <th>Discount Amount</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Edit</th>
                        <th>Toggle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rules as $rule)
                        <tr>
                            <form method="POST" action="{{ route('admin.gfc.redemption-rules.update', $rule->id) }}">
                                @csrf
                                @method('PUT')
                                <td style="min-width:150px;">
                                    <input type="number" min="1" name="points_required" value="{{ $rule->points_required }}" class="form-control form-control-sm">
                                </td>
                                <td style="min-width:150px;">
                                    <input type="number" step="0.01" min="0.01" name="discount_amount" value="{{ $rule->discount_amount }}" class="form-control form-control-sm">
                                </td>
                                <td>
                                    @if($rule->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>{{ optional($rule->createdBy)->name ?? '-' }}</td>
                                <td>
                                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                </td>
                            </form>
                            <td>
                                <form method="POST" action="{{ route('admin.gfc.redemption-rules.toggle-status', $rule->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $rule->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        {{ $rule->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No redemption rules configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
    </div>
@endsection
