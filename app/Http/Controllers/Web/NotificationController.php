<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PaymentNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Admin payment notifications. Shared by Super Admin and Admin alike — a
 * single notification per successfully credited customer payment, with one
 * shared read state (either role marking it read clears it for both).
 */
class NotificationController extends Controller
{
    public function index()
    {
        $notifications = PaymentNotification::orderByDesc('paid_at')->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function recent()
    {
        $notifications = PaymentNotification::orderByDesc('paid_at')->limit(5)->get();

        return response()->json([
            'unread_count' => PaymentNotification::where('is_read', false)->count(),
            'notifications' => $notifications,
        ]);
    }

    public function unreadCount()
    {
        return response()->json([
            'unread_count' => PaymentNotification::where('is_read', false)->count(),
        ]);
    }

    public function markRead(Request $request, $id)
    {
        $notification = PaymentNotification::findOrFail($id);

        if (!$notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => Carbon::now('Asia/Kolkata'),
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => 1]);
        }

        return back()->with('success', 'Notification marked as read');
    }

    public function markAllRead(Request $request)
    {
        PaymentNotification::where('is_read', false)->update([
            'is_read' => true,
            'read_at' => Carbon::now('Asia/Kolkata'),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => 1]);
        }

        return back()->with('success', 'All notifications marked as read');
    }
}
