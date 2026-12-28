@extends('admin.layouts.master')

@section('content')

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>User Payment History</h2>
        </div>

        <!-- FILTER BAR -->
        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET">

                    <div class="row g-2 align-items-end">

                        <!-- USER FILTER -->
                        <div class="col-md-3">
                            <label class="form-label">User</label>
                            <select name="user_id" class="form-control">
                                <option value="">All Users</option>
                                @foreach($usersList as $u)
                                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                        {{ $u->first_name }} ({{ $u->mobile_no }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- SCHEME FILTER -->
                        <div class="col-md-3">
                            <label class="form-label">Scheme name</label>
                            <select name="scheme_id" class="form-control">
                                <option value="">All Schemes</option>
                                @foreach($schemesList as $s)
                                    <option value="{{ $s->id }}" {{ request('scheme_id') == $s->id ? 'selected' : '' }}>
                                        {{ $s->plan_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- PAYMENT METHOD FILTER -->
                        <div class="col-md-2">
                            <label class="form-label">Method</label>
                            <select name="payment_type" class="form-control">
                                <option value="">All Methods</option>
                                @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'razorpay' => 'Razorpay', 'card' => 'Card'] as $value => $label)
                                    <option value="{{ $value }}" {{ request('payment_type') == $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- STATUS FILTER -->
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="payment_status" class="form-control">
                                <option value="">All Statuses</option>
                                <option value="1" {{ request('payment_status') === '1' ? 'selected' : '' }}>Success</option>
                                <option value="0" {{ request('payment_status') === '0' ? 'selected' : '' }}>Pending</option>
                                <option value="2" {{ request('payment_status') === '2' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>

                        <!-- FROM DATE -->
                        <div class="col-md-2">
                            <label class="form-label">From Date</label>
                            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
                        </div>

                        <!-- TO DATE -->
                        <div class="col-md-2">
                            <label class="form-label">To Date</label>
                            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
                        </div>

                        <div class="col-md-2 d-flex gap-2">
                           <button class="btn btn-primary">
                                <i class="fa fa-filter"></i>
                            </button>
                            <a href="{{ url()->current() }}" class="btn btn-secondary">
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
                    <th>User</th>
                    <th>Scheme</th>
                    <th>Amount</th>
                    <th>Credited Grams</th>
                    <th>Payment Type</th>
                    <th>Reference</th>
                    <th>Status</th>
                    @if(session('admin.role') === 'super_admin')
                        <th>Verification</th>
                    @endif
                    <th>Entered By</th>
                    <th>Paid At</th>
                </tr>
            </thead>

            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td>{{ $payment->id }}</td>

                        <!-- USER NAME + MOBILE -->
                        <td>
                            @if($payment->user)
                                {{ $payment->user->first_name }}
                                ({{ $payment->user->mobile_no }})
                            @else
                                -
                            @endif
                        </td>

                        <!-- SCHEME NAME -->
                        <td>
                            {{ $payment->scheme->plan_name ?? '-' }}
                        </td>

                        <!-- AMOUNT -->
                        <td>₹ {{ number_format($payment->amount, 2) }}</td>

                        <!-- GRAMS -->
                        <td>{{ $payment->credited_grams }}</td>

                        <!-- PAYMENT TYPE -->
                        <td>{{ ucfirst($payment->payment_type) }}</td>

                        <!-- REFERENCE (UPI txn id) -->
                        <td>{{ $payment->transaction_reference ?? '-' }}</td>

                        <!-- PAYMENT STATUS -->
                        <td>
                            @if($payment->payment_status == 1)
                                <span class="badge bg-success">Success</span>
                            @elseif($payment->payment_status == 2)
                                <span class="badge bg-danger">Rejected</span>
                            @else
                                <span class="badge bg-warning">Pending</span>
                            @endif
                        </td>

                        <!-- VERIFICATION (Super Admin only, cash payments only) -->
                        @if(session('admin.role') === 'super_admin')
                            <td>
                                @if($payment->payment_type !== 'cash')
                                    <span class="text-muted">&mdash;</span>
                                @elseif($payment->verified_status)
                                    <span class="badge bg-success" title="Verified by admin #{{ $payment->verified_by }} on {{ optional($payment->verified_at)->format('d-m-Y h:i A') }}">
                                        Verified
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.payments.verify', $payment->id) }}" class="d-flex gap-1">
                                        @csrf
                                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Remarks (optional)">
                                        <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Verify</button>
                                    </form>
                                @endif
                            </td>
                        @endif

                        <!-- ENTERED BY -->
                        <td>{{ $payment->enteredBy->name ?? ($payment->entered_by ? ('Admin #' . $payment->entered_by) : '-') }}</td>

                        <!-- PAID DATE -->
                        <td>
                            {{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d-m-Y h:i A') : '-' }}
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ session('admin.role') === 'super_admin' ? 11 : 10 }}" class="text-center">No payments found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="pagination-wrapper mt-4">
            {{ $payments->links('pagination::bootstrap-5') }}
        </div>

    </div>
    </div>

@endsection