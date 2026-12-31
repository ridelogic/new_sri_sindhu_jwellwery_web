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
            <h2>Golden Family Club — Record Purchase</h2>
        </div>

        @if(is_null($rewardPercentage))
            <div class="alert alert-warning">
                <strong>Global reward percentage is not configured yet.</strong>
                Ask the Super Admin to set it under Reward Settings before recording a purchase.
            </div>
        @endif

        <div class="card scheme-filter-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.gfc.purchases.store') }}" id="gfcPurchaseForm">
                    @csrf

                    {{-- One token per form render: a double-click, browser back/resubmit
                         or network retry resends the SAME token and is safely ignored
                         as a duplicate instead of recording the purchase twice. --}}
                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Member (search by customer name or mobile number) <span class="text-danger">*</span></label>
                            <select name="golden_family_member_id" id="memberSelect" class="form-control chosen-select" required>
                                <option value="">Select an active member</option>
                                @foreach($members as $member)
                                    <option value="{{ $member->id }}"
                                        data-mobile="{{ optional($member->customer)->mobile_number }}"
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
                            <label class="form-label">Customer Mobile Number</label>
                            <input type="text" id="mobileDisplay" class="form-control" readonly placeholder="Auto-filled from member">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Bill Number <span class="text-danger">*</span></label>
                            <input type="text" name="bill_number" value="{{ old('bill_number') }}" class="form-control" maxlength="100" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Purchase Amount (&#8377;) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="purchase_amount" id="purchaseAmount"
                                value="{{ old('purchase_amount') }}" class="form-control" required
                                {{ is_null($rewardPercentage) ? 'disabled' : '' }}>
                        </div>
                    </div>

                    {{-- CALCULATION PREVIEW — client-side only, for staff convenience.
                         The server independently recalculates points_awarded in
                         GoldenFamilyPurchaseController::store() from the global
                         reward percentage at the moment of saving; this preview is
                         never trusted or sent to the server as-is. --}}
                    <div class="alert alert-info mt-3" id="calcPreview" style="display:none;">
                        Reward Percentage: <strong id="previewPct">0</strong>% &mdash;
                        Estimated Points: <strong id="previewPoints">0</strong>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('admin.gfc.customers') }}" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn btn-primary" {{ is_null($rewardPercentage) ? 'disabled' : '' }}>
                            <i class="fa fa-receipt"></i> Record Purchase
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
            $('.chosen-select').chosen({
                width: '100%',
                no_results_text: "No member found"
            });

            const rewardPercentage = {{ $rewardPercentage !== null ? (float) $rewardPercentage : 'null' }};

            function updateMobileDisplay() {
                const selected = document.getElementById('memberSelect').selectedOptions[0];
                document.getElementById('mobileDisplay').value = selected ? (selected.dataset.mobile || '') : '';
            }

            function updatePreview() {
                const amount = parseFloat(document.getElementById('purchaseAmount').value);
                const preview = document.getElementById('calcPreview');

                if (rewardPercentage === null || isNaN(amount) || amount <= 0) {
                    preview.style.display = 'none';
                    return;
                }

                const points = Math.floor(amount * rewardPercentage / 100);
                document.getElementById('previewPct').textContent = rewardPercentage;
                document.getElementById('previewPoints').textContent = points;
                preview.style.display = 'block';
            }

            $('#memberSelect').on('change', updateMobileDisplay);
            document.getElementById('purchaseAmount').addEventListener('input', updatePreview);

            updateMobileDisplay();
            updatePreview();
        </script>
    @endpush
@endsection
