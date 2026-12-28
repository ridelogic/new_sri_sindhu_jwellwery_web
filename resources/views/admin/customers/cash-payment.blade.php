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

    @php
        $goldSellingPrice = \App\Models\SiteInfo::latest()->value('gold_selling_price');
        $goldRateMissing = !$goldSellingPrice || $goldSellingPrice <= 0;
    @endphp

    @if($goldRateMissing)
        <div class="alert alert-danger">
            <strong>Gold Selling Price is not configured.</strong>
            Cash payments cannot be recorded until the Super Admin sets it under
            Dashboard &rarr; Mobile App Rates &amp; Banner &rarr; Gold Selling Price. No payment will be
            accepted with a guessed or zero rate.
        </div>
    @endif

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>Cash Payment Entry</h2>
        </div>

        @if($ongoingEnrollments->isEmpty())
            <div class="alert alert-warning">
                No ongoing scheme enrollments found. Enroll a customer first under Scheme Enrollment.
            </div>
        @endif

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form id="cashPaymentForm" method="POST" action="{{ route('admin.payByShop') }}">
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

                        <div class="col-md-4">
                            <label class="form-label">Credited Gold (grams)</label>
                            <input type="text" id="gramsInput" class="form-control" readonly>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Payment Date &amp; Time</label>
                            <input type="text" name="paid_at" id="paid_at" class="form-control" readonly>
                        </div>

                        <div class="col-md-4 d-none" id="earlyExitContainer">
                            <label class="form-label d-block">&nbsp;</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="early_exit" id="early_exit_checkbox" value="1">
                                <label class="form-check-label text-warning">Early Exit</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.customer.schemes') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitPaymentBtn" {{ $goldRateMissing ? 'disabled' : '' }}>
                            <i class="fa fa-money-bill-wave"></i> Record Cash Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const goldRate = {{ \App\Models\SiteInfo::latest()->value('gold_selling_price') ?? 0 }};
        const amountInput = document.getElementById('amountInput');
        const gramsInput = document.getElementById('gramsInput');
        const enrollmentSelect = document.getElementById('enrollmentSelect');
        const userSchemeIdField = document.getElementById('user_scheme_id');
        const earlyExitContainer = document.getElementById('earlyExitContainer');
        const earlyExitCheckbox = document.getElementById('early_exit_checkbox');
        const submitBtn = document.getElementById('submitPaymentBtn');
        const earlyExitData = {!! $ongoingEnrollments->mapWithKeys(function ($e) {
            return [$e->id => strtolower(trim($e->scheme->early_exit_allowed ?? 'no'))];
        })->toJson() !!};
        const minAmountData = {!! $ongoingEnrollments->mapWithKeys(function ($e) {
            return [$e->id => $e->scheme->min_amount ?? null];
        })->toJson() !!};
        const minAmountHint = document.getElementById('minAmountHint');

        function setPaidAtNow() {
            const options = {
                timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit',
                hour: '2-digit', minute: '2-digit', second: '2-digit'
            };
            document.getElementById('paid_at').value = new Intl.DateTimeFormat('en-GB', options).format(new Date());
        }

        if (enrollmentSelect) {
            enrollmentSelect.addEventListener('change', function () {
                userSchemeIdField.value = this.value;
                earlyExitCheckbox.checked = false;
                const earlyValue = earlyExitData[this.value] || 'no';
                earlyExitContainer.classList.toggle('d-none', earlyValue !== 'yes');
                const minAmount = minAmountData[this.value];
                minAmountHint.textContent = minAmount ? ('Minimum amount for this scheme: ₹' + Number(minAmount).toLocaleString('en-IN')) : '';
                setPaidAtNow();
            });
        }

        amountInput.addEventListener('input', function () {
            const amount = parseFloat(this.value);
            gramsInput.value = (!isNaN(amount) && goldRate > 0) ? (amount / goldRate).toFixed(6) : '';
        });

        if (enrollmentSelect && enrollmentSelect.value) {
            const minAmount = minAmountData[enrollmentSelect.value];
            minAmountHint.textContent = minAmount ? ('Minimum amount for this scheme: ₹' + Number(minAmount).toLocaleString('en-IN')) : '';
        }

        document.getElementById('cashPaymentForm').addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Recording...';
        });

        setPaidAtNow();
    });
    </script>

@endsection
