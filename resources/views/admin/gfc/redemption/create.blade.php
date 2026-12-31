@extends('admin.layouts.master')

@section('content')
    @push('styles')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.min.css">
    @endpush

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
            <h2>Golden Family Club — Points Redemption</h2>
        </div>

        @if($rules->isEmpty())
            <div class="alert alert-warning">
                <strong>No active redemption rules.</strong>
                Add one under Redemption Rules before processing a redemption.
            </div>
        @endif

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.gfc.redemption.store') }}" id="gfcRedemptionForm">
                    @csrf

                    {{-- One token per form render — a duplicate submit (double-click,
                         back/resubmit, network retry) is safely ignored instead of
                         redeeming points twice. --}}
                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Member (search by customer name, membership ID or mobile number) <span class="text-danger">*</span></label>
                            <select name="golden_family_member_id" id="memberSelect" class="form-control chosen-select" required>
                                <option value="">Select an active member</option>
                                @foreach($members as $member)
                                    <option value="{{ $member->id }}"
                                        {{ (old('golden_family_member_id') ?? $selectedMemberId) == $member->id ? 'selected' : '' }}>
                                        {{ $member->membership_code }} — {{ optional($member->customer)->customer_name }} ({{ optional($member->customer)->mobile_number }})
                                    </option>
                                @endforeach
                            </select>
                            @if($members->isEmpty())
                                <small class="text-muted">There are no active Golden Family Club members yet.</small>
                            @endif
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Available Points Balance</label>
                            <input type="text" id="balanceDisplay" class="form-control" readonly placeholder="Select a member">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label">Redemption Rule <span class="text-danger">*</span></label>
                            <select name="golden_family_redemption_rule_id" id="ruleSelect" class="form-control" required {{ $rules->isEmpty() ? 'disabled' : '' }}>
                                <option value="">Select a rule</option>
                                @foreach($rules as $rule)
                                    <option value="{{ $rule->id }}"
                                        data-points="{{ $rule->points_required }}"
                                        data-discount="{{ $rule->discount_amount }}"
                                        {{ old('golden_family_redemption_rule_id') == $rule->id ? 'selected' : '' }}>
                                        {{ number_format($rule->points_required) }} points → &#8377;{{ number_format($rule->discount_amount, 2) }} discount
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" id="ruleEligibility"></small>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Bill Reference</label>
                            <input type="text" name="bill_reference" value="{{ old('bill_reference') }}" class="form-control" maxlength="100" placeholder="Optional — the bill this discount applies to">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Original Purchase Amount (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="bill_amount" id="billAmount"
                                value="{{ old('bill_amount') }}" class="form-control" placeholder="Optional, for the payable-amount preview">
                        </div>
                    </div>

                    {{-- REDEMPTION PREVIEW — client-side only, for staff convenience.
                         The server independently revalidates the balance, the rule's
                         active status and recomputes everything under a row lock in
                         GoldenFamilyRedemptionController::store(); this preview is
                         never trusted or sent to the server as-is. --}}
                    <div class="alert alert-info mt-3" id="calcPreview" style="display:none;">
                        Points Redeemed: <strong id="previewPoints">0</strong> &mdash;
                        Discount: <strong>&#8377;<span id="previewDiscount">0</span></strong> &mdash;
                        Remaining Balance: <strong id="previewRemaining">0</strong>
                        <div id="payableLine" style="display:none;">
                            Payable Amount: &#8377;<span id="previewPayable">0</span>
                            (&#8377;<span id="previewBillAmount">0</span> &minus; &#8377;<span id="previewDiscount2">0</span>)
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.gfc.customers') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitBtn" {{ $rules->isEmpty() ? 'disabled' : '' }}>
                            <i class="fa fa-gift"></i> Confirm Redemption
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js"></script>
        <script>
            $('.chosen-select').chosen({ width: '100%', no_results_text: "No member found" });

            let currentBalance = null;

            function memberInfoUrl(id) {
                return '{{ url('admin/gfc/redemption/member') }}/' + id;
            }

            function updatePreview() {
                const ruleOpt = document.getElementById('ruleSelect').selectedOptions[0];
                const preview = document.getElementById('calcPreview');
                const submitBtn = document.getElementById('submitBtn');

                if (currentBalance === null || !ruleOpt || !ruleOpt.value) {
                    preview.style.display = 'none';
                    return;
                }

                const points = parseInt(ruleOpt.dataset.points, 10);
                const discount = parseFloat(ruleOpt.dataset.discount);
                const remaining = currentBalance - points;

                document.getElementById('previewPoints').textContent = points;
                document.getElementById('previewDiscount').textContent = discount.toFixed(2);
                document.getElementById('previewDiscount2').textContent = discount.toFixed(2);
                document.getElementById('previewRemaining').textContent = remaining;
                preview.style.display = 'block';

                const eligibility = document.getElementById('ruleEligibility');
                if (remaining < 0) {
                    eligibility.textContent = 'Insufficient balance for this rule.';
                    eligibility.className = 'text-danger';
                    submitBtn.disabled = true;
                } else {
                    eligibility.textContent = 'Eligible.';
                    eligibility.className = 'text-success';
                    submitBtn.disabled = false;
                }

                const billAmount = parseFloat(document.getElementById('billAmount').value);
                const payableLine = document.getElementById('payableLine');
                if (!isNaN(billAmount) && billAmount >= 0) {
                    document.getElementById('previewBillAmount').textContent = billAmount.toFixed(2);
                    document.getElementById('previewPayable').textContent = Math.max(billAmount - discount, 0).toFixed(2);
                    payableLine.style.display = 'block';
                } else {
                    payableLine.style.display = 'none';
                }
            }

            function loadMemberInfo() {
                const select = document.getElementById('memberSelect');
                const id = select.value;
                const balanceDisplay = document.getElementById('balanceDisplay');

                currentBalance = null;
                balanceDisplay.value = '';
                updatePreview();

                if (!id) {
                    return;
                }

                fetch(memberInfoUrl(id))
                    .then(r => r.json())
                    .then(data => {
                        currentBalance = data.balance;
                        balanceDisplay.value = data.balance + ' points';
                        updatePreview();
                    })
                    .catch(() => {
                        balanceDisplay.value = 'Unable to load';
                    });
            }

            $('#memberSelect').on('change', loadMemberInfo);
            document.getElementById('ruleSelect').addEventListener('change', updatePreview);
            document.getElementById('billAmount').addEventListener('input', updatePreview);

            loadMemberInfo();
        </script>
    @endpush
@endsection
