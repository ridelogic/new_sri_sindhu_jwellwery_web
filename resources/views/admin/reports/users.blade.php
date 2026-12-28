@extends('admin.layouts.master')

@section('content')
    @push('styles')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.min.css">
    @endpush

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js"></script>

        <script>
            $('.chosen-select').chosen({
                width: '100%',
                no_results_text: "No user found"
            });
        </script>
    @endpush

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header">
            <h2>Registered Users</h2>
        </div>

        <!-- filter bar -->
        <div class="card scheme-filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ url()->current() }}">
                    <div class="row g-2 align-items-end">

                        <!-- USER NAME + MOBILE (SEARCHABLE) -->
                        <div class="col-md-3">
                            <label class="form-label">User</label>
                            <select name="user_id" class="form-control chosen-select">
                                <option value="">All Users</option>
                                @foreach($usersList as $u)
                                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                        {{ $u->first_name }} {{ $u->last_name }}
                                        ({{ $u->mobile_no }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- EMAIL -->
                        <div class="col-md-2">
                            <label class="form-label">Mobile no.</label>
                            <input type="text" name="mobile_no" value="{{ request('mobile_no') }}" class="form-control"
                                placeholder="Mobile no">
                        </div>

                        <!-- USER STATUS -->
                        <div class="col-md-2">
                            <label class="form-label">User Status</label>
                            <select name="user_status" class="form-control">
                                <option value="">All</option>
                                <option value="1" {{ request('user_status') == '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ request('user_status') == '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        <!-- NOMINEE STATUS -->
                        <div class="col-md-2">
                            <label class="form-label">Nominee Status</label>
                            <select name="nominee_status" class="form-control">
                                <option value="">All</option>
                                <option value="active" {{ request('nominee_status') == 'active' ? 'selected' : '' }}>Active
                                </option>
                                <option value="inactive" {{ request('nominee_status') == 'inactive' ? 'selected' : '' }}>
                                    Inactive</option>
                            </select>
                        </div>

                        <!-- ACTIONS -->
                        <div class="col-md-3 d-flex gap-2">
                            <button class="btn btn-primary">
                                <i class="fa fa-filter"></i>
                            </button>

                            <a href="{{ url()->current() }}" class="btn btn-secondary">
                                Reset
                            </a>
                        </div>

                    </div>
                </form>
            </div>
        </div>



        <div class="table-responsive">
        <table class="table scheme-table align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Profile</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Registered At</th>
                    <th>KYC Status</th>
                    <th>User Status</th>
                    <th>Nominee KYC Status</th>
                    <th>Nominee Status</th>
                    <th>View User</th>
                </tr>
            </thead>

            <tbody>
                @foreach($users as $user)
                    @php
                        $kycStatus = (
                            $user->aadhar_front_image &&
                            $user->aadhar_back_image
                        ) ? 'Uploaded' : 'Not Uploaded';

                        // NOMINEE DETAILS STATUS
                        $nomineeDetailsUpdated = (
                            $user->nominee_name &&
                            $user->nominee_phone &&
                            $user->nominee_address &&
                            $user->nominee_relation &&
                            $user->nominee_dob
                        );

                        // NOMINEE KYC STATUS
                        $nomineeKycUploaded = (
                            $user->nominee_aadhar_front &&
                            $user->nominee_aadhar_back_image
                        ) ? 'Uploaded' : 'Not Uploaded';
                    @endphp

                    <tr>
                        <td>{{ $user->id }}</td>

                        <td>
                            <a href="{{ route('admin.reports.profile', $user->id) }}">
                                @if($user->profile_image)
                                    <img src="{{ asset('uploads/users/' . $user->id . '/' . $user->profile_image) }}" width="40"
                                        height="40" class="rounded-circle" style="object-fit: cover; cursor:pointer;">
                                @else
                                    <img src="{{ asset('images/no_image.jpg') }}" width="40" height="40" class="rounded-circle">
                                @endif
                            </a>
                        </td>

                        <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                        <td>{{ $user->email ?? '-' }}</td>
                        <td>{{ $user->mobile_no }}</td>
                        <td>{{ $user->created_at->format('d-m-Y h:i A') }}</td>

                        <!-- KYC STATUS (READ ONLY) -->
                        <td>
                            @if($kycStatus === 'Uploaded')
                                <span class="badge bg-success">Uploaded</span>
                            @else
                                <span class="badge bg-warning">Not Uploaded</span>
                            @endif
                        </td>

                        <!-- USER STATUS -->
                        <td>
                            @if($user->user_status)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </td>

                        <!--NOMINEE KYC STATUS (READ ONLY) -->
                        <td>
                            @if($nomineeKycUploaded === 'Uploaded')
                                <span class="badge bg-success">Uploaded</span>
                            @else
                                <span class="badge bg-warning">Not Uploaded</span>
                            @endif
                        </td>

                        <!--NOMINEE STATUS -->
                        <td>
                            @if($nomineeDetailsUpdated)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="{{ route('admin.reports.profile', $user->id) }}">
                                    <button class="badge bg-primary">view </button>
                                </a>
                                <a href="{{ route('admin.customers.enroll.form', ['user_id' => $user->id]) }}" class="badge bg-secondary text-decoration-none">
                                    Enroll
                                </a>
                                <a href="{{ route('admin.payments.add.form', ['user_id' => $user->id]) }}" class="badge" style="background:var(--gold-500); color:var(--maroon-900); text-decoration:none;">
                                    Collect Payment
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="pagination-wrapper mt-4">
            {{ $users->links('pagination::bootstrap-5') }}
        </div>

    </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        $(document).on('click', '.toggle-status', function () {

            let button = $(this);
            let userId = button.data('id');
            let status = button.data('status');

            $.ajax({
                url: "{{ route('admin.users.toggle-status') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: userId,
                    status: status
                },
                success: function () {
                    location.reload();
                },
                error: function () {
                    alert('Failed to update user status');
                }
            });
        });
    </script>
@endpush