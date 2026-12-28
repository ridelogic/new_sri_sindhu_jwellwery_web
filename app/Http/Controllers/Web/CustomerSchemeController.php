<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Admin\CustomerSchemeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Scheme;
use App\Models\CustomerScheme;
use App\Models\UserScheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\UserWallet;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Support\Str;

class CustomerSchemeController extends Controller
{
    protected $customerSchemeService;

    public function __construct(CustomerSchemeService $customerSchemeService)
    {
        $this->customerSchemeService = $customerSchemeService;
    }

    public function index(Request $request)
    {
        $users = User::select('id', 'first_name', 'mobile_no')->get();
        $schemes = Scheme::select('id', 'plan_name', 'max_tenure')->get();

        $customerSchemes = $this->customerSchemeService
            ->getCustomerSchemes($request);

        return view('admin.CustomerScheme', compact(
            'customerSchemes',
            'users',
            'schemes'
        ));
    }

    public function payByShop(Request $request)
    {
        $request->validate([
            'user_scheme_id' => 'required|exists:user_schemes,id',
            'amount' => 'required|numeric|min:1',
            // One token per Cash Payment Entry form render (see
            // cashPaymentForm()); a double-click, browser back/resubmit or
            // network retry resends the SAME token and is safely ignored
            // below instead of crediting the wallet twice. Loading the form
            // again always issues a fresh token, so a genuinely separate
            // installment is never blocked.
            'idempotency_key' => 'required|string|max:36',
            'entry_remarks' => 'nullable|string|max:500',
        ]);

        // Cheap early exit for the common (non-concurrent) duplicate-submit
        // case, before taking any lock.
        $alreadyRecorded = SchemePayment::where('idempotency_key', $request->idempotency_key)->first();
        if ($alreadyRecorded) {
            return back()->with('success', 'Payment already recorded — this looks like a duplicate submission, so it was not processed twice.');
        }

        DB::beginTransaction();

        try {

            $userScheme = UserScheme::lockForUpdate()
                ->findOrFail($request->user_scheme_id);

            $scheme = Scheme::findOrFail($userScheme->scheme_id);

            $customer = User::find($userScheme->user_id);
            if (!$customer || $customer->isBlocked()) {
                DB::rollBack();
                return back()->with('error', 'This customer is blocked and cannot receive new payments.');
            }

            //  Prevent payment if already completed or exited
            if ($userScheme->status == 1) {
                DB::rollBack();
                return back()->with('error', 'Scheme already completed');
            }

            if ($userScheme->status == 2) {
                DB::rollBack();
                return back()->with('error', 'Scheme already early exited');
            }

            // Minimum payment rule — every individual installment must meet
            // the scheme's configured minimum (schemes.min_amount). No
            // maximum, no multiples requirement. Early-exit submissions
            // don't carry a real installment amount, so they're exempt.
            $isEarlyExit = $request->has('early_exit') && $request->early_exit == 1;
            if (!$isEarlyExit && $scheme->min_amount !== null && $request->amount < $scheme->min_amount) {
                DB::rollBack();
                return back()->with(
                    'error',
                    'Amount must be at least ₹' . number_format($scheme->min_amount, 2) . ' for this scheme.'
                )->withInput();
            }

            // EARLY EXIT HANDLING (UPDATED)
            if ($request->has('early_exit') && $request->early_exit == 1) {

                // Make comparison case-insensitive
                if (strtolower($scheme->early_exit_allowed) !== 'yes') {
                    DB::rollBack();
                    return back()->with('error', 'Early exit not allowed for this scheme');
                }

                // Convert paid_at to Indian timezone
                $paidAt = \Carbon\Carbon::now('Asia/Kolkata');

                $userScheme->status = 2; // Early Exit
                $userScheme->closed_at = $paidAt;
                $userScheme->save();

                DB::commit();
                return back()->with('success', 'Scheme marked as Early Exit successfully');
            }

            //  Prevent overpayment using max_tenure. max_tenure is NULL for
            // Unlimited-duration schemes by design ("no cap"), and PHP's >=
            // against NULL is always true, so this must stay an explicit
            // null-safe check or every Unlimited scheme would be rejected
            // on its very first payment.
            if ($scheme->max_tenure !== null && $userScheme->installments_paid >= $scheme->max_tenure) {
                $userScheme->status = 1;
                $userScheme->closed_at = \Carbon\Carbon::now('Asia/Kolkata');
                $userScheme->save();
                // This write corrects a scheme that reached max_tenure but was
                // never marked completed; it must be committed (not rolled
                // back) so the correction isn't silently discarded and the
                // row lock isn't held open across requests.
                DB::commit();
                return back()->with('error', 'Scheme tenure already completed');
            }

            $siteInfo = SiteInfo::latest()->first();

            if (!$siteInfo || $siteInfo->gold_selling_price <= 0) {
                throw new \Exception('Gold rate not available');
            }

            $pricePerGram = $siteInfo->gold_selling_price;

            $grams = round($request->amount / $pricePerGram, 6);

            $payment = SchemePayment::create([
                'user_scheme_id' => $userScheme->id,
                'user_id' => $userScheme->user_id,
                'entered_by' => session('admin.id'),
                'entry_remarks' => $request->entry_remarks,
                'scheme_id' => $userScheme->scheme_id,
                'amount' => $request->amount,
                'credited_grams' => $grams,
                'payment_type' => 'cash',
                'idempotency_key' => $request->idempotency_key,
                'payment_status' => 1,
                'paid_at' => now(),
                'metal_type' => 'gold',
                'rate_per_gram' => $pricePerGram
            ]);

            $userScheme->increment('installments_paid');
            $userScheme->increment('total_paid', $request->amount);
            $userScheme->refresh();

            // Compare with max_tenure (same null-safety as the guard above)
            if ($scheme->max_tenure !== null && $userScheme->installments_paid >= $scheme->max_tenure) {
                $userScheme->status = 1; // Completed
                $userScheme->closed_at = \Carbon\Carbon::now('Asia/Kolkata');
                $userScheme->save();
            }

            // Update Wallet
            $wallet = UserWallet::firstOrCreate(
                ['user_id' => $userScheme->user_id],
                ['gold_balance' => 0]
            );

            $wallet->increment('gold_balance', $grams);

            WalletTransaction::create([
                'user_id' => $userScheme->user_id,
                'scheme_payment_id' => $payment->id,
                'metal_type' => 'gold',
                'grams' => $grams,
                'type' => 'credit',
                'remarks' => 'Scheme installment credit (Shop Payment)'
            ]);

            DB::commit();

            return back()->with('success', 'Payment added successfully');

        } catch (\Exception $e) {

            DB::rollBack();

            // A concurrent duplicate submission can race past the early
            // idempotency check above and hit the unique DB constraint on
            // insert instead; treat that exactly like a plain duplicate
            // rather than surfacing it as a generic failure.
            if (SchemePayment::where('idempotency_key', $request->idempotency_key)->exists()) {
                return back()->with('success', 'Payment already recorded — this looks like a duplicate submission, so it was not processed twice.');
            }

            \Log::error('Shop Payment Error', ['error' => $e->getMessage()]);

            if ($e->getMessage() === 'Gold rate not available') {
                return back()->with(
                    'error',
                    'Gold selling price is not configured. Ask the Super Admin to set it under '
                        . 'Dashboard > Mobile App Rates & Banner before collecting this payment.'
                )->withInput();
            }

            return back()->with('error', 'Something went wrong');
        }
    }

    /**
     * Super Admin verification of an already-credited cash payment.
     * Verification is a review step only — it never touches payment_status,
     * installments_paid, the wallet or wallet_transactions, since the gold
     * was already credited the moment the cash payment was recorded.
     */
    public function verifyPayment(Request $request, $id)
    {
        $request->validate([
            'remarks' => 'nullable|string|max:500',
        ]);

        $payment = SchemePayment::where('payment_type', 'cash')->findOrFail($id);

        if ($payment->verified_status) {
            return back()->with('error', 'Payment already verified');
        }

        $payment->update([
            'verified_status' => 1,
            'verified_by' => session('admin.id'),
            'verified_at' => Carbon::now('Asia/Kolkata'),
            'verification_remarks' => $request->remarks,
        ]);

        return back()->with('success', 'Payment verified successfully');
    }

    /**
     * Admin-side scheme enrollment for a walk-in customer. Mirrors the
     * creation logic in the mobile API's joinScheme() (same user_schemes
     * fields/defaults), but skips the mobile app's profile/nominee
     * completeness gate — shop staff enroll customers in person and don't
     * collect nominee details at this step.
     */
    public function enrollForm(Request $request)
    {
        $selectedUser = null;

        if ($request->filled('user_id')) {
            $selectedUser = User::find($request->user_id);
        }

        $users = User::select('id', 'first_name', 'last_name', 'mobile_no')
            ->orderBy('first_name')
            ->get();

        $schemes = Scheme::where('plan_status', 'Active')
            ->where('scheme_type', 'Saving')
            ->orderBy('plan_name')
            ->get();

        // Drives the enrollment form's "eligible schemes" filtering: a
        // customer already enrolled in a scheme (in any status) is blocked
        // by the duplicate check below anyway, so the dropdown hides those
        // schemes up front instead of letting staff pick one that will
        // just bounce back with an error.
        $enrolledSchemeIdsByUser = UserScheme::select('user_id', 'scheme_id')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('scheme_id')->values());

        return view('admin.customers.enroll', compact('users', 'schemes', 'selectedUser', 'enrolledSchemeIdsByUser'));
    }

    public function enrollStore(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'scheme_id' => 'required|exists:schemes,id',
            'admin_remarks' => 'nullable|string|max:1000',
        ]);

        $user = User::findOrFail($request->user_id);
        $scheme = Scheme::findOrFail($request->scheme_id);

        if ($user->isBlocked()) {
            return back()->with('error', 'This customer is blocked and cannot be enrolled in a new scheme.')->withInput();
        }

        $existing = UserScheme::where('user_id', $user->id)
            ->where('scheme_id', $scheme->id)
            ->first();

        if ($existing) {
            return back()->with('error', 'This customer is already enrolled in this scheme.')->withInput();
        }

        $userScheme = DB::transaction(function () use ($user, $scheme, $request) {
            return UserScheme::create([
                'user_id' => $user->id,
                'scheme_id' => $scheme->id,
                'join_amount' => $scheme->min_amount,
                'saving_frequency' => $scheme->saving_frequency ?? 'Monthly',
                'plan_tenure' => $scheme->plan_tenure,
                'plan_tenure_unit' => $scheme->plan_tenure_unit,
                'total_paid' => 0,
                'installments_paid' => 0,
                'status' => 0,
                'joined_at' => Carbon::now('Asia/Kolkata'),
                'admin_remarks' => $request->admin_remarks,
            ]);
        });

        if ($request->boolean('collect_payment_now')) {
            return redirect()
                ->route('admin.payments.add.form', ['user_scheme_id' => $userScheme->id])
                ->with('success', 'Customer enrolled in ' . $scheme->plan_name . '. You can collect the first payment now.');
        }

        return redirect()
            ->route('admin.customer.schemes')
            ->with('success', 'Customer enrolled in ' . $scheme->plan_name . ' successfully.');
    }

    /**
     * Dedicated Cash Payment Entry screen for Customer Management. Submits
     * to the existing payByShop() route — no payment/wallet logic is
     * duplicated here.
     */
    public function cashPaymentForm(Request $request)
    {
        $selectedUserScheme = null;

        if ($request->filled('user_scheme_id')) {
            $selectedUserScheme = UserScheme::with(['user', 'scheme'])->find($request->user_scheme_id);
        }

        $ongoingEnrollments = UserScheme::with(['user', 'scheme'])
            ->where('status', 0)
            ->orderBy('joined_at', 'desc')
            ->get();

        // One fresh token per form render — see payByShop()'s idempotency check.
        $idempotencyKey = (string) Str::uuid();

        return view('admin.customers.cash-payment', compact('ongoingEnrollments', 'selectedUserScheme', 'idempotencyKey'));
    }

    /**
     * Unified Add Payment screen — one form covering both Cash and UPI.
     * Submits to the existing payByShop() or upiPaymentStore() routes
     * depending on the method the staff member picks (JS switches the
     * form's action); no payment/wallet/gold logic is duplicated here,
     * both endpoints are reused exactly as they already exist.
     */
    public function addPaymentForm(Request $request)
    {
        $selectedUserScheme = null;

        if ($request->filled('user_scheme_id')) {
            $selectedUserScheme = UserScheme::with(['user', 'scheme'])->find($request->user_scheme_id);
        } elseif ($request->filled('user_id')) {
            $selectedUserScheme = UserScheme::with(['user', 'scheme'])
                ->where('user_id', $request->user_id)
                ->where('status', 0)
                ->orderBy('joined_at', 'desc')
                ->first();
        }

        $ongoingEnrollments = UserScheme::with(['user', 'scheme'])
            ->where('status', 0)
            ->orderBy('joined_at', 'desc')
            ->get();

        $idempotencyKey = (string) Str::uuid();

        return view('admin.customers.add-payment', compact('ongoingEnrollments', 'selectedUserScheme', 'idempotencyKey'));
    }

    /**
     * Dedicated UPI Payment Entry screen. Submits to upiPaymentStore() below,
     * which records the payment as Pending Verification — unlike cash, no
     * gold is credited at entry time.
     */
    public function upiPaymentForm(Request $request)
    {
        $selectedUserScheme = null;

        if ($request->filled('user_scheme_id')) {
            $selectedUserScheme = UserScheme::with(['user', 'scheme'])->find($request->user_scheme_id);
        }

        $ongoingEnrollments = UserScheme::with(['user', 'scheme'])
            ->where('status', 0)
            ->orderBy('joined_at', 'desc')
            ->get();

        $idempotencyKey = (string) Str::uuid();

        return view('admin.customers.upi-payment', compact('ongoingEnrollments', 'selectedUserScheme', 'idempotencyKey'));
    }

    public function upiPaymentStore(Request $request)
    {
        // Checked before validation: a genuine duplicate resubmission (same
        // idempotency token) also resends the same transaction_reference,
        // which would otherwise fail the uniqueness rule below with a
        // generic error instead of this graceful duplicate message.
        if ($request->filled('idempotency_key') && SchemePayment::where('idempotency_key', $request->idempotency_key)->exists()) {
            return back()->with('success', 'Payment already recorded — this looks like a duplicate submission, so it was not processed twice.');
        }

        $request->validate([
            'user_scheme_id' => 'required|exists:user_schemes,id',
            'amount' => 'required|numeric|min:1',
            'transaction_reference' => 'required|string|max:100|unique:scheme_payments,transaction_reference',
            'screenshot' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'idempotency_key' => 'required|string|max:36',
            'entry_remarks' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();

        try {
            $userScheme = UserScheme::lockForUpdate()->findOrFail($request->user_scheme_id);
            $scheme = Scheme::findOrFail($userScheme->scheme_id);

            $customer = User::find($userScheme->user_id);
            if (!$customer || $customer->isBlocked()) {
                DB::rollBack();
                return back()->with('error', 'This customer is blocked and cannot receive new payments.');
            }

            if ($userScheme->status == 1) {
                DB::rollBack();
                return back()->with('error', 'Scheme already completed');
            }

            if ($userScheme->status == 2) {
                DB::rollBack();
                return back()->with('error', 'Scheme already early exited');
            }

            if ($scheme->min_amount !== null && $request->amount < $scheme->min_amount) {
                DB::rollBack();
                return back()->with(
                    'error',
                    'Amount must be at least ₹' . number_format($scheme->min_amount, 2) . ' for this scheme.'
                )->withInput();
            }

            $screenshotPath = $this->storeUpiScreenshot($request);

            SchemePayment::create([
                'user_scheme_id' => $userScheme->id,
                'user_id' => $userScheme->user_id,
                'entered_by' => session('admin.id'),
                'entry_remarks' => $request->entry_remarks,
                'scheme_id' => $userScheme->scheme_id,
                'amount' => $request->amount,
                'payment_type' => 'upi',
                'transaction_reference' => $request->transaction_reference,
                'screenshot_path' => $screenshotPath,
                'idempotency_key' => $request->idempotency_key,
                'payment_status' => 0, // Pending Verification — no gold credited yet
                'paid_at' => now(),
            ]);

            DB::commit();

            return back()->with('success', 'UPI payment recorded and is pending verification.');

        } catch (\Exception $e) {
            DB::rollBack();

            if (SchemePayment::where('idempotency_key', $request->idempotency_key)->exists()) {
                return back()->with('success', 'Payment already recorded — this looks like a duplicate submission, so it was not processed twice.');
            }

            \Log::error('UPI Payment Entry Error', ['error' => $e->getMessage()]);

            return back()->with('error', 'Something went wrong')->withInput();
        }
    }

    /**
     * Queue for Admin/Super Admin to review UPI payments: those still
     * Pending Verification, and those Rejected but not yet resubmitted
     * (a rejected entry that already has a resubmission is superseded and
     * drops off this queue; its resubmission appears in Pending instead).
     */
    public function upiVerificationQueue()
    {
        $pendingPayments = SchemePayment::with(['user', 'scheme', 'enteredBy'])
            ->where('payment_type', 'upi')
            ->where('payment_status', 0)
            ->latest('paid_at')
            ->get();

        $rejectedPayments = SchemePayment::with(['user', 'scheme', 'enteredBy', 'rejectedBy'])
            ->where('payment_type', 'upi')
            ->where('payment_status', 2)
            ->whereDoesntHave('resubmission')
            ->latest('rejected_at')
            ->get();

        return view('admin.customers.upi-verification', compact('pendingPayments', 'rejectedPayments'));
    }

    /**
     * Approve a Pending UPI payment: credit gold exactly once using the same
     * calculation as cash, then mark the enrollment complete if this payment
     * reached the scheme's max_tenure (same null-safe check as payByShop()).
     */
    public function approveUpiPayment(Request $request, $id)
    {
        $request->validate([
            'remarks' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();

        try {
            $payment = SchemePayment::where('payment_type', 'upi')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($payment->payment_status != 0) {
                DB::rollBack();
                return back()->with('error', 'This UPI payment is not pending verification and cannot be approved again.');
            }

            $userScheme = UserScheme::lockForUpdate()->findOrFail($payment->user_scheme_id);
            $scheme = Scheme::findOrFail($payment->scheme_id);

            $siteInfo = SiteInfo::latest()->first();

            if (!$siteInfo || $siteInfo->gold_selling_price <= 0) {
                throw new \Exception('Gold rate not available');
            }

            $pricePerGram = $siteInfo->gold_selling_price;
            $grams = round($payment->amount / $pricePerGram, 6);

            $payment->update([
                'credited_grams' => $grams,
                'payment_status' => 1,
                'verified_status' => 1,
                'verified_by' => session('admin.id'),
                'verified_at' => Carbon::now('Asia/Kolkata'),
                'verification_remarks' => $request->remarks,
            ]);

            $userScheme->increment('installments_paid');
            $userScheme->increment('total_paid', $payment->amount);
            $userScheme->refresh();

            if ($scheme->max_tenure !== null && $userScheme->installments_paid >= $scheme->max_tenure) {
                $userScheme->status = 1;
                $userScheme->closed_at = Carbon::now('Asia/Kolkata');
                $userScheme->save();
            }

            $wallet = UserWallet::firstOrCreate(
                ['user_id' => $payment->user_id],
                ['gold_balance' => 0]
            );
            $wallet->increment('gold_balance', $grams);

            WalletTransaction::create([
                'user_id' => $payment->user_id,
                'scheme_payment_id' => $payment->id,
                'metal_type' => 'gold',
                'grams' => $grams,
                'type' => 'credit',
                'remarks' => 'Scheme installment credit (UPI Payment)'
            ]);

            DB::commit();

            return back()->with('success', 'UPI payment approved and gold credited.');

        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('UPI Payment Approval Error', ['error' => $e->getMessage()]);

            if ($e->getMessage() === 'Gold rate not available') {
                return back()->with(
                    'error',
                    'Gold selling price is not configured. Ask the Super Admin to set it under '
                        . 'Dashboard > Mobile App Rates & Banner before approving this payment.'
                );
            }

            return back()->with('error', 'Something went wrong');
        }
    }

    /**
     * Reject a Pending UPI payment. Never touches the wallet or
     * installments_paid — a screenshot or transaction ID alone is not proof
     * of payment, so nothing is credited until an explicit approval.
     */
    public function rejectUpiPayment(Request $request, $id)
    {
        $request->validate([
            'rejection_remarks' => 'required|string|max:500',
        ]);

        $payment = SchemePayment::where('payment_type', 'upi')->findOrFail($id);

        if ($payment->payment_status != 0) {
            return back()->with('error', 'This UPI payment is not pending verification and cannot be rejected.');
        }

        $payment->update([
            'payment_status' => 2, // rejected
            'rejected_by' => session('admin.id'),
            'rejected_at' => Carbon::now('Asia/Kolkata'),
            'rejection_remarks' => $request->rejection_remarks,
        ]);

        return back()->with('success', 'UPI payment rejected.');
    }

    /**
     * Staff correction of a rejected UPI payment. Resubmitting never edits
     * the original row — it creates a new linked payment (previous_payment_id)
     * so the original transaction ID, screenshot and rejection remarks stay
     * intact as history, and the new one returns to Pending Verification.
     */
    public function resubmitUpiForm($id)
    {
        $payment = SchemePayment::with(['user', 'scheme'])
            ->where('payment_type', 'upi')
            ->where('payment_status', 2)
            ->findOrFail($id);

        if ($payment->resubmission()->exists()) {
            return redirect()->route('admin.upi.verifications')
                ->with('error', 'This rejected payment has already been resubmitted.');
        }

        return view('admin.customers.upi-resubmit', compact('payment'));
    }

    public function resubmitUpiStore(Request $request, $id)
    {
        if ($request->filled('idempotency_key') && SchemePayment::where('idempotency_key', $request->idempotency_key)->exists()) {
            return back()->with('success', 'Payment already recorded — this looks like a duplicate submission, so it was not processed twice.');
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'transaction_reference' => 'required|string|max:100|unique:scheme_payments,transaction_reference',
            'screenshot' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'idempotency_key' => 'required|string|max:36',
        ]);

        DB::beginTransaction();

        try {
            $original = SchemePayment::where('payment_type', 'upi')
                ->where('payment_status', 2)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($original->resubmission()->exists()) {
                DB::rollBack();
                return back()->with('error', 'This rejected payment has already been resubmitted.');
            }

            $userScheme = UserScheme::findOrFail($original->user_scheme_id);
            $scheme = Scheme::findOrFail($original->scheme_id);

            if ($userScheme->status == 1) {
                DB::rollBack();
                return back()->with('error', 'Scheme already completed');
            }

            if ($userScheme->status == 2) {
                DB::rollBack();
                return back()->with('error', 'Scheme already early exited');
            }

            if ($scheme->min_amount !== null && $request->amount < $scheme->min_amount) {
                DB::rollBack();
                return back()->with(
                    'error',
                    'Amount must be at least ₹' . number_format($scheme->min_amount, 2) . ' for this scheme.'
                )->withInput();
            }

            $screenshotPath = $this->storeUpiScreenshot($request) ?? $original->screenshot_path;

            SchemePayment::create([
                'user_scheme_id' => $original->user_scheme_id,
                'user_id' => $original->user_id,
                'entered_by' => session('admin.id'),
                'scheme_id' => $original->scheme_id,
                'amount' => $request->amount,
                'payment_type' => 'upi',
                'transaction_reference' => $request->transaction_reference,
                'screenshot_path' => $screenshotPath,
                'idempotency_key' => $request->idempotency_key,
                'payment_status' => 0, // back to Pending Verification
                'previous_payment_id' => $original->id,
                'paid_at' => now(),
            ]);

            DB::commit();

            return redirect()->route('admin.upi.verifications')
                ->with('success', 'Corrected UPI payment resubmitted for verification.');

        } catch (\Exception $e) {
            DB::rollBack();

            if (SchemePayment::where('idempotency_key', $request->idempotency_key)->exists()) {
                return back()->with('success', 'Payment already recorded — this looks like a duplicate submission, so it was not processed twice.');
            }

            \Log::error('UPI Payment Resubmission Error', ['error' => $e->getMessage()]);

            return back()->with('error', 'Something went wrong')->withInput();
        }
    }

    private function storeUpiScreenshot(Request $request): ?string
    {
        if (!$request->hasFile('screenshot')) {
            return null;
        }

        $file = $request->file('screenshot');
        $destinationPath = public_path('uploads/upi-screenshots');

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }

        $fileName = uniqid('upi_') . '.' . $file->getClientOriginalExtension();
        $file->move($destinationPath, $fileName);

        return 'uploads/upi-screenshots/' . $fileName;
    }
}
