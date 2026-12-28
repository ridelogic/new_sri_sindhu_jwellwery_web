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

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>UPI Payment Verification</h2>
        </div>

        <div class="alert alert-info">
            A screenshot or Transaction ID alone is not proof of payment &mdash; confirm each one against the
            shop's actual UPI/bank account before approving.
        </div>

        <h4 class="mt-4">Pending Verification ({{ $pendingPayments->count() }})</h4>
        <div class="table-responsive mb-5">
        <table class="table scheme-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Scheme</th>
                    <th>Amount</th>
                    <th>Transaction ID / UTR</th>
                    <th>Screenshot</th>
                    <th>Paid At</th>
                    <th>Entered By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendingPayments as $payment)
                    <tr>
                        <td>{{ $payment->id }}</td>
                        <td>
                            @if($payment->user)
                                {{ $payment->user->first_name }} ({{ $payment->user->mobile_no }})
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $payment->scheme->plan_name ?? '-' }}</td>
                        <td>₹ {{ number_format($payment->amount, 2) }}</td>
                        <td>{{ $payment->transaction_reference }}</td>
                        <td>
                            @if($payment->screenshot_path)
                                <a href="{{ asset($payment->screenshot_path) }}" target="_blank">View</a>
                            @else
                                <span class="text-muted">&mdash;</span>
                            @endif
                        </td>
                        <td>{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d-m-Y h:i A') : '-' }}</td>
                        <td>{{ $payment->enteredBy->name ?? ('Admin #' . $payment->entered_by) }}</td>
                        <td>
                            <div class="d-flex flex-column gap-2">
                                <form method="POST" action="{{ route('admin.upi.approve', $payment->id) }}">
                                    @csrf
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="remarks" class="form-control" placeholder="Remarks (optional)">
                                        <button type="submit" class="btn btn-success">Approve</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.upi.reject', $payment->id) }}">
                                    @csrf
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="rejection_remarks" class="form-control" placeholder="Rejection reason (required)" required>
                                        <button type="submit" class="btn btn-danger">Reject</button>
                                    </div>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">No payments pending verification</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <h4>Rejected &mdash; Awaiting Staff Correction ({{ $rejectedPayments->count() }})</h4>
        <div class="table-responsive">
        <table class="table scheme-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Scheme</th>
                    <th>Amount</th>
                    <th>Transaction ID / UTR</th>
                    <th>Rejection Remarks</th>
                    <th>Rejected By / At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rejectedPayments as $payment)
                    <tr>
                        <td>{{ $payment->id }}</td>
                        <td>
                            @if($payment->user)
                                {{ $payment->user->first_name }} ({{ $payment->user->mobile_no }})
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $payment->scheme->plan_name ?? '-' }}</td>
                        <td>₹ {{ number_format($payment->amount, 2) }}</td>
                        <td>{{ $payment->transaction_reference }}</td>
                        <td>{{ $payment->rejection_remarks }}</td>
                        <td>
                            {{ $payment->rejectedBy->name ?? ('Admin #' . $payment->rejected_by) }}
                            on {{ optional($payment->rejected_at)->format('d-m-Y h:i A') }}
                        </td>
                        <td>
                            <a href="{{ route('admin.upi.resubmit.form', $payment->id) }}" class="btn btn-sm btn-outline-primary">
                                Correct &amp; Resubmit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">No rejected payments awaiting correction</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

    </div>
    </div>

@endsection
