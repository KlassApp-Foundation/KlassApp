<?php

namespace App\Services;

use App\Onboarding\OnboardingProgress;
use App\Models\School;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Support\Facades\DB;

/**
 * The admin dashboard's setup bar data, and the school's currency for money labels elsewhere. The
 * dashboard figures themselves come from App\Services\Dashboard\SchoolDashboardFigures.
 *
 * Contract:
 *  - ONE step count: OnboardingStepsService (progress + neutral labels).
 *  - Running summary lines: OnboardingProgress, filled from the playbook.
 *  - Money strings use the school's currency (school_details meta `currency`,
 *    default UGX) and the compact KlassApp style ("UGX 30.5M").
 *  - Everything is school-scoped and counts active accounts only.
 *  - No fabricated data: empty sources produce empty/​mid states, never placeholders.
 */
class DashboardV2DataService
{
    public function build(School $school, User $user): array
    {
        return [
            'schoolName' => (string) $school->name,
            'setup' => $this->setup($school, $user),
        ];
    }

    // ─────────────────────────────── shared ────────────────────────────────

    /**
     * The school's currency code. An explicit setting wins (so a school can
     * switch to USD); otherwise the school's country decides — Uganda is UGX,
     * not "unset", so the dashboard stops nagging about a currency the school
     * already uses. Null only when neither is known.
     */
    public function currencyFor(int $sid): ?string
    {
        $meta = DB::table('school_details')
            ->where('school_id', $sid)
            ->where('meta_key', 'currency')
            ->value('meta_value');

        if (is_string($meta)) {
            $meta = trim($meta);
            if ($meta !== '' && $meta !== '-') {
                return strtoupper($meta);
            }
        }

        $country = DB::table('schools')->where('id', $sid)->value('registration_country');
        $code = \App\Onboarding\Country\CountryProfiles::forCountry(
            is_string($country) ? $country : null
        )->currency();

        return is_string($code) && $code !== '' ? strtoupper($code) : null;
    }

    public function compactMoney(float|int|null $amount): string
    {
        $amount = (float) $amount;
        if ($amount >= 1_000_000) {
            return rtrim(rtrim(number_format($amount / 1_000_000, 1, '.', ''), '0'), '.').'M';
        }
        if ($amount >= 1_000) {
            return rtrim(rtrim(number_format($amount / 1_000, 1, '.', ''), '0'), '.').'K';
        }

        return number_format($amount, 0);
    }

    // ─────────────────────────────── setup ─────────────────────────────────

    private function setup(School $school, User $user): array
    {
        $progress = OnboardingStepsService::progress($school, (int) $user->id);
        $steps = collect(OnboardingStepsService::steps($school, (int) $user->id))->keyBy('key');

        $label = function (string $key) use ($steps, $school): string {
            $step = $steps->get($key) ?? ['label' => ucfirst($key)];

            return OnboardingStepsService::displayLabel($key, $step, $school);
        };

        $labels = [];
        foreach (array_keys($progress['labels']) as $key) {
            $labels[$key] = $label((string) $key);
        }

        $next = null;
        if ($progress['next'] !== null) {
            $step = $steps->get($progress['next']['key']);
            $next = [
                'key' => $progress['next']['key'],
                'label' => $label((string) $progress['next']['key']),
                'route' => $step['route'] ?? null,
            ];
        }

        $routes = [];
        foreach ($steps as $key => $step) {
            $routes[(string) $key] = $step['route'] ?? null;
        }

        return [
            'total' => $progress['total'],
            'done' => $progress['done'],
            'percent' => $progress['percent'],
            'next' => $next,
            'labels' => $labels,
            'incomplete' => $progress['incomplete'],
            // "What's set up" lists the finished steps of the same progress as the count.
            'done_labels' => array_values(array_diff_key($labels, array_flip($progress['incomplete']))),
            'routes' => $routes,
            'destination' => OnboardingEngine::setupDestination($school, (int) $user->id),
            'summary' => OnboardingProgress::for($school, (int) $user->id)['summary'],
            'dismissed' => UserPreference::get(
                $user,
                UserPreference::setupBannerDismissedKey((int) $school->id),
            ) !== null,
        ];
    }

    // ─────────────────────────────── KPIs ──────────────────────────────────

    // ────────────────────────────── charts ─────────────────────────────────

    // ───────────────────────────── activity ────────────────────────────────

}
