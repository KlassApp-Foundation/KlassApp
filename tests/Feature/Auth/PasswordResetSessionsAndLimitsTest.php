<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\MustBeTeacher;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Authentication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\Support\AccountRoleFixture;
use Tests\TestCase;

/**
 * Password reset: every signed-in session ends, a code stops working after five wrong tries,
 * and the first step answers the same whether or not the address has an account.
 */
class PasswordResetSessionsAndLimitsTest extends TestCase
{
    use AccountRoleFixture;
    use RefreshDatabase;

    private const NEW = 'Brand-new-pass-77';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBeTeacher::class, MustBeSchoolAdmin::class]);
        $this->withoutVite();
        $this->buildRoleFixture();
    }

    /** Signs in as a fresh device and returns the password stamp its session holds. */
    private function signInAsNewDevice(User $user): string
    {
        $this->asGuestDevice();
        $this->post('/login', ['email' => $user->email, 'password' => 'old-pass-123'])->assertRedirect();
        $stamp = (string) session('password_hash_web');
        $this->assertNotSame('', $stamp);

        return $stamp;
    }

    private function asGuestDevice(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }

    private function asDevice(User $user, string $stamp): void
    {
        $this->asGuestDevice();
        $this->withSession([Auth::guard()->getName() => $user->getAuthIdentifier(), 'password_hash_web' => $stamp]);
    }

    private function code(User $user, string $token = '123456'): Authentication
    {
        return Authentication::create([
            'user_id' => $user->id, 'type' => 'password_reset', 'token' => $token,
            'ip_address' => '127.0.0.1', 'expires_on' => now()->addMinutes(10), 'status' => 0,
        ]);
    }

    private function tryCode(User $user, string $code)
    {
        return $this->from('/password/reset-code?email='.$user->email)
            ->post('/password/reset-code/verify', ['email' => $user->email, 'code' => $code]);
    }

    public function test_a_reset_ends_every_signed_in_session(): void
    {
        $user = $this->userFor(5);
        $phone = $this->signInAsNewDevice($user);
        $laptop = $this->signInAsNewDevice($user);

        $this->asDevice($user, $phone);
        $this->get('/account/profile')->assertOk();
        $this->asDevice($user, $laptop);
        $this->get('/account/profile')->assertOk();

        $this->asGuestDevice();
        $token = Password::createToken($user);
        $this->post('/password/reset/change', ['token' => $token, 'email' => $user->email, 'password' => self::NEW])
            ->assertRedirect(route('password.changed'));
        $this->assertGuest();
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));

        $this->asDevice($user, $phone);
        $this->get('/account/profile')->assertRedirect('/login');
        $this->asDevice($user, $laptop);
        $this->get('/account/profile')->assertRedirect('/login');
    }

    public function test_a_code_still_works_after_four_wrong_tries(): void
    {
        $user = $this->userFor(5);
        $this->code($user);

        for ($i = 0; $i < PasswordResetCodeController::MAX_ATTEMPTS - 1; $i++) {
            $this->tryCode($user, '000000')->assertSessionHasErrors(['code' => PasswordResetCodeController::WRONG_CODE]);
        }

        $response = $this->tryCode($user, '123456');
        $response->assertSessionHasNoErrors();
        $this->assertStringContainsString('/password/reset/', (string) $response->headers->get('Location'));
    }

    public function test_a_code_stops_working_after_five_wrong_tries(): void
    {
        $user = $this->userFor(5);
        $code = $this->code($user);

        for ($i = 0; $i < PasswordResetCodeController::MAX_ATTEMPTS; $i++) {
            $this->tryCode($user, '000000')->assertSessionHasErrors(['code' => PasswordResetCodeController::WRONG_CODE]);
        }

        $this->assertSame(2, (int) $code->fresh()->status);
        $this->tryCode($user, '123456')->assertSessionHasErrors(['code' => PasswordResetCodeController::WRONG_CODE]);
        $this->assertSame(2, (int) $code->fresh()->status);
    }

    public function test_the_first_step_answers_the_same_whether_or_not_the_address_has_an_account(): void
    {
        Mail::fake();
        $user = $this->userFor(5);

        $known = $this->post('/password/reset', ['email' => $user->email]);
        $knownSession = array_diff_key(session()->all(), array_flip(['_token', '_previous', '_flash']));
        $this->asGuestDevice();
        $unknown = $this->post('/password/reset', ['email' => 'nobody-here@demo.test']);
        $unknownSession = array_diff_key(session()->all(), array_flip(['_token', '_previous', '_flash']));

        $known->assertRedirect(route('password.reset.code', ['email' => $user->email]));
        $unknown->assertRedirect(route('password.reset.code', ['email' => 'nobody-here@demo.test']));
        $this->assertSame($known->status(), $unknown->status());
        $this->assertSame($knownSession, $unknownSession);
        $this->assertNull(session('errors'));

        $knownPage = $this->get(route('password.reset.code', ['email' => $user->email]))->assertOk()->getContent();
        $unknownPage = $this->get(route('password.reset.code', ['email' => 'nobody-here@demo.test']))->assertOk()->getContent();
        // Compare the page body, with the address itself and per-request tokens taken out.
        $strip = function (string $html): string {
            preg_match('/<main\b.*<\/main>/s', $html, $m);

            return preg_replace(['/name="_token" value="[^"]*"/', '/value="[^"]*@demo\.test"/', '/<strong>[^<]*<\/strong>/'], '', $m[0] ?? '');
        };
        $this->assertNotSame('', $strip($knownPage));
        $this->assertSame($strip($knownPage), $strip($unknownPage));
    }
}
