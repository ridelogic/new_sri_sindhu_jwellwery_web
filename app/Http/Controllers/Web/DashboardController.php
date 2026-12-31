<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Admin\DashboardService;
use App\Models\User;
use App\Models\PushNotification;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    protected $service;

    public function __construct(DashboardService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $siteinfo = $this->service->getSiteInfo();
        $counts = $this->service->getDashboardCounts();

        return view('admin.dashboard', [
            'siteinfo' => $siteinfo,
            'users_count' => $counts['users_count'],
            'schemes_count' => $counts['schemes_count'],
            'active_schemes_count' => $counts['active_schemes_count'],
            'pending_exchange_count' => $counts['pending_exchange_count'],
            'active_enrollments_count' => $counts['active_enrollments_count'],
            'total_payments_amount' => $counts['total_payments_amount'],
            'pending_cash_verification_count' => $counts['pending_cash_verification_count'],
            'gold_credited_grams' => $counts['gold_credited_grams'],
            'total_cash_collections' => $counts['total_cash_collections'],
            'pending_upi_payments_count' => $counts['pending_upi_payments_count'],
            'verified_upi_collections' => $counts['verified_upi_collections'],
            'approved_exchange_count' => $counts['approved_exchange_count'],
            'rejected_exchange_count' => $counts['rejected_exchange_count'],
        ]);
    }

    /**
     * Logo/splash images only. The four mobile banners are saved separately
     * via updateBanners() (Admin + Super Admin), the three public rates
     * (22K/24K/Silver) via updateRates(), and the wallet-credit selling
     * prices via updateSellingPrice() — each independently, with its own
     * validation and its own success message, so one can never silently
     * clobber another through a single shared form.
     */
    public function update(Request $request)
    {
        $request->validate([
            'splash_image' => 'nullable|image|mimes:png,jpg,jpeg',
            'logo_image' => 'nullable|image|mimes:png,jpg,jpeg',
        ]);

        $data = [];

        if ($request->hasFile('splash_image')) {
            $image = $request->file('splash_image');
            $name = 'splash_image' . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('images'), $name);
            $data['splash_image'] = 'images/' . $name;
        }

        // LOGO IMAGE
        if ($request->hasFile('logo_image')) {
            $logo = $request->file('logo_image');
            $extension = $logo->getClientOriginalExtension();

            $logoName = 'logo.' . $extension;
            $logo->move(public_path('images'), $logoName);

            $data['logo_image'] = 'images/' . $logoName;
        }

        $this->service->updateSiteInfo($data);

        return back()->with('success', 'Logo & splash image updated successfully');
    }

    /**
     * The four mobile-app banner images — open to Admin and Super Admin
     * alike (logo/splash above, and all rate fields, stay Super Admin only).
     * Each field is independent: uploading or clearing one never touches
     * the other three, since updateSiteInfo() only writes the keys it's
     * given. A "remove_<field>" checkbox clears a single banner: the old
     * file is deleted from disk and the column is set back to null.
     */
    public function updateBanners(Request $request)
    {
        $request->validate([
            'banner_image' => 'nullable|image|mimes:png,jpg,jpeg',
            'banner_image1' => 'nullable|image|mimes:png,jpg,jpeg',
            'banner_image2' => 'nullable|image|mimes:png,jpg,jpeg',
            'banner_image3' => 'nullable|image|mimes:png,jpg,jpeg',
        ]);

        $siteinfo = $this->service->getSiteInfo();
        $data = [];

        $bannerFields = ['banner_image', 'banner_image1', 'banner_image2', 'banner_image3'];

        foreach ($bannerFields as $field) {
            if ($request->hasFile($field)) {
                $image = $request->file($field);
                $name = $field . '.' . $image->getClientOriginalExtension();
                $image->move(public_path('images'), $name);
                $data[$field] = 'images/' . $name;
            } elseif ($request->boolean('remove_' . $field)) {
                if ($siteinfo && $siteinfo->{$field}) {
                    $oldPath = public_path($siteinfo->{$field});
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $data[$field] = null;
            }
        }

        if (!empty($data)) {
            $this->service->updateSiteInfo($data);
        }

        return back()->with('success', 'Banner images updated successfully');
    }

    /**
     * The three public rates — single source of truth for the website
     * header, the public Gold Rate page and the mobile app rate API.
     * Each field is independently validated and saved; saving one never
     * touches the other two (DashboardService::updateSiteInfo only writes
     * the keys it's given).
     */
    public function updateRates(Request $request)
    {
        $request->validate([
            'gold_rate_22k' => 'required|numeric|min:0.01',
            'gold_rate_24k' => 'required|numeric|min:0.01',
            'silver_rate' => 'required|numeric|min:0.01',
        ]);

        $this->service->updateSiteInfo($request->only([
            'gold_rate_22k',
            'gold_rate_24k',
            'silver_rate',
        ]));

        // Notify customers that today's public rates changed.
        $title = "Today's Gold & Silver Rates";
        $message =
            "Gold 22K: {$request->gold_rate_22k}\n" .
            "Gold 24K: {$request->gold_rate_24k}\n" .
            "Silver: {$request->silver_rate}";

        $tokens = User::whereNotNull('device_token')->pluck('device_token')->toArray();

        if (!empty($tokens)) {
            FirebaseService::send($tokens, $title, $message, null);

            PushNotification::create([
                'title' => $title,
                'message' => $message,
                'image_url' => null,
                'sent_by' => session('admin.id'),
                'target_type' => 'all',
                'user_id' => null,
            ]);
        }

        return back()->with('success', 'Gold 22K, Gold 24K and Silver rates updated successfully.');
    }

    /**
     * Wallet-credit selling prices — used only to calculate grams credited
     * on cash/Razorpay payments (CustomerSchemeController::payByShop,
     * UserAuthController::verifyPayment). Deliberately separate from the
     * public rates above: changing one never touches the other, and this
     * is never shown as a "public rate" anywhere.
     */
    public function updateSellingPrice(Request $request)
    {
        $request->validate([
            'gold_selling_price' => 'nullable|numeric|min:0.01',
            'silver_selling_price' => 'nullable|numeric|min:0.01',
        ]);

        $this->service->updateSiteInfo($request->only([
            'gold_selling_price',
            'silver_selling_price',
        ]));

        return back()->with('success', 'Wallet-credit selling price updated successfully.');
    }

    // PUSH NOTIFICATION

    // SHOW PUSH NOTIFICATION PAGE
    public function pushNotificationForm()
    {
        $users = User::all();
        return view('admin.push_notification', compact('users'));
    }

    public function sendPush(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'message' => 'required',
            'image' => 'nullable|image|mimes:jpg,jpeg,png'
        ]);

        $tokens = [];
        $imageUrl = null;

        // IMAGE UPLOAD
        if ($request->hasFile('image')) {

            $file = $request->file('image');

            $filename = now()->format('YmdHis') . '.' . $file->getClientOriginalExtension();

            $path = public_path('uploads/push_notifications');

            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }

            $file->move($path, $filename);

            $imageUrl = url('uploads/push_notifications/' . $filename);
        }

        if ($request->target_type == 'single' && $request->user_id) {

            $user = User::find($request->user_id);

            if ($user && $user->device_token) {
                $tokens[] = $user->device_token;
            }

        } else {

            $users = User::whereNotNull('device_token')->get();

            foreach ($users as $user) {
                $tokens[] = $user->device_token;
            }
        }

        if (empty($tokens)) {
            return back()->with('error', 'No device tokens found.');
        }

        $responses = FirebaseService::send(
            $tokens,
            $request->title,
            $request->message,
            $imageUrl
        );

        PushNotification::create([
            'title' => $request->title,
            'message' => $request->message,
            'image_url' => $imageUrl,
            'sent_by' => session('admin.id'),
            'target_type' => $request->target_type,
            'user_id' => $request->user_id
        ]);

        return back()->with('success', 'Push Notification Sent Successfully!');
    }
}