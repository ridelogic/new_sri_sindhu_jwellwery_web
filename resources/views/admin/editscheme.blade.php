@extends('admin.layouts.master')

@section('content')
    <div class="container mt-5">

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header">
                <h5 class="mb-0">Edit Scheme</h5>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('admin.schemes.update', $scheme->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">

                        {{-- Plan Name --}}
                        <div class="col-md-6">
                            <label class="form-label">Plan Name</label>
                            <input type="text" name="plan_name" class="form-control" value="{{ $scheme->plan_name }}"
                                required>
                        </div>

                        {{-- Scheme Type --}}
                        <div class="col-md-6">
                            <label class="form-label">Scheme Type</label>
                            <select name="scheme_type" id="scheme_type" class="form-select" required>
                                <option value="Saving" {{ $scheme->scheme_type == 'Saving' ? 'selected' : '' }}>Saving
                                </option>
                                <option value="Exchange" {{ $scheme->scheme_type == 'Exchange' ? 'selected' : '' }}>Exchange
                                </option>
                                <option value="Investment" {{ $scheme->scheme_type == 'Investment' ? 'selected' : '' }}>
                                    Investment
                                </option>
                            </select>
                        </div>

                        {{-- Exchange Type --}}
                        <div class="col-md-6" id="exchange_type_div">
                            <label class="form-label">Exchange Type</label>
                            <select name="exchange_type" class="form-select">
                                <option value="">Select</option>
                                <option value="Gold" {{ $scheme->exchange_type == 'Gold' ? 'selected' : '' }}>Gold</option>
                                <option value="Cash" {{ $scheme->exchange_type == 'Cash' ? 'selected' : '' }}>Cash</option>
                            </select>
                        </div>

                        {{-- Saving Frequency --}}
                        <div class="col-md-6">
                            <label class="form-label">Saving Frequency</label>
                            <select name="saving_frequency" class="form-select" required>
                                <option value="Daily" {{ $scheme->saving_frequency == 'Daily' ? 'selected' : '' }}>
                                    Daily — customer pays once a day
                                </option>
                                <option value="Weekly" {{ $scheme->saving_frequency == 'Weekly' ? 'selected' : '' }}>
                                    Weekly — customer pays once a week
                                </option>
                                <option value="Monthly" {{ $scheme->saving_frequency == 'Monthly' ? 'selected' : '' }}>
                                    Monthly — customer pays once a month
                                </option>
                            </select>
                        </div>

                        {{-- Plan Tenure Unit --}}
                        <div class="col-md-6">
                            <label class="form-label">Plan Tenure Unit</label>
                            <select name="plan_tenure_unit" id="plan_tenure_unit" class="form-select" required>
                                <option value="Weeks" {{ $scheme->plan_tenure_unit == 'Weeks' ? 'selected' : '' }}>Weeks
                                </option>
                                <option value="Months" {{ $scheme->plan_tenure_unit == 'Months' ? 'selected' : '' }}>Months
                                </option>
                                <option value="Unlimited" {{ $scheme->plan_tenure_unit == 'Unlimited' ? 'selected' : '' }}>
                                    Unlimited</option>
                            </select>
                        </div>

                        {{-- Plan Tenure (duration) --}}
                        <div class="col-md-6" id="plan_tenure_div">
                            <label class="form-label" id="planTenureLabel">Plan Duration</label>
                            <input type="number" name="plan_tenure" class="form-control" min="1"
                                value="{{ $scheme->plan_tenure }}">
                            <small class="form-text text-muted">
                                Overall length of the scheme — different from "Maximum Tenure" below, which caps the number of installments.
                            </small>
                        </div>

                        {{-- Max Tenure --}}
                        <div class="col-md-6" id="max_tenure_div">
                            <label class="form-label">Maximum Tenure</label>
                            <input type="number" name="max_tenure" class="form-control" value="{{ $scheme->max_tenure }}">
                        </div>

                        {{-- Amounts --}}
                        <div class="col-md-6" id="min_amount_div">
                            <label class="form-label">Minimum Amount (₹)</label>
                            <input type="number" name="min_amount" class="form-control" value="{{ $scheme->min_amount }}">
                        </div>

                        <div class="col-md-6" id="max_amount_div">
                            <label class="form-label">Maximum Amount (₹) — optional, leave blank for no maximum</label>
                            <input type="number" name="max_amount" class="form-control" value="{{ $scheme->max_amount }}">
                        </div>

                        {{-- Gold Amounts (Exchange) --}}
                        <div class="col-md-6 exchange-only" id="min_gold_div">
                            <label class="form-label">Minimum Gold (grams)</label>
                            <input type="number" step="0.001" name="min_gold" class="form-control"
                                value="{{ $scheme->min_gold }}">
                        </div>

                        <div class="col-md-6 exchange-only" id="max_gold_div">
                            <label class="form-label">Maximum Gold (grams)</label>
                            <input type="number" step="0.001" name="max_gold" class="form-control"
                                value="{{ $scheme->max_gold }}">
                        </div>



                        {{-- Output Type --}}
                        <div class="col-md-6">
                            <label class="form-label">Output Type</label>
                            <select name="output_type" class="form-select" required>
                                <option value="Gold" {{ $scheme->output_type == 'Gold' ? 'selected' : '' }}>Gold</option>
                                <option value="Cash" {{ $scheme->output_type == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Anyone" {{ $scheme->output_type == 'Anyone' ? 'selected' : '' }}>Anyone
                                </option>
                            </select>
                        </div>

                        {{-- Bonus --}}
                        <div class="col-md-6">
                            <label class="form-label">Bonus Applicable</label>
                            <select name="bonus_applicable" id="bonus_applicable" class="form-select">
                                <option value="No" {{ $scheme->bonus_applicable == 'No' ? 'selected' : '' }}>No</option>
                                <option value="Yes" {{ $scheme->bonus_applicable == 'Yes' ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="bonus_type_div">
                            <label class="form-label">Bonus Type</label>
                            <select name="bonus_type" id="bonus_type" class="form-select">
                                <option value="Gift" {{ $scheme->bonus_type == 'Gift' ? 'selected' : '' }}>Gift</option>
                                <option value="Discount on Wastage" {{ $scheme->bonus_type == 'Discount on Wastage' ? 'selected' : '' }}>
                                    Discount on Wastage
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6" id="bonus_value_div">
                            <label class="form-label">Bonus Value (%)</label>
                            <input type="number" name="bonus_value" class="form-control" value="{{ $scheme->bonus_value }}">
                        </div>

                        {{-- Bonus Gift Description --}}
                        <div class="col-md-6" id="bonus_gift_div" style="display:none;">
                            <label class="form-label">Gift Description</label>
                            <input type="text" name="gift_description" class="form-control"
                                value="{{ old('gift_description', $scheme->gift_description) }}">
                        </div>


                        {{-- Early Exit --}}
                        <div class="col-md-6">
                            <label class="form-label">Early Exit Allowed</label>
                            <select name="early_exit_allowed" id="early_exit_allowed" class="form-select">
                                <option value="No" {{ $scheme->early_exit_allowed == 'No' ? 'selected' : '' }}>No</option>
                                <option value="Yes" {{ $scheme->early_exit_allowed == 'Yes' ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="lockin_div">
                            <label class="form-label">Lock-in Period</label>
                            <input type="number" name="lock_in_period" class="form-control"
                                value="{{ $scheme->lock_in_period }}">
                        </div>

                        {{-- Status --}}
                        <div class="col-md-6">
                            <label class="form-label">Plan Status</label>
                            <select name="plan_status" class="form-select">
                                <option value="Active" {{ $scheme->plan_status == 'Active' ? 'selected' : '' }}>Active
                                </option>
                                <option value="Inactive" {{ $scheme->plan_status == 'Inactive' ? 'selected' : '' }}>Inactive
                                </option>
                            </select>
                        </div>

                    </div>

                    <div class="mt-4 text-end">
                        <button class="btn btn-primary px-4">Update Scheme</button>
                        <a href="{{ url('admin/schemes') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const schemeType = document.getElementById('scheme_type');
            const exchangeType = document.querySelector('[name="exchange_type"]');
            const exchangeDiv = document.getElementById('exchange_type_div');

            const amountDivs = [
                document.getElementById('min_amount_div'),
                document.getElementById('max_amount_div')
            ];

            const goldDivs = [
                document.getElementById('min_gold_div'),
                document.getElementById('max_gold_div')
            ];

            const amountInputs = document.querySelectorAll(
                '[name="min_amount"], [name="max_amount"]'
            );

            const goldInputs = document.querySelectorAll(
                '[name="min_gold"], [name="max_gold"]'
            );

            const tenureUnit = document.getElementById('plan_tenure_unit');
            const maxTenureDiv = document.getElementById('max_tenure_div');
            const planTenureDiv = document.getElementById('plan_tenure_div');
            const planTenureLabel = document.getElementById('planTenureLabel');
            const planTenureInput = document.querySelector('[name="plan_tenure"]');

            const bonusApplicable = document.getElementById('bonus_applicable');
            const bonusType = document.getElementById('bonus_type');
            const bonusTypeDiv = document.getElementById('bonus_type_div');
            const bonusValueDiv = document.getElementById('bonus_value_div');
            const bonusGiftDiv = document.getElementById('bonus_gift_div');

            const earlyExit = document.getElementById('early_exit_allowed');
            const lockinDiv = document.getElementById('lockin_div');

            function hideAmount() {
                amountDivs.forEach(div => div.style.display = 'none');
                amountInputs.forEach(i => i.disabled = true);
            }

            function showAmount() {
                amountDivs.forEach(div => div.style.display = 'block');
                amountInputs.forEach(i => i.disabled = false);
            }

            function hideGold() {
                goldDivs.forEach(div => div.style.display = 'none');
                goldInputs.forEach(i => i.disabled = true);
            }

            function showGold() {
                goldDivs.forEach(div => div.style.display = 'block');
                goldInputs.forEach(i => i.disabled = false);
            }

            function toggleSchemeType() {
                if (schemeType.value === 'Exchange') {
                    exchangeDiv.style.display = 'block';
                    toggleExchangeType();
                } else {
                    exchangeDiv.style.display = 'none';
                    showAmount();
                    hideGold();
                }
            }

            function toggleExchangeType() {
                const type = exchangeType.value;

                if (type === 'Gold') {
                    hideAmount();
                    showGold();
                } else if (type === 'Cash' || type === 'Amount') {
                    showAmount();
                    hideGold();
                } else if (type === 'Both') {
                    showAmount();
                    showGold();
                }
            }

            function toggleTenure() {
                const unlimited = tenureUnit.value === 'Unlimited';
                maxTenureDiv.style.display = unlimited ? 'none' : 'block';
                planTenureDiv.style.display = unlimited ? 'none' : 'block';
                planTenureInput.disabled = unlimited;
                planTenureLabel.innerText = `Plan Duration (${tenureUnit.value})`;
            }

            function toggleBonus() {
                if (bonusApplicable.value === 'Yes') {
                    bonusTypeDiv.style.display = 'block';

                    bonusValueDiv.style.display =
                        bonusType.value === 'Discount on Wastage' || bonusType.value === 'Both'
                            ? 'block'
                            : 'none';

                    bonusGiftDiv.style.display =
                        bonusType.value === 'Gift' || bonusType.value === 'Both'
                            ? 'block'
                            : 'none';
                } else {
                    bonusTypeDiv.style.display = 'none';
                    bonusValueDiv.style.display = 'none';
                    bonusGiftDiv.style.display = 'none';
                }
            }

            function toggleLockin() {
                lockinDiv.style.display = earlyExit.value === 'Yes' ? 'block' : 'none';
            }

            schemeType.addEventListener('change', toggleSchemeType);
            exchangeType.addEventListener('change', toggleExchangeType);
            tenureUnit.addEventListener('change', toggleTenure);
            bonusApplicable.addEventListener('change', toggleBonus);
            bonusType.addEventListener('change', toggleBonus);
            earlyExit.addEventListener('change', toggleLockin);

            // INITIAL LOAD (critical for edit page)
            toggleSchemeType();
            toggleTenure();
            toggleBonus();
            toggleLockin();
        });
    </script>


@endsection