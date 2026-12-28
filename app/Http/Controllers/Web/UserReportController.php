<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Admin\UserService;

use App\Models\User;
use App\Models\UserScheme;

class UserReportController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {

        $this->userService = $userService;
    }

    public function index(Request $request)
{
    // USERS FOR DROPDOWN
    $usersList = User::select('id', 'first_name', 'last_name', 'mobile_no')
        ->orderBy('first_name')
        ->get();

    $users = $this->userService->getUsers($request);

    return view('admin.reports.users', compact(
        'users',
        'usersList'
    ));
}

   public function updateStatus(Request $request)
{
    $request->validate([
        'id' => 'required|exists:users,id',
        'status' => 'required|boolean'
    ]);

    $this->userService->updateUserStatus(
        $request->id,
        $request->status
    );

    return response()->json([
        'status' => true,
        'message' => 'User status updated'
    ]);
}
public function profile($id)
{
    $user = User::find($id);

    if (!$user) {
        abort(404, 'User not found');
    }

    $userSchemes = UserScheme::with('scheme')
        ->where('user_id', $id)
        ->orderBy('joined_at', 'desc')
        ->get();

    return view('admin.reports.profile', compact('user', 'userSchemes'));
}
}
