<?php

namespace App\Traits;

use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Traits\ThrottlesLogins;
use App\Traits\RedirectsUsers;
use App\Services\EmailVerificationGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;

trait AuthenticatesUsers
{
    use RedirectsUsers, ThrottlesLogins;

    /**
     * Show the application's login form.
     *
     * @return \Illuminate\Http\Response
     */


    /**
     * Handle a login request to the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);

        // If the class is using the ThrottlesLogins trait, we can automatically throttle
        // the login attempts for this application. We'll key this by the username and
        // the IP address of the client making these requests into this application.
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        // The password is checked before anything about the account is said: an unknown address,
        // a wrong password and an account with no password yet all get the one failed message,
        // and each costs one hash check, so the reply and its timing say nothing about the address.
        $user = User::where('email', (string) $request->input($this->username()))->with('userprofile')->first();

        if (! $this->passwordMatches($user, (string) $request->input('password'))) {
            $this->incrementLoginAttempts($request);

            return $this->sendFailedLoginResponse($request);
        }

        // Only someone who knows the password learns why the account cannot log in.
        if ($blocked = $this->accountStateErrors($user)) {
            $this->incrementLoginAttempts($request);

            throw ValidationException::withMessages($blocked);
        }

        $result = $this->attemptLogin($request);

        if ($result === true) {
            return $this->sendLoginResponse($request);
        }

        if ($result instanceof RedirectResponse) {
            // The password matched but the account's email is not verified
            // yet: attemptLogin parked it on the code-entry screen.
            return $result;
        }

        // If the login attempt was unsuccessful we will increment the number of attempts
        // to login and redirect the user back to the login form. Of course, when this
        // user surpasses their maximum number of attempts they will get locked out.
        $this->incrementLoginAttempts($request);

        return $this->sendFailedLoginResponse($request);
    }

    /**
     * Validate the user login request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
*/
    protected function validateLogin(Request $request)
    {
        $this->validate($request, [
            $this->username() => 'required|string',
            'password' => 'required|string',
        ]);
    }

    /**
     * One hash check whatever the address: against the account's password when there is one,
     * otherwise against a fixed hash, so an unknown address takes as long as a wrong password.
     */
    protected function passwordMatches(?User $user, string $plain): bool
    {
        $usable = $user !== null && $plain !== '' && ! \App\Support\PendingPassword::isUnset($user);
        $matches = Hash::check($plain, $usable ? (string) $user->password : self::unusableHash());

        return $usable && $matches;
    }

    private static function unusableHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(\Illuminate\Support\Str::random(40));
    }

    /**
     * Why an account whose password matched cannot log in, or [] when it can. Asked only after
     * the password matched.
     *
     * @return array<string, array<int, string>>
     */
    protected function accountStateErrors(User $user): array
    {
        $profileStatus = $user->userprofile?->status;

        if ($profileStatus === 'inactive') {
            return [$this->username() => ['You are suspended by site admin']];
        }

        if ($profileStatus === 'exit') {
            return [$this->username() => ['You have exited this school']];
        }

        if (! $this->schoolAllowsLogin($user)) {
            return ['password' => ['Invalid Credentials.You are not in this school']];
        }

        if (! $this->loginSwitchAllows($user)) {
            return [$this->username() => [trans('auth.failed')]];
        }

        return [];
    }

    private function schoolAllowsLogin(User $user): bool
    {
        if ((int) $user->usergroup_id === 1) {
            return true;
        }

        if ((int) $user->usergroup_id === 7 && $user->school_id === null) {
            return \Illuminate\Support\Facades\DB::table('student_parent_links')
                ->where('parent_id', $user->id)
                ->where('status', 1)
                ->whereNotNull('school_id')
                ->whereIn('school_id', School::query()->where('status', 1)->pluck('id'))
                ->exists();
        }

        return School::IsActive($user->school_id)->exists();
    }

    /**
     * Platform-wide login switch (2026-09-20). Site admins (usergroup 1) always bypass it, so the
     * people who can turn it back on are never locked out. A missing or empty setting means on;
     * only an explicit off-value blocks. Each school is gated by its own setting only.
     */
    private function loginSwitchAllows(User $user): bool
    {
        if ((int) $user->usergroup_id === 1) {
            return true;
        }

        $school = $user->school;
        $loginStatus = $school ? $school->loginStatus() : \Config::get('settings.login_status');

        return $loginStatus === null || $loginStatus === '' || (int) $loginStatus === 1;
    }

    /**
     * Attempt to log the user into the application.
     *
     * @return bool|RedirectResponse true (and the session is logged in) on
     * success, false on bad credentials, or a redirect to the verification
     * code screen when the password matched an unverified-account email.
     */
    protected function attemptLogin(Request $request)
    {
        $user = $this->resolveLoginUser((string) $request->input('email'));

        if (!$user) {
            return false;
        }

        $plain = (string) $request->input('password');
        if ($plain === '' || \App\Support\PendingPassword::isUnset($user)) {
            return false;
        }

        if (!Hash::check($plain, (string) $user->password)) {
            return false;
        }

        // Security (2026-10): a password alone must not open an account whose
        // email was never confirmed. Park the user on the code-entry screen;
        // confirming the code from there signs them in.
        if (EmailVerificationGate::needsVerification($user)) {
            return app(EmailVerificationGate::class)->sendToCodeEntry($request, $user);
        }

        $this->guard()->login($user, $request->filled('remember'));

        return true;
    }

    /**
     * Get the needed authorization credentials from the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function credentials(Request $request)
    {
        return $request->only($this->username(), 'password');
    }

    protected function resolveLoginUser(string $login)
    {
        $login = trim($login);

        if ($login === '') {
            return null;
        }

        // Prioritize exact email match first — most common login method
        $exact = User::where('email', $login)->first();
        if ($exact) {
            return $exact;
        }

        return User::query()
            ->where(function ($query) use ($login) {
                $query->where('registration_number', $login)
                    ->orWhere('name', $login)
                    ->orWhere(function ($phone) use ($login) {
                        $phone->matchingPhone($login);
                    });
            })
            ->orderBy('id')
            ->first();
    }



    /**
     * Send the response after the user was authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();

        $this->clearLoginAttempts($request);

        $user = $this->guard()->user();

        if ((int) $user->is_reset === 1) {
            return redirect()->route('password.force-change');
        }

        return $this->authenticated($request, $user)
                ?: redirect()->intended($this->redirectPath());
    }

    /**
     * The user has been authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return mixed
     */
    protected function authenticated(Request $request, $user)
    {
        //
    }

    /**
     * Get the failed login response instance.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        throw ValidationException::withMessages([
            $this->username() => [trans('auth.failed')],
        ]);
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function username()
    {
         return 'email';
    }

    /**
     * Log the user out of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->invalidate();

        return $this->loggedOut($request) ?: redirect('/');
    }

    /**
     * The user has logged out of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    protected function loggedOut(Request $request)
    {
        //
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return \Illuminate\Contracts\Auth\StatefulGuard
     */
    protected function guard()
    {
        return Auth::guard();
    }
}
