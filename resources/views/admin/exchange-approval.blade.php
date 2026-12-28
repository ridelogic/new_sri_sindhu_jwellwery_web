@extends('admin.layouts.master')

@section('content')

  <div class="page-container">
   <div class="scheme-card">
        <div class="scheme-header">
            <h2>Exchange Approval</h2>
        </div>

        <div class="card-body">

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Scheme</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                    @foreach($requests as $req)
                        <tr>
                            <td>{{ $req->user->first_name ?? 'N/A' }}</td>
                            <td>{{ $req->scheme->plan_name ?? 'N/A' }}</td>

                            <td>
                                @if($req->exchange_status == 0)
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @elseif($req->exchange_status == 1)
                                    <span class="badge bg-success">Accepted</span>
                                @elseif($req->exchange_status == 2)
                                    <span class="badge bg-danger">Rejected</span>
                                @endif
                            </td>

                            <td>
                                @if($req->exchange_status == 0)

                                    @if(session('admin.role') === 'super_admin')
                                        <!-- Accept Button -->
                                        <button class="btn btn-success" data-bs-toggle="modal"
                                            data-bs-target="#approveModal{{ $req->id }}">
                                            Accept
                                        </button>

                                        <!-- Reject Button -->
                                        <button class="btn btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#rejectModal{{ $req->id }}">
                                            Reject
                                        </button>
                                    @else
                                        <span class="text-muted">Awaiting Super Admin review</span>
                                    @endif

                                @elseif($req->exchange_status == 1)

                                    <button class="btn btn-primary" data-bs-toggle="modal"
                                        data-bs-target="#viewModal{{ $req->id }}">
                                        View
                                    </button>

                                @elseif($req->exchange_status == 2)

                                    <span class="text-muted">No Action</span>

                                @endif
                            </td>
                        </tr>

                        <!-- APPROVE MODAL -->
                        <div class="modal fade" id="approveModal{{ $req->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content gold-modal">

                                    <form action="{{ route('admin.exchange.approve', $req->id) }}" method="POST"
                                        enctype="multipart/form-data">
                                        @csrf

                                        <div class="modal-header gold-modal-header">
                                            <h5 class="modal-title">Approve Exchange</h5>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <div class="container-fluid">

                                                <!-- Row 1 -->
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <input type="text" name="purity_karat" placeholder="Purity (22K)"
                                                            class="form-control gold-input" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.01" name="purity_percentage"
                                                            placeholder="Purity %" class="form-control gold-input" required>
                                                    </div>
                                                </div>

                                                <!-- Row 2 -->
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.001" name="gross_weight"
                                                            placeholder="Gross Weight" class="form-control gold-input" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.001" name="net_gold_weight"
                                                            placeholder="Net Gold Weight" class="form-control gold-input"
                                                            required>
                                                    </div>
                                                </div>

                                                <!-- Row 3 -->
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.01" name="todays_gold_rate"
                                                            placeholder="Today Gold Rate" class="form-control gold-input"
                                                            required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.01" name="melting_deduction_percent"
                                                            placeholder="Deduction %" class="form-control gold-input" required>
                                                    </div>
                                                </div>

                                                <!-- Row 4 -->
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <select name="exchange_type" class="form-control gold-input">
                                                            <option value="same_shop">Same Shop</option>
                                                            <option value="other_shop">Other Shop</option>
                                                            <option value="no_hallmark">No Hallmark</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.01" name="making_charges"
                                                            placeholder="Making Charges" class="form-control gold-input">
                                                    </div>
                                                </div>

                                                <!-- Row 5 -->
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.01" name="gst_amount" placeholder="GST"
                                                            class="form-control gold-input">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <input type="number" step="0.01" name="stone_charges"
                                                            placeholder="Stone Charges" class="form-control gold-input">
                                                    </div>
                                                </div>

                                                <!-- Row 6 -->
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <input type="file" name="exchange_image" class="form-control gold-input"
                                                            accept="image/*" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <textarea name="admin_remarks" class="form-control gold-input"
                                                            placeholder="Remarks"></textarea>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>

                                        <div class="modal-footer border-0">
                                            <button type="submit" class="btn btn-gold">
                                                Approve Exchange
                                            </button>
                                        </div>

                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- REJECT MODAL -->
                        <div class="modal fade" id="rejectModal{{ $req->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content gold-modal">

                                    <form action="{{ route('admin.exchange.reject', $req->id) }}" method="POST">
                                        @csrf

                                        <div class="modal-header gold-modal-header">
                                            <h5 class="modal-title">Reject Exchange</h5>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <textarea name="admin_remarks" class="form-control gold-input"
                                                placeholder="Rejection remarks (optional)" rows="3"></textarea>
                                        </div>

                                        <div class="modal-footer border-0">
                                            <button type="submit" class="btn btn-danger">
                                                Reject Exchange
                                            </button>
                                        </div>

                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- VIEW MODAL -->
                        @if($req->exchange_status == 1)
                            <div class="modal fade" id="viewModal{{ $req->id }}" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content gold-modal">

                                        <div class="modal-header gold-modal-header">
                                            <h5 class="modal-title">Exchange Details</h5>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">

                                            <div class="container-fluid">

                                                <!-- Row 1 -->
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Purity</label>
                                                        <div class="gold-value">{{ $req->purity_karat }}</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Purity %</label>
                                                        <div class="gold-value">{{ $req->purity_percentage }}</div>
                                                    </div>
                                                </div>

                                                <!-- Row 2 -->
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Gross Weight</label>
                                                        <div class="gold-value">{{ $req->gross_weight }}</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Net Gold Weight</label>
                                                        <div class="gold-value">{{ $req->net_gold_weight }}</div>
                                                    </div>
                                                </div>

                                                <!-- Row 3 -->
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Gold Rate</label>
                                                        <div class="gold-value">₹{{ $req->todays_gold_rate }}</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Deduction %</label>
                                                        <div class="gold-value">{{ $req->melting_deduction_percent }}</div>
                                                    </div>
                                                </div>

                                                <!-- Row 4 -->
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Exchange Value</label>
                                                        <div class="gold-value">₹{{ $req->exchange_value }}</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Deduction Amount</label>
                                                        <div class="gold-value">₹{{ $req->deduction_amount }}</div>
                                                    </div>
                                                </div>

                                                <!-- Row 5 -->
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Final Adjusted Amount</label>
                                                        <div class="gold-value">₹{{ $req->final_adjusted_amount }}</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Making Charges</label>
                                                        <div class="gold-value">₹{{ $req->making_charges }}</div>
                                                    </div>
                                                </div>

                                                <!-- Row 6 -->
                                                <div class="row mb-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">GST</label>
                                                        <div class="gold-value">₹{{ $req->gst_amount }}</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Stone Charges</label>
                                                        <div class="gold-value">₹{{ $req->stone_charges }}</div>
                                                    </div>
                                                </div>

                                                <!-- Remarks Full Row -->
                                                <div class="row mb-3">
                                                    <div class="col-12">
                                                        <label class="form-label">Remarks</label>
                                                        <div class="gold-value">{{ $req->admin_remarks }}</div>
                                                    </div>
                                                </div>

                                                <!-- Image -->
                                                @if($req->exchange_image)
                                                    <div class="row mt-4">
                                                        <div class="col-12 text-center">
                                                            <label class="form-label d-block mb-2">Exchange Image</label>
                                                            <img src="{{ asset($req->exchange_image) }}"
                                                                class="img-fluid rounded border" style="max-height:250px;">
                                                        </div>
                                                    </div>
                                                @endif

                                            </div>

                                        </div>

                                    </div>
                                </div>
                            </div>
                        @endif

                    @endforeach

                </tbody>
            </table>

        </div>
    </div>
    </div>

@endsection