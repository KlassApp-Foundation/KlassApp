<?php

namespace App\Http\Controllers;

use App\Mail\EarlyAccessAccountMail;
use App\Models\Country;
use App\Models\EarlyAccessRequest;
use App\Models\User;
use App\Notifications\EarlyAccessRequestedNotification;
use App\Services\DemoSchoolCommsGuard;
use App\Services\EarlyAccessOpsWebhook;
use App\Support\PhoneCountry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EarlyAccessController extends Controller
{
    /**
     * Friendly, inline-only validation messages (no developer field names).
     */
    public const MESSAGES = [
        'school_name.required' => 'Enter your school\'s name.',
        'school_name.max' => 'Please shorten the school name to 255 characters or fewer.',
        'contact_name.required' => 'Enter your name.',
        'contact_name.max' => 'Please shorten your name to 255 characters or fewer.',
        'contact_role.required' => 'Please tell us your role at the school, for example head teacher.',
        'contact_role.max' => 'Please shorten your role to 120 characters or fewer.',
        'email.required' => 'Enter an email address like name@school.org.',
        'email.email' => 'Enter an email address like name@school.org.',
        'email.max' => 'Please use an email address of 255 characters or fewer.',
        'phone.required' => 'Enter a phone number we can reach you on.',
        'phone.max' => 'Please shorten the phone number to 50 characters or fewer.',
        'country.required' => 'Choose your country first. We add the code for you.',
        'country.in' => 'Please choose your country from the list.',
        'approx_students.required' => 'Please tell us roughly how many students you have.',
        'approx_students.integer' => 'Please enter the number of students as a whole number, like 300.',
        'approx_students.min' => 'Please enter at least 1 student.',
        'approx_students.max' => 'Please enter a number of students up to 1,000,000.',
        'consent.accepted' => 'Please tick the box to let us store your details and contact you.',
    ];

    public function show(Request $request)
    {
        return response()
            ->view('auth.early-access', [
                'privacyUrl' => self::privacyNoticeUrl(),
                'countries' => self::countryOptions(),
                'submitted' => (bool) session('early_access_submitted'),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function store(Request $request)
    {
        // Spam trap: a person never fills this hidden field. Accept and drop.
        if ($request->filled('website')) {
            return redirect()->route('early-access.show')
                ->with('early_access_submitted', true)
                ->with('early_access_email', (string) $request->input('email'));
        }

        $validated = $request->validate([
            'school_name' => 'required|string|max:255',
            'contact_name' => 'required|string|max:255',
            'contact_role' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'country' => ['required', 'string', Rule::in(self::countryOptions())],
            'approx_students' => 'required|integer|min:1|max:1000000',
            'consent' => 'accepted',
        ], self::MESSAGES);

        $phone = PhoneCountry::normalise($validated['phone'], $validated['country']);
        if ($phone === null) {
            throw ValidationException::withMessages([
                'phone' => PhoneCountry::error($validated['country'], false),
            ]);
        }
        $validated['phone'] = $phone;

        unset($validated['consent']);
        $validated['consented_at'] = now();

        $earlyAccess = EarlyAccessRequest::create($validated);

        Log::info('Early access request received', ['early_access_request_id' => $earlyAccess->id]);

        app(EarlyAccessOpsWebhook::class)->queue($earlyAccess, 'created');

        try {
            $admins = User::where('usergroup_id', 1)->where('status', 'active')->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new EarlyAccessRequestedNotification($earlyAccess));
            }
        } catch (\Throwable $e) {
            Log::warning('Early access request: admin notification failed', [
                'early_access_request_id' => $earlyAccess->id,
                'exception' => $e::class,
            ]);
        }

        // Same lookup on every submit. The page does not change either way.
        // Only an active account is emailed, and the demo mail guard still applies.
        $this->queueActiveAccountEmail($validated['email'], $earlyAccess->id);

        return redirect()->route('early-access.show')
            ->with('early_access_submitted', true)
            ->with('early_access_email', $validated['email']);
    }

    /**
     * Queue a sign-in email when this address is an active account.
     * A missing account, an inactive account, and a demo-school account
     * all leave the queue untouched. Failures stay off the HTTP response.
     */
    private function queueActiveAccountEmail(string $email, int $requestId): void
    {
        $normal = mb_strtolower(trim($email));
        if ($normal === '') {
            return;
        }

        // Both checks run for every submit, so a new address and an existing
        // one do the same lookups before the queue decision.
        $blocked = DemoSchoolCommsGuard::blocksEmail($normal);
        $user = User::query()
            ->where('status', 'active')
            ->whereRaw('lower(email) = ?', [$normal])
            ->first(['id', 'email']);

        if ($user !== null && DemoSchoolCommsGuard::blocksUser((int) $user->id)) {
            $blocked = true;
        }

        if ($blocked || $user === null || ! is_string($user->email) || trim($user->email) === '') {
            return;
        }

        try {
            Mail::to($user->email)->queue(new EarlyAccessAccountMail(
                loginUrl: route('login'),
                resetUrl: route('password.email'),
            ));
        } catch (\Throwable $e) {
            Log::warning('Early access account email could not be queued', [
                'early_access_request_id' => $requestId,
                'exception' => $e::class,
            ]);
        }
    }

    /**
     * The same value the demo WhatsApp welcome links to (PRIVACY_NOTICE_URL).
     * Empty means no link; no default URL is invented.
     */
    public static function privacyNoticeUrl(): string
    {
        return trim((string) config('services.whatsapp.privacy_notice_url'));
    }

    /**
     * Country select options: the app's active countries table merged with
     * a small generic list (config klassapp.countries), sorted, "Other" last.
     *
     * @return list<string>
     */
    public static function countryOptions(): array
    {
        $names = (array) config('klassapp.countries', []);

        try {
            $names = array_merge($names, Country::query()->where('status', 1)->pluck('name')->all());
        } catch (\Throwable) {
            // No countries table (fresh install): the generic list is enough.
        }

        $names = array_values(array_unique(array_filter(array_map(
            fn ($name) => trim((string) $name),
            $names
        ), fn ($name) => $name !== '' && strcasecmp($name, 'Other') !== 0)));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        $names[] = 'Other';

        return $names;
    }
}
