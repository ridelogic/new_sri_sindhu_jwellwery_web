@extends('admin.layouts.master')

@section('content')

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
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
            <h2>Correct &amp; Resubmit UPI Payment</h2>
        </div>

        <div class="alert alert-warning">
            <strong>Previously rejected submission (kept for history):</strong><br>
            Transaction ID: {{ $payment->transaction_reference }}<br>
            Rejection remarks: {{ $payment->rejection_remarks }}
        </div>

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.upi.resubmit.store', $payment->id) }}" enctype="multipart/form-data">
                    @csrf

                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Customer</label>
                            <input type="text" class="form-control" readonly
                                value="{{ $payment->user ? trim($payment->user->first_name . ' ' . $payment->user->last_name) : 'N/A' }} ({{ $payment->user->mobile_no ?? '-' }})">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Scheme</label>
                            <input type="text" class="form-control" readonly value="{{ $payment->scheme->plan_name ?? 'N/A' }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" value="{{ $payment->amount }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Corrected UPI Transaction ID / UTR <span class="text-danger">*</span></label>
                            <input type="text" name="transaction_reference" class="form-control" maxlength="100" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Replace Screenshot (optional)</label>
                            <input type="file" name="screenshot" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.upi.verifications') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-redo"></i> Resubmit for Verification
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

@endsection
