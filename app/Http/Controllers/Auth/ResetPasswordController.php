<?php
/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationGate;
use App\Services\TeacherAccountInviteService;
use App\Support\PendingPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     * /home is not a registered route; send each role to its own dashboard.
     */
    public function redirectTo(): string
    {
        return \App\Helpers\AuthRedirectHelper::dashboardPathForUser($this->guard()->user());
    }

    /**
     * Set by resetPassword() when the user's email is not verified, so the
     * response parks on the code-entry screen instead of the base trait's
     * autologin.
     */
    private bool $pendingVerificationAfterReset = false;

    private bool $refusedUnsetPassword = false;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * One new password, no confirm field (P4). The Show button lets people check what they typed.
     */
    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults()],
        ];
    }

    protected function validationErrorMessages()
    {
        return ['password.min' => 'Use at least 8 characters.'];
    }

    /**
     * Display the password reset view for the given token.
     *
     * Accepts the token from either the route parameter (path-style)
     * or query string (default Laravel notification format).
     */
    public function showResetForm(Request $request)
    {
        $token = $request->route()->parameter('token')
              ?? $request->query('token');

        return view('auth.reset-password')->with(
            ['token' => $token, 'email' => $request->email]
        );
    }

    /**
     * Finish the reset, then only sign the user in when their email is
     * verified. Otherwise park them on the code-entry screen with a fresh
     * code — a reset e-mail matching the account's (unverified) address is
     * the same proof level as the password login the gate already covers.
     */
    protected function resetPassword($user, $password)
    {
        if (PendingPassword::isUnset($user)) {
            $this->refusedUnsetPassword = true;
            if ((int) $user->usergroup_id === 5) {
                app(TeacherAccountInviteService::class)->inviteIfNeeded($user, null);
            }

            return;
        }

        $this->setUserPassword($user, $password);

        $user->setRememberToken(Str::random(60));
        // The reset is the password change imported accounts were waiting for.
        $user->is_reset = 0;

        $user->save();

        event(new PasswordReset($user));

        // No log in here: the person logs in with the new password. Other sessions end because
        // AuthenticateSessionUnlessImpersonating refuses a session that holds the old hash, and
        // the remember token above is new.
    }

    protected function sendResetResponse(Request $request, $response)
    {
        if ($request->wantsJson()) {
            if ($this->refusedUnsetPassword) {
                return new JsonResponse([
                    'message' => 'This account has not finished setup. Use the link in your email to set a password.',
                ], 422);
            }

            return new JsonResponse(['message' => trans($response)], 200);
        }

        if ($this->refusedUnsetPassword) {
            return redirect()->route('password.email')
                ->withErrors(['email' => 'This account has not finished setup. Use the link in your email to set a password.']);
        }

        return redirect()->route('password.changed')->with('password_changed', true);
    }

    /**
     * Every broker failure (unknown email, invalid, expired, or used token,
     * throttled) uses one message. Distinct wording would show whether an
     * account exists.
     */
    protected function sendResetFailedResponse(Request $request, $response)
    {
        $message = trans('passwords.link');

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                'email' => [$message],
            ]);
        }

        return redirect()->back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $message]);
    }
}
