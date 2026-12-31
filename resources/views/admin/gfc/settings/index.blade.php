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
            <h2>Golden Family Club — Reward Percentage Settings</h2>
        </div>
        <p class="text-muted mb-4">
            Super Admin only. Changing this percentage never alters points already awarded on
            past purchases — every purchase stores the percentage that was active when it was
            made.
        </p>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                @if($setting)
                    <p class="mb-1"><strong>Current Reward Percentage:</strong> {{ $setting->reward_percentage }}%</p>
                    <p class="text-muted small mb-3">
                        Last updated {{ $setting->created_at->format('d-m-Y h:i A') }}
                        @if($setting->updatedBy) by {{ $setting->updatedBy->name }} @endif
                    </p>
                @else
                    <div class="alert alert-warning">
                        No global reward percentage has been configured yet. Purchases cannot be
                        recorded until one is set below.
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.gfc.settings.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">New Reward Percentage (%) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" max="100" name="reward_percentage" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary px-4">Update Percentage</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><h5 class="mb-0">Change History</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table scheme-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Percentage</th>
                                <th>Updated At</th>
                                <th>Updated By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($history as $row)
                                <tr>
                                    <td>{{ $row->reward_percentage }}%</td>
                                    <td>{{ $row->created_at->format('d-m-Y h:i A') }}</td>
                                    <td>{{ optional($row->updatedBy)->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">No changes recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                {{ $history->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
    </div>
@endsection
