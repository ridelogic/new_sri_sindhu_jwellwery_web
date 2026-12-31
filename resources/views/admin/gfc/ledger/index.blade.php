@extends('admin.layouts.master')

@section('content')
    @push('styles')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.min.css">
    @endpush

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2>Golden Family Club — Points Ledger</h2>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.gfc.reports.members') }}" class="btn btn-outline-secondary">
                    <i class="fa fa-user-group"></i> Customer-wise Summary
                </a>
                <a href="{{ route('admin.gfc.ledger.export', request()->query()) }}" class="btn btn-outline-secondary">
                    <i class="fa fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <div class="stats-grid two-stats mb-4">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa fa-arrow-up"></i></div>
                <div class="stat-info">
                    <h3>{{ number_format($totalCredited) }}</h3>
                    <p>Total Credited (filtered)</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa fa-arrow-down"></i></div>
                <div class="stat-info">
                    <h3>{{ number_format($totalDebitedOrAdjusted) }}</h3>
                    <p>Total Debited/Adjusted (filtered)</p>
                </div>
            </div>
        </div>
        <p class="text-muted small mb-4">
            Available balance for this filter: <strong>{{ number_format($availableForFilter) }}</strong> points
            (sum of each matched member's current balance, read from their latest ledger entry).
        </p>

        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ url()->current() }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Member</label>
                            <select name="golden_family_member_id" class="form-control chosen-select">
                                <option value="">All Members</option>
                                @foreach($members as $member)
                                    <option value="{{ $member->id }}" {{ request('golden_family_member_id') == $member->id ? 'selected' : '' }}>
                                        {{ $member->membership_code }} — {{ optional($member->customer)->customer_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Mobile No.</label>
                            <input type="text" name="mobile_no" value="{{ request('mobile_no') }}" class="form-control" placeholder="Mobile no">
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
                        <th>Date</th>
                        <th>Member</th>
                        <th>Customer</th>
                        <th>Bill No.</th>
                        <th>Type</th>
                        <th>Credited</th>
                        <th>Debited/Adjusted</th>
                        <th>Available Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledgerEntries as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('d-m-Y h:i A') }}</td>
                            <td><a href="{{ route('admin.gfc.customers.show', $entry->golden_family_customer_id) }}">{{ $entry->member->membership_code }}</a></td>
                            <td>{{ optional($entry->member->customer)->customer_name }}</td>
                            <td>{{ optional($entry->purchase)->bill_number ?? optional($entry->redemption)->bill_reference ?? '-' }}</td>
                            <td>
                                @if($entry->transaction_type === 'credit')
                                    <span class="badge bg-success">Credit</span>
                                @elseif($entry->transaction_type === 'debit')
                                    <span class="badge bg-danger">Debit</span>
                                @else
                                    <span class="badge bg-secondary">Adjustment</span>
                                @endif
                            </td>
                            <td>{{ $entry->transaction_type === 'credit' ? $entry->points : '-' }}</td>
                            <td>{{ $entry->transaction_type !== 'credit' ? $entry->points : '-' }}</td>
                            <td>{{ $entry->balance_after }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No points ledger entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper mt-4">
            {{ $ledgerEntries->links('pagination::bootstrap-5') }}
        </div>

        <p class="text-muted small mt-3">
            Ledger entries are append-only: a correction is always made with a new adjustment
            entry, never by editing or deleting a historical row — so the history above never
            silently changes.
        </p>

    </div>
    </div>

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js"></script>
        <script>
            $('.chosen-select').chosen({ width: '100%', no_results_text: "No member found" });
        </script>
    @endpush
@endsection
