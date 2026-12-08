<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\MustBeTeacher;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Authentication;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\ViewErrorBag;
use Tests\Support\AccountRoleFixture;
use Tests\TestCase;

/**
 * Account access screens (Ledger handoff, boards 11 to 30): one layout, one form error above the
 * button, one password rule (at least 8 characters, not breached, no confirm field), and separate
 * messages for a wrong and an expired reset code.
 */
class AccountAccessScreensTest extends TestCase
{
    use AccountRoleFixture;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBeTeacher::class, MustBeSchoolAdmin::class]);
        $this->withoutVite();
        $this->buildRoleFixture();
    }

    public function test_the_guest_screens_use_the_account_layout(): void
    {
        $screens = [
            '/login' => 'Log in to KlassApp',
            '/password/reset' => 'Reset your password',
            '/password/reset-code?email=someone%40example.test' => 'Enter your code',
            '/password/reset/some-token?email=someone%40example.test' => 'Choose a new password',
        ];

        foreach ($screens as $url => $heading) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="acct-page"', false)
                ->assertSee('<h1 class="acct-title">'.e($heading).'</h1>', false)
                ->assertDontSee('ap-page', false);
        }
    }

    public function test_the_system_pages_use_the_account_layout_and_never_show_the_exception_text(): void
    {
        foreach (['401', '403', '404', '419', '429', '500', 'report-link-expired'] as $page) {
            $html = view("errors.$page", [
                'errors' => new ViewErrorBag,
                'exception' => new \RuntimeException('internal detail'),
            ])->render();

            $this->assertStringContainsString('class="acct-page"', $html, $page);
            $this->assertStringContainsString('data-testid="err-primary"', $html, $page);
            $this->assertStringNotContainsString('internal detail', $html, $page);
        }
    }

    public function test_a_failed_log_in_shows_one_message_above_the_button(): void
    {
        $user = $this->userFor(5);

        $page = $this->from('/login')->followingRedirects()
            ->post('/login', ['email' => $user->email, 'password' => 'not-the-password'])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-testid="login-error"', $page);
        $this->assertStringContainsString(e("Those details don't match our records."), $page);
        $this->assertStringContainsString('Check them and try again, or use Forgot password.', $page);
        $this->assertLessThan(strpos($page, 'data-testid="account-submit"'), strpos($page, 'data-testid="login-error"'));
        $this->assertStringNotContainsString('aria-invalid="true"', $page, 'The message never says which field was wrong.');
    }

    public function test_an_unknown_email_gets_the_same_log_in_message_as_a_wrong_password(): void
    {
        $user = $this->userFor(5);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'not-the-password']);
        $wrongPassword = session('errors')->getMessages();
        $this->flushSession();

        $this->from('/login')->post('/login', ['email' => 'nobody-here@demo.test', 'password' => 'not-the-password']);
        $unknownEmail = session('errors')->getMessages();

        $this->assertSame([trans('auth.failed')], $unknownEmail['email']);
        $this->assertSame($wrongPassword, $unknownEmail);
    }

    public function test_change_password_takes_eight_characters_without_a_confirm_field(): void
    {
        $user = $this->userFor(5);
        $this->actingAs($user);

        $this->post('/account/password', ['oldpassword' => 'old-pass-123', 'newpassword' => 'seven77'])
            ->assertSessionHasErrors(['newpassword' => 'Use at least 8 characters.']);

        $this->post('/account/password', ['oldpassword' => 'old-pass-123', 'newpassword' => 'eight888'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('eight888', $user->fresh()->password));
    }

    public function test_a_wrong_current_password_is_shown_on_that_field(): void
    {
        $this->actingAs($this->userFor(5));

        $this->post('/account/password', ['oldpassword' => 'wrong-one', 'newpassword' => 'eight888'])
            ->assertSessionHasErrors(['oldpassword' => "That's not your current password. Check it and try again."]);
    }

    public function test_a_breached_password_is_refused(): void
    {
        $this->app->instance(UncompromisedVerifier::class, new class implements UncompromisedVerifier
        {
            public function verify($data)
            {
                return false;
            }
        });
        $user = $this->userFor(5);
        $this->actingAs($user);

        $this->post('/account/password', ['oldpassword' => 'old-pass-123', 'newpassword' => 'password1'])
            ->assertSessionHasErrors(['newpassword' => 'This password has appeared in a data leak. Choose a different one.']);

        $this->assertTrue(Hash::check('old-pass-123', $user->fresh()->password));
    }

    public function test_reset_takes_one_new_password_without_a_confirm_field(): void
    {
        $user = $this->userFor(5);
        $token = Password::broker()->createToken($user);

        $this->post('/password/reset/change', ['token' => $token, 'email' => $user->email, 'password' => 'eight888'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('eight888', $user->fresh()->password));
    }

    public function test_wrong_and_expired_reset_codes_have_their_own_messages(): void
    {
        $user = $this->userFor(5);
        Authentication::create([
            'user_id' => $user->id, 'type' => 'password_reset', 'token' => '123456',
            'ip_address' => '127.0.0.1', 'expires_on' => now()->subMinute(), 'status' => 0,
        ]);

        $this->from('/password/reset-code?email='.urlencode($user->email))
            ->post('/password/reset-code/verify', ['email' => $user->email, 'code' => '123456'])
            ->assertSessionHasErrors(['code' => PasswordResetCodeController::EXPIRED_CODE]);

        $this->from('/password/reset-code?email='.urlencode($user->email))
            ->post('/password/reset-code/verify', ['email' => $user->email, 'code' => '654321'])
            ->assertSessionHasErrors(['code' => PasswordResetCodeController::WRONG_CODE]);

        $this->from('/password/reset-code?email=nobody%40example.test')
            ->post('/password/reset-code/verify', ['email' => 'nobody@example.test', 'code' => '123456'])
            ->assertSessionHasErrors(['code' => PasswordResetCodeController::WRONG_CODE]);
    }

    public function test_an_expired_code_makes_send_a_new_code_the_main_button(): void
    {
        $page = $this->withSession(['errors' => (new ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['code' => PasswordResetCodeController::EXPIRED_CODE]))])
            ->get('/password/reset-code?email=someone%40example.test')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('#action="[^"]*/password/reset-code/resend"[^>]*data-testid="reset-code-form"#', $page);
        $this->assertStringContainsString('>Send a new code<', $page);
    }
}
