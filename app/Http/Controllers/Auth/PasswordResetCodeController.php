<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Authentication;
use App\Models\User;
use App\Services\Auth\PasswordResetCodeIssuer;
use App\Services\Auth\PasswordResetDeliveryException;
use App\Services\TeacherAccountInviteService;
use App\Support\PendingPassword;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetCodeController extends Controller
{
    /** Wrong tries before a reset code stops working (the same limit as the verify-email code). */
    public const MAX_ATTEMPTS = 5;

    public const WRONG_CODE = "That code doesn't match. Check the latest email from KlassApp and try again.";

    public const EXPIRED_CODE = 'That code has expired. Send a new code and use it within '.PasswordResetCodeIssuer::MINUTES.' minutes.';

    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Show the code entry form.
     */
    public function showCodeForm(Request $request)
    {
        $email = $request->query('email', session('reset_email'));
        if (!$email) {
            return redirect()->route('password.email')
                ->withErrors(['email' => 'Please enter your email first.']);
        }

        return view('auth.reset-code', ['email' => $email]);
    }

    /**
     * Verify the reset code and redirect to the password reset form.
     */
    public function verifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code'  => 'required|string|size:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user && PendingPassword::isUnset($user)) {
            if ((int) $user->usergroup_id === 5) {
                app(TeacherAccountInviteService::class)->inviteIfNeeded($user, null);
            }

            return back()->withErrors(['code' => self::WRONG_CODE]);
        }

        $auth = $user
            ? Authentication::where('user_id', $user->id)
                ->where('type', 'password_reset')
                ->where('status', 0)
                ->where('expires_on', '>=', Carbon::now())
                ->orderBy('id', 'desc')
                ->first()
            : null;

        // Same response when the email is unknown and when the code is wrong or
        // already used. A distinct message would show that the address has an
        // account. Only someone holding the latest code learns that it expired.
        if (!$user || !$auth || ! hash_equals((string) $auth->token, (string) $request->code)) {
            // A code stops working after MAX_ATTEMPTS wrong tries. The answer stays the same,
            // so it does not show whether the address has an account.
            if ($auth) {
                $auth->attempts = (int) $auth->attempts + 1;
                if ($auth->attempts >= self::MAX_ATTEMPTS) {
                    $auth->status = 2;
                }
                $auth->save();
            }

            $expired = $user && Authentication::where('user_id', $user->id)
                ->where('type', 'password_reset')
                ->where('status', 0)
                ->where('expires_on', '<', Carbon::now())
                ->where('token', (string) $request->code)
                ->exists();

            return back()->withErrors(['code' => $expired ? self::EXPIRED_CODE : self::WRONG_CODE]);
        }

        // Mark code as used
        $auth->status = 1;
        $auth->save();

        // Generate a password reset token for the user and redirect to reset form
        $token = Password::getRepository()->create($user);

        return redirect()->route('password.reset.form', [
            'token' => $token,
            'email' => $user->email,
        ]);
    }

    /**
     * Resend the reset code.
     */
    public function resendCode(Request $request)
    {
        $email = $request->input('email');
        if (!$email) {
            return redirect()->route('password.email')
                ->withErrors(['email' => 'Please enter your email first.']);
        }

        $user = User::where('email', $email)->first();
        if ($user && PendingPassword::isUnset($user)) {
            if ((int) $user->usergroup_id === 5) {
                app(TeacherAccountInviteService::class)->inviteIfNeeded($user, null);
            }

            return redirect()->route('password.reset.code', ['email' => $email])
                ->with('status', 'A new code has been sent to your email.');
        }
        if ($user) {
            try {
                app(PasswordResetCodeIssuer::class)->issue($user, $request->ip());
            } catch (PasswordResetDeliveryException $e) {
                // Reported by the issuer. Same answer as for an unknown address.
            }
        }

        return redirect()->route('password.reset.code', ['email' => $email])
            ->with('status', 'A new code has been sent to your email.');
    }
}
