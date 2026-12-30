@extends('admin.layouts.master')

@section('content')
    <div class="container mt-5">

        <!-- Back Button -->
        <div class="mb-3">
            <a href="{{ route('admin.schemes') }}" class="btn btn-back">
                <i class="fa fa-arrow-left"></i> Back to Schemes
            </a>
        </div>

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
            <div class="card-header text-white">
                <h5 class="mb-0">Add Saving Scheme</h5>
            </div>

            <div class="card-body">

                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.schemes.store') }}" id="addSchemeForm">
                    @csrf

                    <div class="row g-3">

                        {{-- Plan Name --}}
                        <div class="col-md-6">
                            <label class="form-label">Plan Name</label>
                            <input type="text" name="plan_name" class="form-control" required>
                        </div>

                        {{-- scheme type --}}
                        <div class="col-md-6">
                            <label class="form-label">Scheme Type</label>
                            <select name="scheme_type" id="scheme_type" class="form-select">
                                <option value="Saving">Saving</option>
                                <option value="Exchange">Exchange</option>
                            </select>
                        </div>

                        {{-- exchange type --}}
                        <div class="col-md-6" id="exchange_type_div" style="display:none;">
                            <label class="form-label">Exchange Type</label>
                            <select name="exchange_type" class="form-select">
                                <option value="Gold">Gold</option>
                                <option value="Amount">Amount</option>
                                <option value="Both">Both</option>
                            </select>
                        </div>


                        {{-- Saving Frequency --}}
                        <div class="col-md-6">
                            <label class="form-label">Saving Frequency</label>
                            <select name="saving_frequency" class="form-select" required>
                                <option value="Daily">Daily — customer pays once a day</option>
                                <option value="Weekly">Weekly — customer pays once a week</option>
                                <option value="Monthly" selected>Monthly — customer pays once a month</option>
                            </select>
                        </div>

                        {{-- Plan Tenure UNIT --}}
                        <div class="col-md-6">
                            <label class="form-label">Plan Tenure Unit</label>
                            <select name="plan_tenure_unit" id="plan_tenure_unit" class="form-select" required>
                                <option value="Days">Days</option>
                                <option value="Weeks">Weeks</option>
                                <option value="Months" selected>Months</option>
                                <option value="Years">Years</option>
                                <option value="Unlimited">Unlimited</option>
                            </select>
                        </div>

                        {{-- Plan Tenure (duration) --}}
                        <div class="col-md-6" id="plan_tenure_div">
                            <label class="form-label" id="planTenureLabel">
                                Plan Duration (Months)
                            </label>
                            <input type="number" name="plan_tenure" class="form-control" min="1">
                            <small class="form-text text-muted">
                                Overall length of the scheme — different from "Maximum Tenure Allowed" below, which caps the number of installments.
                            </small>
                        </div>

                        {{-- Max Tenure --}}
                        <div class="col-md-6">
                            <label class="form-label" id="maxTenureLabel">
                                Maximum Tenure Allowed (Months)
                            </label>
                            <input type="number" name="max_tenure" class="form-control">
                        </div>

                        {{-- Min / Max Amount --}}
                        <div class="col-md-6 saving-only" id="min_amount_div">
                            <label class="form-label">Minimum Amount (₹)</label>
                            <input type="number" name="min_amount" class="form-control">
                        </div>

                        <div class="col-md-6 saving-only" id="max_amount_div">
                            <label class="form-label">Maximum Amount (₹) — optional, leave blank for no maximum</label>
                            <input type="number" name="max_amount" class="form-control">
                        </div>

                        {{-- Min / Max Gold (Exchange only) --}}
                        <div class="col-md-6 exchange-only" id="min_gold_div" style="display:none;">
                            <label class="form-label">Minimum Gold (grams)</label>
                            <input type="number" step="0.001" name="min_gold" class="form-control">
                        </div>

                        <div class="col-md-6 exchange-only" id="max_gold_div" style="display:none;">
                            <label class="form-label">Maximum Gold (grams)</label>
                            <input type="number" step="0.001" name="max_gold" class="form-control">
                        </div>



                        {{-- output type --}}
                        <div class="col-md-6">
                            <label class="form-label">Output</label>
                            <select name="output_type" class="form-select">
                                <option value="Money">Money</option>
                                <option value="Gold">Gold</option>
                                <option value="Anyone">Anyone</option>
                            </select>
                        </div>


                        {{-- Bonus Applicable --}}
                        <div class="col-md-6">
                            <label class="form-label">Bonus Applicable</label>
                            <select name="bonus_applicable" id="bonus_applicable" class="form-select">
                                <option value="No">No</option>
                                <option value="Yes">Yes</option>
                            </select>
                        </div>

                        {{-- Bonus Type --}}
                        <div class="col-md-6" id="bonus_type_div" style="display:none;">
                            <label class="form-label">Bonus Type</label>
                            <select name="bonus_type" id="bonus_type" class="form-select">
                                <option value="">Select</option>
                                <option value="Gift">Gift</option>
                                <option value="Discount on Wastage">Discount on Wastage</option>
                                <option value="Both">Both</option>
                            </select>
                        </div>

                        {{-- Bonus Value --}}
                        <div class="col-md-6" id="bonus_value_div" style="display:none;">
                            <label class="form-label">Bonus Value (%)</label>
                            <input type="number" name="bonus_value" class="form-control">
                        </div>

                        {{-- Bonus gift Value --}}
                        <div class="col-md-6" id="gift_description_div" style="display: none;">
                            <label class="form-label">Gift Description</label>
                            <input type="text" name="gift_description" class="form-control"
                                placeholder="Enter gift details (e.g., Silver Coin)">
                        </div>


                        {{-- Early Exit --}}
                        <div class="col-md-6">
                            <label class="form-label">Early Exit Allowed</label>
                            <select name="early_exit_allowed" id="early_exit_allowed" class="form-select">
                                <option value="No">No</option>
                                <option value="Yes">Yes</option>
                            </select>
                        </div>

                        {{-- Lock-in --}}
                        <div class="col-md-6" id="lockin_div" style="display:none;">
                            <label class="form-label" id="lockinLabel">
                                Lock-in Period (Months)
                            </label>
                            <input type="number" name="lock_in_period" class="form-control">
                        </div>

                        {{-- Plan Status --}}
                        <div class="col-md-6">
                            <label class="form-label">Plan Status</label>
                            <select name="plan_status" class="form-select">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                    </div>

                    <!-- Buttons -->
                    <div class="mt-4 text-end">
                        <button type="reset" class="btn btn-cancel me-2">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary px-4">
                            Save Scheme
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const tenureUnit = document.getElementById('plan_tenure_unit');
            const maxTenureLabel = document.getElementById('maxTenureLabel');
            const lockinLabel = document.getElementById('lockinLabel');
            const planTenureLabel = document.getElementById('planTenureLabel');
            const planTenureDiv = document.getElementById('plan_tenure_div');
            const planTenureInput = document.querySelector('[name="plan_tenure"]');

            const bonusApplicable = document.getElementById('bonus_applicable');
            const bonusTypeDiv = document.getElementById('bonus_type_div');
            const bonusType = document.getElementById('bonus_type');
            const bonusValueDiv = document.getElementById('bonus_value_div');

            const giftDiv = document.getElementById('gift_description_div');

            const earlyExit = document.getElementById('early_exit_allowed');
            const lockinDiv = document.getElementById('lockin_div');

            function updateLabels() {
                const unit = tenureUnit.value;
                maxTenureLabel.innerText = `Maximum Tenure Allowed (${unit})`;
                lockinLabel.innerText = `Lock-in Period (${unit})`;
                planTenureLabel.innerText = `Plan Duration (${unit})`;

                const unlimited = unit === 'Unlimited';
                planTenureDiv.style.display = unlimited ? 'none' : 'block';
                planTenureInput.disabled = unlimited;
            }

            tenureUnit.addEventListener('change', updateLabels);
            updateLabels();

            bonusApplicable.addEventListener('change', () => {
                bonusTypeDiv.style.display = bonusApplicable.value === 'Yes' ? 'block' : 'none';

                // Reset dependent fields
                bonusValueDiv.style.display = 'none';
                giftDiv.style.display = 'none';
                bonusType.value = '';
            });

            bonusType.addEventListener('change', () => {

                // Discount on wastage
                bonusValueDiv.style.display =
                    (bonusType.value === 'Discount on Wastage' || bonusType.value === 'Both')
                        ? 'block'
                        : 'none';

                // Gift textbox logic
                giftDiv.style.display =
                    (bonusType.value === 'Gift' || bonusType.value === 'Both')
                        ? 'block'
                        : 'none';
            });

            earlyExit.addEventListener('change', () => {
                lockinDiv.style.display = earlyExit.value === 'Yes' ? 'block' : 'none';
            });

        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const schemeType = document.getElementById('scheme_type');
            const exchangeType = document.querySelector('[name="exchange_type"]');
            const exchangeDiv = document.getElementById('exchange_type_div');

            const savingOnlyDivs = document.querySelectorAll('.saving-only');
            const savingOnlyInputs = document.querySelectorAll(
                '[name="min_amount"], [name="max_amount"]'
            );

            const exchangeOnlyDivs = document.querySelectorAll('.exchange-only');
            const exchangeOnlyInputs = document.querySelectorAll(
                '[name="min_gold"], [name="max_gold"]'
            );

            function hideAmountFields() {
                savingOnlyDivs.forEach(div => div.style.display = 'none');
                savingOnlyInputs.forEach(input => input.disabled = true);
            }

            function showAmountFields() {
                savingOnlyDivs.forEach(div => div.style.display = 'block');
                savingOnlyInputs.forEach(input => input.disabled = false);
            }

            function hideGoldFields() {
                exchangeOnlyDivs.forEach(div => div.style.display = 'none');
                exchangeOnlyInputs.forEach(input => input.disabled = true);
            }

            function showGoldFields() {
                exchangeOnlyDivs.forEach(div => div.style.display = 'block');
                exchangeOnlyInputs.forEach(input => input.disabled = false);
            }

            function toggleSchemeType() {
                if (schemeType.value === 'Exchange') {
                    exchangeDiv.style.display = 'block';
                    toggleExchangeType();
                } else {
                    exchangeDiv.style.display = 'none';
                    showAmountFields();
                    hideGoldFields();
                }
            }

            function toggleExchangeType() {
                const type = exchangeType.value;

                if (type === 'Gold') {
                    hideAmountFields();
                    showGoldFields();
                }
                else if (type === 'Amount') {
                    showAmountFields();
                    hideGoldFields();
                }
                else if (type === 'Both') {
                    showAmountFields();
                    showGoldFields();
                }
            }

            schemeType.addEventListener('change', toggleSchemeType);
            exchangeType.addEventListener('change', toggleExchangeType);

            // Initial load
            toggleSchemeType();
        });
    </script>



@endsection