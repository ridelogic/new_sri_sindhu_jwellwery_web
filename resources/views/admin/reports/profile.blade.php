@extends('admin.layouts.master')

@section('content')

<style>
/* ================= USER PROFILE INFO PAGE ================= */

.user-card {
    background-color: var(--blue-card);
    border: 1px solid var(--gold-soft);
    border-radius: 16px;
    box-shadow: 0 0 20px var(--gold-glow);
    width: auto;
}

.user-card h4,
.user-card h5,
.user-card h6 {
    color: #ffffff;
}

.field-label {
    color: var(--gold);
    font-size: 14px;
    font-weight: 600;
}

.form-value {
    color: #ffffff;
    font-size: 15px;
    font-weight: 500;
}

.user-card img.rounded-circle {
    border: 2px solid var(--gold-soft);
}

.user-card hr {
    border-top: 1px solid var(--gold-soft);
    margin: 20px 0;
}

.user-card p {
    margin-bottom: 6px;
}

.user-card .img-fluid {
    max-height: 80px;
    width: auto;
    object-fit: cover;
    border: 1px solid var(--gold-soft);
    padding: 4px;
    background-color: var(--blue-deep);
}

.user-card .col-md-3 span.field-label {
    display: inline-block;
    margin-bottom: 6px;
}

.btn-gold {
    background-color: #FFD700;
    color: #000000;
    font-weight: 600;
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
}

.btn-gold:hover {
    background-color: #e6c200;
    color: #000000;
}

@media (max-width: 768px) {
    .user-card .col-md-10 {
        margin-top: 15px;
    }
    .user-card .img-fluid {
        max-height: 70px;
    }
}
</style>

<div class="container-fluid">

    <h4 class="mb-4">User Profile</h4>
    <a href="{{ route('admin.users') }}" class="btn btn-gold mb-3">Back to List</a>
    <a href="{{ route('admin.customers.enroll.form', ['user_id' => $user->id]) }}" class="btn btn-gold mb-3">
        <i class="fa fa-layer-group"></i> Enroll in Scheme
    </a>

    @php
        $kycStatus = (
            $user->aadhar_front_image &&
            $user->aadhar_back_image
        ) ? 'Uploaded' : 'Not Uploaded';

        $nomineeDetailsUpdated = (
            $user->nominee_name &&
            $user->nominee_phone &&
            $user->nominee_address &&
            $user->nominee_relation &&
            $user->nominee_dob
        );

        $nomineeKycUploaded = (
            $user->nominee_aadhar_front &&
            $user->nominee_aadhar_back_image
        ) ? 'Uploaded' : 'Not Uploaded';
    @endphp

<div class="card user-card mx-auto p-4 mb-4" style="max-width:900px;">
    <div class="row mt-4 text-center">
<div class="col-md-3 mb-3">
         <h6 class="field-label">KYC STATUS</h6>
          @if($kycStatus === 'Uploaded')
           <span class="badge bg-success">Uploaded</span> 
           @else
            <span class="badge bg-warning text-dark">Not Uploaded</span>
            @endif
         </div>
             <div class="col-md-3 mb-3">
                 <h6 class="field-label">USER STATUS</h6>
                  @if($user->user_status) <span class="badge bg-success">Active</span>
                   @else
                    <span class="badge bg-danger">Inactive</span>
                    @endif 
                </div> 
                   <div class="col-md-3 mb-3">
                    
                   <h6 class="field-label">NOMINEE KYC STATUS</h6>
                    @if($nomineeKycUploaded === 'Uploaded') 
                    <span class="badge bg-success">Uploaded</span> 
                    @else 
                    <span class="badge bg-warning text-dark">Not Uploaded</span>
                     @endif 
                    </div> 
                     <div class="col-md-3 mb-3">
                         <h6 class="field-label">NOMINEE STATUS</h6>
                          @if($nomineeDetailsUpdated)
                           <span class="badge bg-success">Active</span>
                            @else
                             <span class="badge bg-secondary">Inactive</span>
                              @endif 
                            </div>
                            </div>

    <div class="row mb-4">
        <div class="col-md-2 text-center">
            <img
                src="{{ $user->profile_image 
                    ? asset('uploads/users/'.$user->id.'/'.$user->profile_image) 
                    : asset('images/no_image.jpg') }}"
                class="rounded-circle mb-2 preview-img"
                width="120"
                height="120"
                style="object-fit:cover; cursor:pointer;"
                data-bs-toggle="modal"
                data-bs-target="#imageModal"
                onclick="showImage(this.src)"
            >
        </div>

        <div class="col-md-10">
    <h5 class="form-value">{{ $user->first_name }} {{ $user->last_name }}</h5>

    <p>
        <span class="field-label">Email:</span>
        <span class="form-value">{{ $user->email ?? '-' }}</span>
    </p>

    <p>
        <span class="field-label">Mobile:</span>
        <span class="form-value">{{ $user->mobile_no ?? '-' }}</span>
    </p>

    <p>
        <span class="field-label">DOB:</span>
        <span class="form-value">{{ $user->dob ?? '-' }}</span>
    </p>
</div>
    </div>

    <hr>

    <div class="d-flex justify-content-between align-items-center">
        <h6 class="field-label mb-0">Enrolled Schemes</h6>
        @if($userSchemes->isNotEmpty())
            <a href="{{ route('admin.customers.enroll.form', ['user_id' => $user->id]) }}" class="btn btn-gold btn-sm">
                <i class="fa fa-plus"></i> Enroll in Another Scheme
            </a>
        @endif
    </div>

    @if($userSchemes->isEmpty())
        <p class="form-value">This customer is not enrolled in any scheme yet.</p>
    @else
        <div class="table-responsive mt-2">
            <table class="table table-dark table-sm">
                <thead>
                    <tr>
                        <th>Scheme</th>
                        <th>Status</th>
                        <th>Installments Paid</th>
                        <th>Total Paid</th>
                        <th>Joined</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($userSchemes as $us)
                        <tr>
                            <td>{{ $us->scheme->plan_name ?? 'N/A' }}</td>
                            <td>
                                @if($us->status == 1)
                                    <span class="badge bg-success">Completed</span>
                                @elseif($us->status == 2)
                                    <span class="badge bg-warning text-dark">Early Exited</span>
                                @else
                                    <span class="badge bg-info text-dark">Active</span>
                                @endif
                            </td>
                            <td>{{ $us->installments_paid }}</td>
                            <td>₹ {{ number_format($us->total_paid, 2) }}</td>
                            <td>{{ $us->joined_at }}</td>
                            <td>{{ $us->admin_remarks ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <hr>

   <h6 class="field-label">Address Details</h6>

<p>
    <span class="field-label">Address:</span>
    <span class="form-value">{{ $user->address ?? '-' }}</span>
</p>

<p>
    <span class="field-label">City:</span>
    <span class="form-value">{{ $user->city ?? '-' }}</span>
</p>

<p>
    <span class="field-label">State:</span>
    <span class="form-value">{{ $user->state ?? '-' }}</span>
</p>

<p>
    <span class="field-label">Landmark:</span>
    <span class="form-value">{{ $user->landmark ?? '-' }}</span>
</p>

    <hr>

    <h6 class="field-label">User KYC Documents</h6>
    <div class="row">
        @foreach([
            'pan_image' => 'PAN',
            'aadhar_front_image' => 'Aadhar Front',
            'aadhar_back_image' => 'Aadhar Back'
        ] as $field => $label)

        <div class="col-md-4 mb-3 text-center">
            <strong>{{ $label }}</strong><br>
            <img 
                src="{{ $user->$field 
                    ? asset('uploads/users/'.$user->id.'/'.$user->$field) 
                    : asset('images/no_document.jpg') }}"
                class="img-fluid border rounded preview-img"
                style="cursor:pointer;"
                data-bs-toggle="modal"
                data-bs-target="#imageModal"
                onclick="showImage(this.src)"
            >
        </div>

        @endforeach
    </div>

    <hr>

    <h6 class="field-label">Nominee Details</h6>

<p>
    <span class="field-label">Name:</span>
    <span class="form-value">{{ $user->nominee_name ?? '-' }}</span>
</p>

<p>
    <span class="field-label">Phone:</span>
    <span class="form-value">{{ $user->nominee_phone ?? '-' }}</span>
</p>

<p>
    <span class="field-label">Relation:</span>
    <span class="form-value">{{ $user->nominee_relation ?? '-' }}</span>
</p>

<p>
    <span class="field-label">DOB:</span>
    <span class="form-value">{{ $user->nominee_dob ?? '-' }}</span>
</p>

<p>
    <span class="field-label">Address:</span>
    <span class="form-value">{{ $user->nominee_address ?? '-' }}</span>
</p>
    <hr>

    <h6 class="field-label">Nominee KYC Documents</h6>
    <div class="row">
        @foreach([
            'nominee_pan_image' => 'Nominee PAN',
            'nominee_aadhar_front' => 'Nominee Aadhar Front',
            'nominee_aadhar_back_image' => 'Nominee Aadhar Back'
        ] as $field => $label)

        <div class="col-md-4 mb-3 text-center">
            <strong>{{ $label }}</strong><br>
            <img 
                src="{{ $user->$field 
                    ? asset('uploads/users/'.$user->id.'/'.$user->$field) 
                    : asset('images/no_document.jpg') }}"
                class="img-fluid border rounded preview-img"
                style="cursor:pointer;"
                data-bs-toggle="modal"
                data-bs-target="#imageModal"
                onclick="showImage(this.src)"
            >
        </div>

        @endforeach
    </div>

</div>
<!-- Image Preview Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <!-- Close Button -->
            <div class="modal-header border-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body text-center">
                <img id="modalImage" src="" 
                     style="max-width: 100%; max-height: 400px; object-fit: contain;"
                     class="img-fluid rounded">
            </div>

        </div>
    </div>
</div>

<script>
function showImage(src) {
    document.getElementById('modalImage').src = src;
}
</script>

@endsection
