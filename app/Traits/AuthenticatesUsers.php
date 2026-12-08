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

        // The password is checked before anything about the account is said: an unknown email or
        // phone number, a wrong password and an account with no password yet all get the one
        // failed message, and each account found costs one hash check (none found costs one too).
        $matched = $this->accountsWithPassword(
            $this->loginAccounts((string) $request->input($this->username())),
            (string) $request->input('password'),
        );

        if ($matched === []) {
            $this->incrementLoginAttempts($request);

            return $this->sendFailedLoginResponse($request);
        }

        // One phone number can belong to accounts in more than one school. The person has shown
        // the password, so they choose the school; nothing about the accounts was said before.
        if (count($matched) > 1) {
            $request->session()->put(self::CHOOSE_SCHOOL_KEY, [
                'ids' => array_map(fn (User $user) => (int) $user->id, $matched),
                'remember' => $request->filled('remember'),
                'until' => now()->addMinutes(10)->getTimestamp(),
            ]);

            return redirect()->route('login.choose-school');
        }

        return $this->finishLogin($request, $matched[0], $request->filled('remember'));
    }

    /** Session key for accounts whose password matched, waiting for the person to choose a school. */
    public const CHOOSE_SCHOOL_KEY = 'login.choose_school';

    /**
     * The accounts an email or phone number names. An email matches its one account. A phone
     * number is read with each school's own country as the default when it has no country code,
     * so 0772 123456 means a Ugandan number for a Ugandan school and a Kenyan one for a Kenyan school.
     *
     * @return list<User>
     */
    protected function loginAccounts(string $login): array
    {
        $login = trim($login);
        if ($login === '') {
            return [];
        }

        if (str_contains($login, '@')) {
            return User::where('email', $login)->with('userprofile')->get()->all();
        }

        if (! preg_match('/^\+?[0-9][0-9\s().-]{5,}$/', $login)) {
            return [];
        }

        $countries = School::query()->distinct()->pluck('registration_country')
            ->map(fn ($country) => trim((string) $country) ?: 'Uganda')
            ->push('Uganda')->unique()->values();

        $found = [];
        foreach ($countries as $country) {
            $query = User::query()->with('userprofile')->matchingPhone($login, $country)
                ->where(function ($scope) use ($country) {
                    $scope->whereHas('school', function ($school) use ($country) {
                        $country === 'Uganda'
                            ? $school->where(fn ($q) => $q->where('registration_country', 'Uganda')->orWhereNull('registration_country')->orWhere('registration_country', ''))
                            : $school->where('registration_country', $country);
                    });
                    if ($country === 'Uganda') {
                        $scope->orWhereNull('school_id');
                    }
                });
            foreach ($query->orderBy('id')->get() as $user) {
                $found[$user->id] = $user;
            }
        }

        return array_values($found);
    }

    /**
     * The accounts whose password is the one typed. Every account costs one hash check, and no
     * account costs one check against a fixed hash.
     *
     * @param  list<User>  $accounts
     * @return list<User>
     */
    protected function accountsWithPassword(array $accounts, string $plain): array
    {
        if ($accounts === []) {
            $this->passwordMatches(null, $plain);

            return [];
        }

        return array_values(array_filter($accounts, fn (User $user) => $this->passwordMatches($user, $plain)));
    }

    /**
     * Log in an account whose password matched: say why it cannot log in if it cannot, send an
     * unconfirmed email to code entry, and otherwise start the session.
     */
    protected function finishLogin(Request $request, User $user, bool $remember)
    {
        if ($blocked = $this->accountStateErrors($user)) {
            $this->incrementLoginAttempts($request);

            throw ValidationException::withMessages($blocked)->redirectTo(route('login'));
        }

        // Security (2026-10): a password alone must not open an account whose email was never
        // confirmed. Park the user on the code-entry screen; the code signs them in.
        if (EmailVerificationGate::needsVerification($user)) {
            return app(EmailVerificationGate::class)->sendToCodeEntry($request, $user);
        }

        $this->guard()->login($user, $remember);

        return $this->sendLoginResponse($request);
    }

    /** The schools to choose from, for accounts whose password matched in the last ten minutes. */
    public function showSchoolChoice(Request $request)
    {
        $accounts = $this->pendingSchoolChoice($request);
        if ($accounts === []) {
            return redirect()->route('login');
        }

        return view('auth.choose-school', ['accounts' => $accounts]);
    }

    public function chooseSchool(Request $request)
    {
        $accounts = $this->pendingSchoolChoice($request);
        $chosen = collect($accounts)->firstWhere('id', (int) $request->input('account'));
        if ($chosen === null) {
            $request->session()->forget(self::CHOOSE_SCHOOL_KEY);

            return redirect()->route('login');
        }

        $remember = (bool) ($request->session()->pull(self::CHOOSE_SCHOOL_KEY)['remember'] ?? false);

        return $this->finishLogin($request, $chosen, $remember);
    }

    /** @return list<User> */
    private function pendingSchoolChoice(Request $request): array
    {
        $pending = $request->session()->get(self::CHOOSE_SCHOOL_KEY);
        if (! is_array($pending) || ($pending['until'] ?? 0) < now()->getTimestamp()) {
            return [];
        }

        return User::query()->with(['school', 'userprofile'])->whereIn('id', (array) ($pending['ids'] ?? []))->orderBy('id')->get()->all();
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
     * Get the needed authorization credentials from the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function credentials(Request $request)
    {
        return $request->only($this->username(), 'password');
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
