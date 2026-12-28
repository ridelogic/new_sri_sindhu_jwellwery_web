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
            <h2>UPI Payment Entry</h2>
        </div>

        <div class="alert alert-info">
            UPI payments are saved as <strong>Pending Verification</strong>. Gold is credited only after
            an Admin or Super Admin verifies the transaction against the shop's actual UPI/bank account.
        </div>

        @if($ongoingEnrollments->isEmpty())
            <div class="alert alert-warning">
                No ongoing scheme enrollments found. Enroll a customer first under Scheme Enrollment.
            </div>
        @endif

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form id="upiPaymentForm" method="POST" action="{{ route('admin.upiPaymentStore') }}" enctype="multipart/form-data">
                    @csrf

                    <input type="hidden" name="user_scheme_id" id="user_scheme_id" value="{{ $selectedUserScheme->id ?? '' }}">
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Customer &amp; Enrollment <span class="text-danger">*</span></label>
                            <select id="enrollmentSelect" class="form-select" {{ $selectedUserScheme ? '' : 'required' }}>
                                <option value="">Select Customer Enrollment</option>
                                @foreach($ongoingEnrollments as $e)
                                    <option value="{{ $e->id }}" {{ $selectedUserScheme && $selectedUserScheme->id == $e->id ? 'selected' : '' }}>
                                        {{ $e->user ? trim($e->user->first_name . ' ' . $e->user->last_name) : 'N/A' }}
                                        ({{ $e->user->mobile_no ?? '-' }}) &mdash; {{ $e->scheme->plan_name ?? 'N/A' }}
                                        &mdash; Installment {{ $e->installments_paid + 1 }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" id="amountInput" class="form-control" required>
                            <small class="form-text text-muted" id="minAmountHint"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">UPI Transaction ID / UTR <span class="text-danger">*</span></label>
                            <input type="text" name="transaction_reference" class="form-control" maxlength="100" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Payment Screenshot (optional)</label>
                            <input type="file" name="screenshot" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.customer.schemes') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitPaymentBtn">
                            <i class="fa fa-qrcode"></i> Record UPI Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const enrollmentSelect = document.getElementById('enrollmentSelect');
        const userSchemeIdField = document.getElementById('user_scheme_id');
        const submitBtn = document.getElementById('submitPaymentBtn');
        const minAmountHint = document.getElementById('minAmountHint');
        const minAmountData = {!! $ongoingEnrollments->mapWithKeys(function ($e) {
            return [$e->id => $e->scheme->min_amount ?? null];
        })->toJson() !!};

        function showMinAmount(userSchemeId) {
            const minAmount = minAmountData[userSchemeId];
            minAmountHint.textContent = minAmount ? ('Minimum amount for this scheme: ₹' + Number(minAmount).toLocaleString('en-IN')) : '';
        }

        if (enrollmentSelect) {
            enrollmentSelect.addEventListener('change', function () {
                userSchemeIdField.value = this.value;
                showMinAmount(this.value);
            });

            if (enrollmentSelect.value) {
                showMinAmount(enrollmentSelect.value);
            }
        }

        document.getElementById('upiPaymentForm').addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Recording...';
        });
    });
    </script>

@endsection
