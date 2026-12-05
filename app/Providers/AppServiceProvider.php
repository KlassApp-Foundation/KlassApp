<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use App\Enums\ToshiMode;
use App\Services\Toshi\ToshiUiSwitch;
use App\Observers\TeacherProfileObserver;
use App\Observers\AcademicYearObserver;
use App\Observers\StandardLinkObserver;
use Illuminate\Support\ServiceProvider;

use App\Observers\UserprofileObserver;

use Laravel\Dusk\DuskServiceProvider;
use App\Observers\HomeworkObserver;
use App\Observers\BulletinObserver;

use App\Observers\SchoolObserver;
use App\Observers\EventObserver;
use App\Observers\TaskObserver;
use App\Observers\UserObserver;

use App\Models\TeacherProfile;
use App\Models\AcademicYear;
use App\Models\StandardLink;

use App\Models\Userprofile;

use App\Models\Bulletin;

use App\Models\Homework;
use App\Models\Setting;
use App\Models\Events;
use App\Models\School;

use App\Models\TeacherInvite;
use App\Models\User;
use App\Services\ClassTeacherAssignmentService;
use App\Models\Task;
use Schema;
use Config;
use App;
use Illuminate\Pagination\Paginator;
use Illuminate\Notifications\ChannelManager;
use App\Channels\WhatsAppBackupChannel;
use Laravel\Ai\Tools\Request as AiToolRequest;
use Illuminate\Support\Facades\Notification;
use App\Services\Toshi\AuditingMcpClientManager;
use App\Contracts\Results\DivisionRule;
use App\Contracts\Results\GradingScale;
use App\Contracts\Results\ReleaseGate;
use App\Contracts\Results\ReportTemplates;
use App\Services\Results\DefaultReportTemplates;
use App\Services\Results\EloquentReleaseGate;
use App\Services\Results\ResultsService;
use App\Services\Results\SchoolGradingScale;
use App\Services\Results\ThresholdDivisionRule;
use Laravel\Mcp\Client\ClientManager;
// Importing DuskServiceProvider class

class AppServiceProvider extends ServiceProvider {
    /**
    * Bootstrap any application services.
    *
    * @return void
    */

    public function boot() {
        // One password rule (P4, decided 2026-12-04): at least 8 characters and not in a known breach.
        // No confirm field anywhere: the Show button lets people check what they typed.
        \Illuminate\Validation\Rules\Password::defaults(fn () => \Illuminate\Validation\Rules\Password::min(8)->uncompromised());
        // Report cards: crest from the disk it was saved to, and the head teacher's name (T-129, T-130).
        \Illuminate\Support\Facades\View::composer('admin.marks.report-templates.*', \App\View\Composers\ReportIdentityComposer::class);

        \Illuminate\Support\Facades\Validator::extend('international_phone', function ($attribute, $value) {
            if ($value === null || $value === '') {
                return true;
            }

            $raw = trim((string) $value);
            if (strlen($raw) > \App\Support\PhoneCountry::MAX_INPUT_LENGTH) {
                return false;
            }

            return \App\Support\PhoneCountry::normalise($raw, \App\Support\PhoneCountry::countryFromAuth()) !== null;
        });
        \Illuminate\Support\Facades\Validator::replacer('international_phone', function () {
            return 'Enter a valid phone number. The school country only fills in the dialling code.';
        });

        // Laravel 13 no longer falls back to route('login') when the auth
        // middleware has no guest redirect. This app uses the classic HTTP
        // kernel, which does not register that default, so keep the same
        // redirect LoginRegressionTest already asserts.
        $guestLogin = static fn () => route('login');
        \Illuminate\Auth\Middleware\Authenticate::redirectUsing($guestLogin);
        \Illuminate\Session\Middleware\AuthenticateSession::redirectUsing($guestLogin);
        \Illuminate\Auth\AuthenticationException::redirectUsing($guestLogin);

        // A blank MAIL_FROM_ADDRESS is replaced with the default sender.
        // Say so once per process instead of failing the first email.
        \App\Support\MailSender::warnIfConfiguredAddressWasReplaced();

        // Public demo admin (users.is_public_demo): no email and no notification
        // leaves the app for anything that account starts, including queued
        // jobs (the request's Context travels with them). WhatsApp is limited
        // separately by WHATSAPP_DEMO_ONLY_RECIPIENTS.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, function () {
            if (\App\Http\Middleware\PublicDemoLockdown::actorActive()) {
                \Illuminate\Support\Facades\Log::warning('[public-demo] email refused');

                return false;
            }

            return null;
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSending::class, function () {
            if (\App\Http\Middleware\PublicDemoLockdown::actorActive()) {
                \Illuminate\Support\Facades\Log::warning('[public-demo] notification refused');

                return false;
            }

            return null;
        });

        // OpenCode Go gateway rejects session-less requests (MissingSessionID).
        // Attach the session id to any HTTP request heading for the host of the
        // configured OpenAI-compatible provider (Toshi's LLM path, health checks).
        Http::globalRequestMiddleware(function ($request) {
            $sessionId = config('services.opencode_gateway.session_id');
            $providerHost = parse_url((string) config('ai.providers.openai-compatible.url'), PHP_URL_HOST);

            if (filled($sessionId) && filled($providerHost)
                && parse_url((string) $request->getUri(), PHP_URL_HOST) === $providerHost) {
                return $request->withHeader('x-opencode-session', $sessionId);
            }

            return $request;
        });

        // Named limiters keep their own counters. Plain `throttle:N,M` shares ONE counter per
        // IP across every such route, which would let status polling starve the 3/min resend limit.
        RateLimiter::for('verify-status', fn (Request $request) => Limit::perMinute(60)->by('verify-status|'.$request->ip()));
        RateLimiter::for('demo-page', fn (Request $request) => Limit::perMinute((int) config('klassapp.demo.page_throttle_per_minute', 60))->by('demo-page|'.$request->ip()));
        // WhatsApp webhooks: Meta delivers from a small pool of IPs, so a valid
        // X-Hub-Signature-256 gets a very high cap; unsigned or badly signed
        // requests (and the GET handshake) keep the 60/min per-IP limit.
        RateLimiter::for('whatsapp-webhook', function (Request $request) {
            if ($request->isMethod('post') && \App\Http\Middleware\VerifyWhatsAppWebhookSignature::hasValidSignature($request)) {
                return Limit::perMinute(6000)->by('whatsapp-webhook-signed|'.$request->ip());
            }

            return Limit::perMinute(60)->by('whatsapp-webhook|'.$request->ip());
        });
        RateLimiter::for('verify-link', fn (Request $request) => Limit::perMinute(30)->by('verify-link|'.$request->ip()));
        // Staff-link guesses are counted twice: per address, and per link.
        // A staff room often shares one network, so the address cap is 30 a minute.
        // The per-teacher email cooldown is what stops a flood of setup mail.
        // The link key is a hash so the token itself is not stored in the cache.
        RateLimiter::for('staff-link-submit', function (Request $request) {
            $token = (string) $request->route('token');

            return [
                Limit::perMinute(30)->by('staff-link-ip|'.$request->ip()),
                Limit::perMinute(10)->by('staff-link|'.hash('sha256', $token)),
            ];
        });

        // A real invite is counted for that invite and for its school. The
        // per-invite cap is the smaller one. A token that matches no row is
        // counted for the IP only, never a shared school:0 bucket.
        $inviteLimited = function ($request, array $headers) {
            return response()
                ->view('auth.invite-invalid', ['reason' => 'limited'])
                ->setStatusCode(429)
                ->withHeaders($headers);
        };
        RateLimiter::for('teacher-invite-accept', function (Request $request) use ($inviteLimited) {
            $token = (string) $request->route('token');
            $invite = TeacherInvite::query()
                ->where('token_hash', hash('sha256', $token))
                ->first();
            $decay = max(1, (int) config('invites.rate_decay_seconds', 3600));

            if (! $invite) {
                return (new Limit('', ClassTeacherAssignmentService::limiterCap('accept_invalid_attempts'), $decay))
                    ->by(ClassTeacherAssignmentService::INVALID_ACCEPT_KEY_PREFIX.$request->ip())
                    ->response($inviteLimited);
            }

            $schoolId = (int) $invite->school_id;
            $inviteKey = (string) $invite->id;

            return [
                (new Limit('', ClassTeacherAssignmentService::limiterCap('accept_attempts'), $decay))
                    ->by('school:'.$schoolId.'|invite:'.$inviteKey)
                    ->response($inviteLimited),
                (new Limit('', ClassTeacherAssignmentService::limiterCap('accept_school_attempts'), $decay))
                    ->by('school:'.$schoolId)
                    ->response($inviteLimited),
            ];
        });
        RateLimiter::for('teacher-invite-issue', function (Request $request) {
            $actor = $request->user();
            $schoolId = $actor instanceof User ? (int) $actor->school_id : 0;
            $inviteKey = (string) $request->input('invite_key');
            $decay = max(1, (int) config('invites.rate_decay_seconds', 3600));

            return [
                (new Limit('', ClassTeacherAssignmentService::limiterCap('create_per_invite_attempts'), $decay))
                    ->by('school:'.$schoolId.'|invite:'.$inviteKey),
                (new Limit('', ClassTeacherAssignmentService::limiterCap('create_attempts'), $decay))
                    ->by('school:'.$schoolId),
            ];
        });

        // Suppress PHP deprecation warnings in debug mode (PHP 8.4 compatibility)
        if (config('app.debug')) {
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        }

     Validator::extend('check_logoutdevice_id', function ($attribute, $value, $parameters, $validator) 
        {
            $inputs = $validator->getData();
            $email = $inputs['email'];
            $user = User::findBySubmittedPhone((string) $email, 'Uganda', 7);
            
            if ($user!=null) 
            {
                if ($user->device_id == null) 
                {

                    return true;
                }
                return false;
            }
        });     

        Validator::extend('teacher_logoutdevice_id', function ($attribute, $value, $parameters, $validator) 
        {
            $inputs = $validator->getData();
            $email = $inputs['email'];
            $user = User::findBySubmittedPhone((string) $email, 'Uganda', 5);
            
            if ($user!=null) 
            {
                if ($user->device_id == null) 
                {

                    return true;
                }
                return false;
            }
        });        

        Events::observe( EventObserver::class );
        Bulletin::observe( BulletinObserver::class );
        Homework::observe( HomeworkObserver::class );
        Userprofile::observe( UserprofileObserver::class );
        TeacherProfile::observe( TeacherProfileObserver::class );
        School::observe( SchoolObserver::class );
 

       
        StandardLink::observe(StandardLinkObserver::class);
        User::observe(UserObserver::class);
        Task::observe(TaskObserver::class);
        AcademicYear::observe(AcademicYearObserver::class); //new

        //hide to receive mail
        if ( version_compare( PHP_VERSION, '7.2.0', '>=' ) ) {
            // Ignores notices and reports all other kinds... and warnings
            error_reporting( E_ALL ^ E_NOTICE ^ E_WARNING );
            // error_reporting( E_ALL ^ E_WARNING );
            // Maybe this is enough
        }
        //

        try {
            if ( !\App::runningInConsole() && Schema::hasTable('settings') && count( Schema::getColumnListing( 'settings' ) ) ) {
                $settings = Setting::all();
                foreach ( $settings as $key => $setting ) {
                    Config::set( 'settings.'.$setting->key, $setting->value );
                }
            }
        } catch (\Exception $e) {
            // DB not available — skip settings load
        }

        Paginator::useBootstrap();

        Blade::if('toshiUi', function () {
            return app(ToshiUiSwitch::class)->enabled();
        });

        Blade::if('toshiPreview', function () {
            return app(ToshiUiSwitch::class)->previewMode();
        });

        Blade::if('toshiOnboarding', function () {
            return app(ToshiUiSwitch::class)->onboardingEnabled();
        });

        Blade::if('toshiAssistant', function () {
            return app(ToshiUiSwitch::class)->assistantEnabled();
        });

        // Toshi promo surfaces (the floating pill, the dashboard demo slide)
        // show only when the school is actually in assistant mode.
        Blade::if('toshiAssistantMode', function () {
            return app(ToshiUiSwitch::class)->mode() === ToshiMode::Assistant;
        });

        // Add get() helper to the AI Tool Request class for convenience
        AiToolRequest::macro('get', function (string $key, mixed $default = null): mixed {
            return $this->offsetExists($key) ? $this->offsetGet($key) : $default;
        });

        // Register WhatsApp backup notification channel
        Notification::resolved(function (ChannelManager $service) {
            $service->extend('whatsapp', function ($app): WhatsAppBackupChannel {
                return $app->make(WhatsAppBackupChannel::class);
            });
        });
    }

    /**
    * Register any application services.
    *
    * @return void
    */
    public function register() {
        // Breached-password check (P4): Laravel's verifier fails open when the service is unreachable
        // (it reports the error and lets the password through). A 5 second limit replaces its 30.
        $this->app->singleton(\Illuminate\Contracts\Validation\UncompromisedVerifier::class,
            fn ($app) => new \Illuminate\Validation\NotPwnedVerifier($app[\Illuminate\Http\Client\Factory::class], 5));
        // Named Mcp::client() resolutions always return auditing clients (closes raw callTool bypass).
        $this->app->singleton(ClientManager::class, fn (): ClientManager => new AuditingMcpClientManager);
        $this->app->singleton(ReleaseGate::class, EloquentReleaseGate::class);
        $this->app->singleton(GradingScale::class, SchoolGradingScale::class);
        $this->app->singleton(DivisionRule::class, ThresholdDivisionRule::class);
        $this->app->singleton(ReportTemplates::class, DefaultReportTemplates::class);
        $this->app->singleton(ResultsService::class);
    }
}