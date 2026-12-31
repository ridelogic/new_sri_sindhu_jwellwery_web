@extends('admin.layouts.master')

@section('content')

    <div class="page-container">
        <div class="scheme-card">

            <!-- HEADER -->
            <div class="scheme-header">
                <h2>Customer Schemes List</h2>
            </div>

            <!-- filter bar -->
            <div class="card scheme-filter-card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ url('/admin/customer-schemes') }}">

                        <div class="row g-2 align-items-end">

                            <!-- User Dropdown -->
                            <div class="col-md-3">
                                <label class="form-label">User</label>
                                <select name="user" class="form-select">
                                    <option value="">Select User</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ request('user') == $user->id ? 'selected' : '' }}>
                                            {{ $user->first_name }} ({{ $user->mobile_no }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Mobile Number Search -->
                            <div class="col-md-3">
                                <label class="form-label">Mobile no.</label>
                                <input type="text" name="mobile" value="{{ request('mobile') }}" class="form-control"
                                    placeholder="Search Mobile Number">
                            </div>

                            <!-- Scheme Dropdown -->
                            <div class="col-md-2">
                                <label class="form-label">Scheme name</label>
                                <select name="scheme" class="form-select">
                                    <option value="">Select Scheme</option>
                                    @foreach($schemes as $scheme)
                                        <option value="{{ $scheme->id }}" {{ request('scheme') == $scheme->id ? 'selected' : '' }}>
                                            {{ $scheme->plan_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Status -->
                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="">Status</option>
                                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Completed</option>
                                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>On-going</option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <div class="col-md-2 d-flex gap-2">
                                <button class="btn btn-primary">
                                <i class="fa fa-filter"></i>
                            </button>
                                <a href="{{ url('/admin/customer-schemes') }}" class="btn btn-outline-secondary">
                                    Reset
                                </a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>


            <!-- TABLE -->
            <div class="table-responsive">
                <table class="table scheme-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User Profile</th>
                            <th>Scheme Name</th>
                            <th>Join Amount (₹)</th>
                            <th>Tenure</th>
                            <th>Total Paid (₹)</th>
                            <th>Installments Paid</th>
                            <th>Status</th>
                            <th>Joined Date</th>
                            <th>Maturity Date</th>
                            <th>Actual complete Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($customerSchemes as $index => $scheme)
                            <tr>
                                <td>{{ $customerSchemes->firstItem() + $index }}</td>

                                <td>
                                    @if($scheme->user)
                                        {{ $scheme->user->first_name }}
                                        <small class="">
                                            ({{ $scheme->user->mobile_no }})
                                        </small>
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td>{{ $scheme->scheme->plan_name ?? 'N/A' }}</td>

                                <td>₹{{ number_format($scheme->join_amount, 2) }}</td>


                                <td>
                                    {{ $scheme->scheme->max_tenure }}
                                    {{ $scheme->plan_tenure_unit }}
                                </td>

                                <td>₹{{ number_format($scheme->total_paid, 2) }}</td>

                                <td>{{ $scheme->installments_paid }}</td>

                                <td>
                                    @if($scheme->status === 1)
                                        <span class="badge bg-success">Completed</span>
                                    @elseif($scheme->status === 2)
                                        <span class="badge bg-warning">Completed</span>
                                    @else
                                        <span class="badge bg-warning">On-going</span>
                                    @endif
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($scheme->joined_at)->format('d-m-Y') }}
                                </td>
                                <td>
                                    {{ $scheme->maturity_date ?? '-' }}
                                </td>
                                <td>
                                    {{ $scheme->closed_at ? \Carbon\Carbon::parse($scheme->closed_at)->format('d-m-Y') : '-' }}
                                </td>
                                <td>
                                    @if($scheme->status == 0)
                                        <button class="btn btn-primary payByShopBtn"
                                                style="padding:5px 12px; font-size:13px; border-radius:6px; line-height:1.2;"
                                                data-id="{{ $scheme->id }}"
                                                data-user="{{ $scheme->user_id }}"
                                                data-scheme="{{ $scheme->scheme_id }}"
                                                data-early="{{ strtolower(trim($scheme->scheme->early_exit_allowed ?? 'no')) }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#payByShopModal">

                                                                      Pay By Shop
                                        </button>
                                    @elseif($scheme->status == 1)
                                        <span class="badge bg-success">Completed</span>
                                    @elseif($scheme->status == 2)
                                        <span class="badge bg-warning text-dark">Early Exited</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center">
                                    No user schemes found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <div class="mt-4 d-flex justify-content-end">
                {{ $customerSchemes->links('pagination::bootstrap-5')}}
            </div>

        </div>
    </div>
    <!-- Pay By Shop Modal -->
    <div class="modal fade" id="payByShopModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content gold-modal">

                <form id="payByShopForm" method="POST" action="{{ route('admin.payByShop') }}">
                    @csrf

                    <div class="modal-header gold-modal-header">
                        <h5 class="modal-title">Pay by Shop</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="user_scheme_id" id="user_scheme_id">
                        <input type="hidden" name="user_id" id="user_id">
                        <input type="hidden" name="scheme_id" id="scheme_id">

                        <!-- Amount -->
                        <div class="mb-3">
                            <label class="form-label">Amount (₹)</label>
                            <input type="number" step="0.01" name="amount" id="amountInput" class="form-control" required>
                        </div>

                        <!-- Credited Grams -->
                        <div class="mb-3">
                            <label class="form-label">Credited Grams</label>
                            <input type="text" id="gramsInput" class="form-control" readonly>
                        </div>

                        <!-- Early Exit -->
                        <div class="mb-3 d-none" id="earlyExitContainer">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="early_exit" id="early_exit_checkbox"
                                    value="1">
                                <label class="form-check-label text-warning">
                                    Early Exit
                                </label>
                            </div>
                        </div>

                        <!-- Payment Date -->
                        <div class="mb-3">
                            <label class="form-label">Payment Date & Time</label>
                            <input type="text" name="paid_at" id="paid_at" class="form-control" readonly>
                        </div>
                    </div>

                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-primary">
                            Submit Payment
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

@endsection
<script>
    document.addEventListener("DOMContentLoaded", function () {

        const goldRate = {{ optional(\App\Models\SiteInfo::latest()->first())->effectiveGoldSellingPrice() ?? 0 }};
        const amountInput = document.getElementById('amountInput');
        const gramsInput = document.getElementById('gramsInput');
        const earlyExitContainer = document.getElementById('earlyExitContainer');
        const earlyExitCheckbox = document.getElementById('early_exit_checkbox');

        document.querySelectorAll('.payByShopBtn').forEach(button => {

            button.addEventListener('click', function () {

                document.getElementById('user_scheme_id').value = this.dataset.id;
                document.getElementById('user_id').value = this.dataset.user;
                document.getElementById('scheme_id').value = this.dataset.scheme;

                // Reset checkbox
                earlyExitCheckbox.checked = false;

                // Show early exit if allowed
               const earlyValue = (this.dataset.early || '').trim().toLowerCase();

                if (earlyValue === 'yes') {
                     earlyExitContainer.classList.remove('d-none');
                    } else {
                        earlyExitContainer.classList.add('d-none');
                    }

                // Set Indian Time
                const options = {
                    timeZone: "Asia/Kolkata",
                    year: "numeric",
                    month: "2-digit",
                    day: "2-digit",
                    hour: "2-digit",
                    minute: "2-digit",
                    second: "2-digit"
                };

                const indianDate = new Intl.DateTimeFormat("en-GB", options).format(new Date());
                document.getElementById("paid_at").value = indianDate;
            });
        });

        // Auto calculate grams
        amountInput.addEventListener('input', function () {

            let amount = parseFloat(this.value);

            if (!isNaN(amount) && goldRate > 0) {
                gramsInput.value = (amount / goldRate).toFixed(6);
            } else {
                gramsInput.value = '';
            }
        });

    });
</script>