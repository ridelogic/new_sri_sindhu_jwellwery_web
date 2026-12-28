@extends('admin.layouts.master')

@section('content')
    <div class="dashboard">

        <div class="dashboard-header">
            <h3>Website Settings</h3>
        </div>

        {{-- SUCCESS / ERROR MESSAGES --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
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

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- COMPANY INFORMATION --}}
            <div class="card mt-4 shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">Company Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Company Name</label>
                            <input type="text" name="company_name" value="{{ old('company_name', $siteinfo->company_name) }}"
                                class="form-control" maxlength="255">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Company Logo</label>
                            <input type="file" name="logo_image" class="form-control" accept="image/png,image/jpeg">
                            @if($siteinfo->logo_image)
                                <div class="mt-2">
                                    <img src="{{ asset($siteinfo->logo_image) }}" alt="Current logo" style="height:60px;">
                                </div>
                            @endif
                        </div>

                        <div class="col-12">
                            <label class="form-label">Company Description</label>
                            <textarea name="company_description" class="form-control" rows="3" maxlength="2000">{{ old('company_description', $siteinfo->company_description) }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Footer Description</label>
                            <textarea name="footer_description" class="form-control" rows="2" maxlength="2000">{{ old('footer_description', $siteinfo->footer_description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CONTACT INFORMATION --}}
            <div class="card mt-4 shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">Contact Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Primary Mobile Number</label>
                            <input type="text" name="primary_mobile" value="{{ old('primary_mobile', $siteinfo->primary_mobile) }}"
                                class="form-control" placeholder="+91 98765 43210">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Secondary Mobile Number</label>
                            <input type="text" name="secondary_mobile" value="{{ old('secondary_mobile', $siteinfo->secondary_mobile) }}"
                                class="form-control" placeholder="+91 98765 43210">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">WhatsApp Number</label>
                            <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $siteinfo->whatsapp_number) }}"
                                class="form-control" placeholder="+91 98765 43210">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" value="{{ old('email', $siteinfo->email) }}" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Google Maps URL</label>
                            <input type="url" name="maps_url" value="{{ old('maps_url', $siteinfo->maps_url) }}"
                                class="form-control" placeholder="https://maps.google.com/...">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Office Address</label>
                            <textarea name="office_address" class="form-control" rows="2" maxlength="1000">{{ old('office_address', $siteinfo->office_address) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SOCIAL MEDIA --}}
            <div class="card mt-4 shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">Social Media</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Facebook URL</label>
                            <input type="url" name="facebook_url" value="{{ old('facebook_url', $siteinfo->facebook_url) }}"
                                class="form-control" placeholder="https://facebook.com/...">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Instagram URL</label>
                            <input type="url" name="instagram_url" value="{{ old('instagram_url', $siteinfo->instagram_url) }}"
                                class="form-control" placeholder="https://instagram.com/...">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">YouTube URL</label>
                            <input type="url" name="youtube_url" value="{{ old('youtube_url', $siteinfo->youtube_url) }}"
                                class="form-control" placeholder="https://youtube.com/...">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">LinkedIn URL</label>
                            <input type="url" name="linkedin_url" value="{{ old('linkedin_url', $siteinfo->linkedin_url) }}"
                                class="form-control" placeholder="https://linkedin.com/...">
                        </div>
                    </div>
                </div>
            </div>

            {{-- MOBILE APPLICATION --}}
            <div class="card mt-4 shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">Mobile Application</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Google Play Store URL</label>
                            <input type="url" name="playstore_url" value="{{ old('playstore_url', $siteinfo->playstore_url) }}"
                                class="form-control" placeholder="https://play.google.com/store/apps/details?id=...">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Apple App Store URL</label>
                            <input type="url" name="appstore_url" value="{{ old('appstore_url', $siteinfo->appstore_url) }}"
                                class="form-control" placeholder="https://apps.apple.com/app/...">
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 mb-5">
                <button type="submit" class="btn btn-primary px-4">Save Settings</button>
            </div>
        </form>

    </div>
@endsection
