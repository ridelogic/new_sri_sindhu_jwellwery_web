@extends('admin.layouts.master')

@section('content')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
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
            <h2>Scheme Enrollment</h2>
        </div>

        @if($schemes->isEmpty())
            <div class="alert alert-warning">
                No active savings plans are available right now. Activate a plan under Scheme Management first.
            </div>
        @endif

        <div class="alert alert-warning d-none" id="noEligibleSchemesAlert">
            This customer is already enrolled in every available scheme.
        </div>

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.customers.enroll.store') }}" id="enrollForm">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Customer <span class="text-danger">*</span></label>
                            <select name="user_id" id="userSelect" class="form-select" required {{ $selectedUser ? 'disabled' : '' }}>
                                <option value="">Select Customer</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ $selectedUser && $selectedUser->id == $u->id ? 'selected' : '' }}>
                                        {{ trim($u->first_name . ' ' . $u->last_name) }} ({{ $u->mobile_no }})
                                    </option>
                                @endforeach
                            </select>
                            @if($selectedUser)
                                <input type="hidden" name="user_id" value="{{ $selectedUser->id }}">
                                <small class="text-muted">Pre-selected from Add Customer / Customer List.</small>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Savings Plan <span class="text-danger">*</span></label>
                            <select name="scheme_id" id="schemeSelect" class="form-select" required>
                                <option value="">Select Plan</option>
                                @foreach($schemes as $s)
                                    <option value="{{ $s->id }}">{{ $s->plan_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Enrollment Date</label>
                            <input type="text" class="form-control" readonly id="enrollmentDateDisplay">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Remarks (optional)</label>
                            <input type="text" name="admin_remarks" class="form-control" maxlength="1000">
                        </div>
                    </div>

                    {{-- PLAN DETAILS / CONFIRMATION PANEL --}}
                    <div class="card mt-4 d-none" id="planDetailsPanel">
                        <div class="card-header"><h5 class="mb-0">Confirm Enrollment</h5></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 mb-2"><span class="field-label d-block">Plan Name</span><span class="field-value d-block" id="pdName"></span></div>
                                <div class="col-md-4 mb-2"><span class="field-label d-block">Tenure</span><span class="field-value d-block" id="pdTenure"></span></div>
                                <div class="col-md-4 mb-2"><span class="field-label d-block">Saving Frequency</span><span class="field-value d-block" id="pdFrequency"></span></div>
                                <div class="col-md-4 mb-2"><span class="field-label d-block">Enrollment / Minimum Installment Amount</span><span class="field-value d-block" id="pdMinAmount"></span></div>
                                <div class="col-md-4 mb-2"><span class="field-label d-block">Maximum Amount</span><span class="field-value d-block" id="pdMaxAmount"></span></div>
                            </div>

                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="collect_payment_now" value="1" id="collectNow">
                                <label class="form-check-label" for="collectNow">
                                    Collect the first cash payment right after enrolling
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.customer.schemes') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="confirmEnrollBtn" disabled>
                            <i class="fa fa-check"></i> Confirm &amp; Enroll
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const plans = {!! $schemes->map(function ($s) {
            return [
                'id' => $s->id,
                'plan_name' => $s->plan_name,
                'tenure' => ($s->max_tenure ?? '-') . ' ' . $s->plan_tenure_unit,
                'frequency' => $s->saving_frequency ?? '-',
                'min_amount' => $s->min_amount ? ('₹' . number_format($s->min_amount, 2)) : '-',
                'max_amount' => $s->max_amount ? ('₹' . number_format($s->max_amount, 2)) : '-',
            ];
        })->values()->toJson() !!};

        // Scheme ids each customer is already enrolled in (any status) —
        // used only to hide schemes from the dropdown that enrollStore()'s
        // duplicate check would reject anyway. The server-side check is
        // still the real guard; this is purely a UX filter.
        const enrolledSchemeIdsByUser = {!! $enrolledSchemeIdsByUser->toJson() !!};

        const schemeSelect = document.getElementById('schemeSelect');
        const userSelect = document.getElementById('userSelect');
        const panel = document.getElementById('planDetailsPanel');
        const confirmBtn = document.getElementById('confirmEnrollBtn');
        const noEligibleAlert = document.getElementById('noEligibleSchemesAlert');
        const enrollmentDateDisplay = document.getElementById('enrollmentDateDisplay');

        const allSchemeOptionsHtml = schemeSelect.innerHTML;

        function setEnrollmentDateNow() {
            const options = {
                timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit',
                hour: '2-digit', minute: '2-digit', second: '2-digit'
            };
            enrollmentDateDisplay.value = new Intl.DateTimeFormat('en-GB', options).format(new Date());
        }

        function updateButtonState() {
            const userOk = userSelect.disabled ? true : !!userSelect.value;
            const schemeOk = !!schemeSelect.value;
            confirmBtn.disabled = !(userOk && schemeOk);
        }

        function filterSchemesForUser(userId) {
            const previousValue = schemeSelect.value;
            const alreadyEnrolled = (enrolledSchemeIdsByUser[userId] || []).map(String);

            schemeSelect.innerHTML = allSchemeOptionsHtml;
            Array.from(schemeSelect.options).forEach(function (opt) {
                if (opt.value && alreadyEnrolled.includes(opt.value)) {
                    opt.remove();
                }
            });

            const hasEligibleScheme = schemeSelect.options.length > 1; // more than the placeholder
            noEligibleAlert.classList.toggle('d-none', hasEligibleScheme);
            schemeSelect.disabled = !hasEligibleScheme;

            if (Array.from(schemeSelect.options).some(o => o.value === previousValue)) {
                schemeSelect.value = previousValue;
            } else {
                panel.classList.add('d-none');
            }
        }

        schemeSelect.addEventListener('change', function () {
            const plan = plans.find(p => String(p.id) === this.value);
            if (!plan) {
                panel.classList.add('d-none');
                updateButtonState();
                return;
            }
            document.getElementById('pdName').textContent = plan.plan_name;
            document.getElementById('pdTenure').textContent = plan.tenure;
            document.getElementById('pdFrequency').textContent = plan.frequency;
            document.getElementById('pdMinAmount').textContent = plan.min_amount;
            document.getElementById('pdMaxAmount').textContent = plan.max_amount;
            panel.classList.remove('d-none');
            updateButtonState();
        });

        userSelect.addEventListener('change', function () {
            filterSchemesForUser(this.value);
            updateButtonState();
        });

        setEnrollmentDateNow();

        if (userSelect.disabled && userSelect.value) {
            // Pre-selected customer (opened from Add Customer, Customer List or Customer Profile).
            filterSchemesForUser(userSelect.value);
        }

        updateButtonState();
    });
    </script>

@endsection
