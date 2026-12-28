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

    @php
        $goldSellingPrice = \App\Models\SiteInfo::latest()->value('gold_selling_price');
        $goldRateMissing = !$goldSellingPrice || $goldSellingPrice <= 0;
    @endphp

    @if($goldRateMissing)
        <div class="alert alert-danger">
            <strong>Gold Selling Price is not configured.</strong>
            Cash payments cannot be recorded until the Super Admin sets it under
            Dashboard &rarr; Mobile App Rates &amp; Banner &rarr; Gold Selling Price. UPI entries are unaffected
            (gold is only credited later, on approval).
        </div>
    @endif

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>Add Payment</h2>
        </div>

        @if($ongoingEnrollments->isEmpty())
            <div class="alert alert-warning">
                No ongoing scheme enrollments found. Enroll a customer first under Scheme Enrollment.
            </div>
        @endif

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form id="addPaymentForm" method="POST" action="{{ route('admin.payByShop') }}" enctype="multipart/form-data">
                    @csrf

                    <input type="hidden" name="user_scheme_id" id="user_scheme_id" value="{{ $selectedUserScheme->id ?? '' }}">
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                    <div class="row g-3">

                        <!-- CUSTOMER (searchable) -->
                        <div class="col-md-6">
                            <label class="form-label">Customer <span class="text-danger">*</span></label>
                            <input type="text" id="customerSearch" class="form-control mb-1" placeholder="Type to search customer...">
                            <select id="customerSelect" class="form-select" required>
                                <option value="">Select Customer</option>
                            </select>
                        </div>

                        <!-- SCHEME (depends on customer) -->
                        <div class="col-md-6">
                            <label class="form-label">Scheme <span class="text-danger">*</span></label>
                            <select id="schemeSelect" class="form-select" required disabled>
                                <option value="">Select Customer First</option>
                            </select>
                            <small class="form-text text-muted" id="minAmountHint"></small>
                        </div>

                        <!-- AMOUNT -->
                        <div class="col-md-4">
                            <label class="form-label">Payment Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" id="amountInput" class="form-control" required>
                        </div>

                        <!-- PAYMENT METHOD -->
                        <div class="col-md-4">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select id="paymentMethodSelect" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="upi">UPI</option>
                            </select>
                        </div>

                        <!-- PAYMENT DATE -->
                        <div class="col-md-4">
                            <label class="form-label">Payment Date &amp; Time</label>
                            <input type="text" id="paidAtDisplay" class="form-control" readonly>
                        </div>

                        <!-- CASH-ONLY FIELDS -->
                        <div class="col-md-4 method-field method-field-cash">
                            <label class="form-label">Credited Gold (grams)</label>
                            <input type="text" id="gramsInput" class="form-control" readonly>
                        </div>

                        <div class="col-md-4 method-field method-field-cash d-none" id="earlyExitContainer">
                            <label class="form-label d-block">&nbsp;</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="early_exit" id="early_exit_checkbox" value="1">
                                <label class="form-check-label text-warning">Early Exit</label>
                            </div>
                        </div>

                        <!-- UPI-ONLY FIELDS -->
                        <div class="col-md-6 method-field method-field-upi d-none">
                            <label class="form-label">UPI Transaction ID / UTR <span class="text-danger">*</span></label>
                            <input type="text" name="transaction_reference" id="transactionReferenceInput" class="form-control" maxlength="100">
                        </div>

                        <div class="col-md-6 method-field method-field-upi d-none">
                            <label class="form-label">Payment Screenshot (optional)</label>
                            <input type="file" name="screenshot" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>

                        <!-- REMARKS -->
                        <div class="col-md-12">
                            <label class="form-label">Remarks (optional)</label>
                            <input type="text" name="entry_remarks" class="form-control" maxlength="500">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.customer.schemes') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitPaymentBtn">
                            <i class="fa fa-money-bill-wave"></i> Record Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const goldRate = {{ $goldSellingPrice ?? 0 }};

        const form = document.getElementById('addPaymentForm');
        const customerSearch = document.getElementById('customerSearch');
        const customerSelect = document.getElementById('customerSelect');
        const schemeSelect = document.getElementById('schemeSelect');
        const userSchemeIdField = document.getElementById('user_scheme_id');
        const amountInput = document.getElementById('amountInput');
        const gramsInput = document.getElementById('gramsInput');
        const paidAtDisplay = document.getElementById('paidAtDisplay');
        const paymentMethodSelect = document.getElementById('paymentMethodSelect');
        const earlyExitContainer = document.getElementById('earlyExitContainer');
        const earlyExitCheckbox = document.getElementById('early_exit_checkbox');
        const transactionReferenceInput = document.getElementById('transactionReferenceInput');
        const minAmountHint = document.getElementById('minAmountHint');
        const submitBtn = document.getElementById('submitPaymentBtn');

        const cashRoute = {!! json_encode(route('admin.payByShop')) !!};
        const upiRoute = {!! json_encode(route('admin.upiPaymentStore')) !!};

        // One entry per ongoing enrollment: {userSchemeId, userId, customerLabel, schemeLabel, minAmount, earlyExitAllowed}
        const enrollments = {!! $ongoingEnrollments->map(function ($e) {
            return [
                'userSchemeId' => $e->id,
                'userId' => $e->user_id,
                'customerLabel' => trim(($e->user->first_name ?? '') . ' ' . ($e->user->last_name ?? '')) . ' (' . ($e->user->mobile_no ?? '-') . ')',
                'schemeLabel' => ($e->scheme->plan_name ?? 'N/A') . ' — Installment ' . ($e->installments_paid + 1),
                'minAmount' => $e->scheme->min_amount ?? null,
                'earlyExitAllowed' => strtolower(trim($e->scheme->early_exit_allowed ?? 'no')) === 'yes',
            ];
        })->values()->toJson() !!};

        // Unique customers, in first-seen order.
        const customers = [];
        const seenUserIds = {};
        enrollments.forEach(function (e) {
            if (!seenUserIds[e.userId]) {
                seenUserIds[e.userId] = true;
                customers.push({ userId: e.userId, label: e.customerLabel });
            }
        });

        function populateCustomerSelect(filterText) {
            const filter = (filterText || '').toLowerCase();
            customerSelect.innerHTML = '<option value="">Select Customer</option>';
            customers
                .filter(function (c) { return c.label.toLowerCase().includes(filter); })
                .forEach(function (c) {
                    const opt = document.createElement('option');
                    opt.value = c.userId;
                    opt.textContent = c.label;
                    customerSelect.appendChild(opt);
                });
        }

        function populateSchemeSelect(userId) {
            schemeSelect.innerHTML = '';
            userSchemeIdField.value = '';
            minAmountHint.textContent = '';

            const matches = enrollments.filter(function (e) { return String(e.userId) === String(userId); });

            if (!userId || matches.length === 0) {
                schemeSelect.innerHTML = '<option value="">Select Customer First</option>';
                schemeSelect.disabled = true;
                earlyExitContainer.classList.add('d-none');
                return;
            }

            schemeSelect.disabled = false;
            schemeSelect.innerHTML = '<option value="">Select Scheme</option>';
            matches.forEach(function (e) {
                const opt = document.createElement('option');
                opt.value = e.userSchemeId;
                opt.textContent = e.schemeLabel;
                opt.dataset.minAmount = e.minAmount ?? '';
                opt.dataset.earlyExit = e.earlyExitAllowed ? '1' : '0';
                schemeSelect.appendChild(opt);
            });

            if (matches.length === 1) {
                schemeSelect.value = matches[0].userSchemeId;
                schemeSelect.dispatchEvent(new Event('change'));
            }
        }

        function setPaidAtNow() {
            const options = {
                timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit',
                hour: '2-digit', minute: '2-digit', second: '2-digit'
            };
            paidAtDisplay.value = new Intl.DateTimeFormat('en-GB', options).format(new Date());
        }

        function updateMethodFields() {
            const isUpi = paymentMethodSelect.value === 'upi';

            document.querySelectorAll('.method-field-upi').forEach(function (el) {
                el.classList.toggle('d-none', !isUpi);
            });
            document.querySelectorAll('.method-field-cash').forEach(function (el) {
                el.classList.toggle('d-none', isUpi);
            });

            transactionReferenceInput.required = isUpi;
            transactionReferenceInput.disabled = !isUpi;

            if (isUpi) {
                earlyExitContainer.classList.add('d-none');
                earlyExitCheckbox.checked = false;
            } else {
                const selectedOption = schemeSelect.options[schemeSelect.selectedIndex];
                const earlyExit = selectedOption && selectedOption.dataset.earlyExit === '1';
                earlyExitContainer.classList.toggle('d-none', !earlyExit);
            }

            form.action = isUpi ? upiRoute : cashRoute;
        }

        customerSearch.addEventListener('input', function () {
            populateCustomerSelect(this.value);
        });

        customerSelect.addEventListener('change', function () {
            populateSchemeSelect(this.value);
        });

        schemeSelect.addEventListener('change', function () {
            userSchemeIdField.value = this.value;
            const selectedOption = this.options[this.selectedIndex];
            const minAmount = selectedOption ? selectedOption.dataset.minAmount : '';
            minAmountHint.textContent = minAmount ? ('Minimum amount for this scheme: ₹' + Number(minAmount).toLocaleString('en-IN')) : '';
            updateMethodFields();
        });

        paymentMethodSelect.addEventListener('change', updateMethodFields);

        amountInput.addEventListener('input', function () {
            const amount = parseFloat(this.value);
            gramsInput.value = (!isNaN(amount) && goldRate > 0) ? (amount / goldRate).toFixed(6) : '';
        });

        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Recording...';
        });

        // Initial population, with optional pre-selection (?user_scheme_id= or ?user_id=).
        populateCustomerSelect('');
        setPaidAtNow();
        updateMethodFields();

        @if($selectedUserScheme)
            customerSelect.value = '{{ $selectedUserScheme->user_id }}';
            populateSchemeSelect('{{ $selectedUserScheme->user_id }}');
            schemeSelect.value = '{{ $selectedUserScheme->id }}';
            schemeSelect.dispatchEvent(new Event('change'));
        @endif
    });
    </script>

@endsection
