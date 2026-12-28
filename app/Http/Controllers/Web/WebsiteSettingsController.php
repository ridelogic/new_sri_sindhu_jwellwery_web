<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SiteSettingsService;
use Illuminate\Http\Request;

class WebsiteSettingsController extends Controller
{
    protected $settings;

    public function __construct(SiteSettingsService $settings)
    {
        $this->settings = $settings;
    }

    public function index()
    {
        return view('admin.website-settings', [
            'siteinfo' => $this->settings->get(),
        ]);
    }

    public function update(Request $request)
    {
        $phoneRule = 'nullable|regex:/^[0-9+\-\s]{7,15}$/';

        $request->validate([
            'company_name' => 'nullable|string|max:255',
            'company_description' => 'nullable|string|max:2000',
            'footer_description' => 'nullable|string|max:2000',
            'logo_image' => 'nullable|image|mimes:png,jpg,jpeg',

            'primary_mobile' => $phoneRule,
            'secondary_mobile' => $phoneRule,
            'whatsapp_number' => $phoneRule,
            'email' => 'nullable|email|max:255',
            'office_address' => 'nullable|string|max:1000',
            'maps_url' => 'nullable|url|max:500',

            'facebook_url' => 'nullable|url|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'youtube_url' => 'nullable|url|max:500',
            'linkedin_url' => 'nullable|url|max:500',

            'playstore_url' => 'nullable|url|max:500',
            'appstore_url' => 'nullable|url|max:500',
        ]);

        $data = $request->only([
            'company_name',
            'company_description',
            'footer_description',
            'primary_mobile',
            'secondary_mobile',
            'whatsapp_number',
            'email',
            'office_address',
            'maps_url',
            'facebook_url',
            'instagram_url',
            'youtube_url',
            'linkedin_url',
            'playstore_url',
            'appstore_url',
        ]);

        if ($request->hasFile('logo_image')) {
            $logo = $request->file('logo_image');
            $logoName = 'logo.' . $logo->getClientOriginalExtension();
            $logo->move(public_path('images'), $logoName);
            $data['logo_image'] = 'images/' . $logoName;
        }

        $this->settings->update($data);

        return back()->with('success', 'Website settings updated successfully.');
    }
}
