@extends('admin.layouts.master')

@section('content')

<div class="container">

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <h3>Send Push Notification</h3>

    <form method="POST" action="{{ route('admin.send.push') }}" enctype="multipart/form-data">
        @csrf

        <div class="mb-3">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Message</label>
            <textarea name="message" class="form-control" required></textarea>
        </div>

        <div class="mb-3">
            <label>Image (optional)</label>
            <input type="file" name="image" class="form-control">
        </div>

        <div class="mb-3">
            <label>Send To</label>
            <select name="target_type" id="target_type" class="form-control">
                <option value="all">All Users</option>
                <option value="single">Single User</option>
            </select>
        </div>

        <div class="mb-3" id="user_select_box" style="display:none;">
            <label>User</label>
            <select name="user_id" class="form-control">
                <option value="">Select User</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}">
                        {{ $user->first_name }} ({{ $user->mobile_no }})
                    </option>
                @endforeach
            </select>
        </div>

        <button class="btn btn-primary">Send Notification</button>
    </form>
</div>

<script>
document.getElementById('target_type').addEventListener('change', function () {
    let userBox = document.getElementById('user_select_box');

    if (this.value === 'single') {
        userBox.style.display = 'block';
    } else {
        userBox.style.display = 'none';
    }
});
</script>

@endsection