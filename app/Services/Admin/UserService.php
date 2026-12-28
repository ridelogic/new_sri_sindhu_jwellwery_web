<?php

namespace App\Services\Admin;
;

use App\Models\User;
use Illuminate\Http\Request;

class UserService
{
    public function getUsers(Request $request)
    {
        $query = User::query();

        // USER DROPDOWN FILTER
        if ($request->filled('user_id')) {
            $query->where('id', $request->user_id);
        }

        // EMAIL FILTER
        if ($request->filled('mobile_no')) {
            $query->where('mobile_no', 'like', '%' . $request->mobile_no . '%');
        }

        // USER STATUS FILTER
        if ($request->filled('user_status')) {
            $query->where('user_status', $request->user_status);
        }

        // NOMINEE STATUS FILTER
        if ($request->filled('nominee_status')) {

            if ($request->nominee_status === 'active') {
                $query->whereNotNull('nominee_name')
                    ->whereNotNull('nominee_phone')
                    ->whereNotNull('nominee_relation');
            }

            if ($request->nominee_status === 'inactive') {
                $query->where(function ($q) {
                    $q->whereNull('nominee_name')
                        ->orWhereNull('nominee_phone')
                        ->orWhereNull('nominee_relation');
                });
            }
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate(5)
            ->withQueryString();
    }

    public function getKycStatus(User $user): string
    {
        if (
            $user->pan_image &&
            $user->aadhar_front_image &&
            $user->aadhar_back_image
        ) {
            return 'Uploaded';
        }

        return 'Not Uploaded';
    }

    public function updateUserStatus($id, $status)
    {
        User::where('id', $id)->update([
            'user_status' => $status
        ]);
    }
}
