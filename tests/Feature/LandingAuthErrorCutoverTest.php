<?php

namespace Tests\Feature;

use Tests\Concerns\CreatesSignupCountriesTable;
use Tests\TestCase;

class LandingAuthErrorCutoverTest extends TestCase
{
    use CreatesSignupCountriesTable;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSignupCountriesTable();
    }

    public function test_home_serves_landing_v2_with_protocol_cores_and_ledger_hero(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Protocol Cores', false);
        $response->assertSee('Human in the loop', false);
        $response->assertSee('ledger-dots-fine', false);
        $response->assertSee('site-footer', false);
        $response->assertSee("An open education protocol for humans and agents.", false);
        $response->assertDontSee('id="community"', false);
        $response->assertDontSee('noindex,nofollow', false);
        $response->assertSee('build/assets/landing-preview-', false);
        $response->assertSee('family=Sora', false);
        $response->assertSee('family=DM+Sans', false);
        $this->assertStringNotContainsString('Bricolage', $response->getContent());
        $this->assertStringNotContainsString('family=Inter', $response->getContent());
    }

    public function test_legacy_landing_preview_redirects_to_home(): void
    {
        $this->get('/landing-preview')->assertRedirect('/');
    }

    public function test_live_login_uses_the_account_layout_and_register_keeps_its_shell(): void
    {
        $login = $this->get('/login');
        $login->assertOk();
        $login->assertSee('class="acct-page" data-screen="login"', false);
        $login->assertSee('action="'.url('/login').'"', false);
        $login->assertSee('href="'.url('/auth/google').'"', false);
        $login->assertSee('family=Sora', false);

        $register = $this->get('/register');
        $register->assertOk();
        $register->assertSee('data-ap-screen="register"', false);
        $register->assertSee('formnovalidate', false);
        $register->assertSee('/auth/google/start', false);
        $register->assertDontSee('ap-preview-badge', false);
        $this->assertStringContainsString('no-store', (string) $register->headers->get('Cache-Control'));
    }

    public function test_live_password_reset_pages_use_the_account_layout(): void
    {
        $this->get('/password/reset')->assertOk()
            ->assertSee('data-screen="reset-request"', false)
            ->assertSee('action="'.url('/password/reset').'"', false);

        $this->get('/password/reset-code?email=cutover@klassapp.test')->assertOk()
            ->assertSee('data-screen="reset-code"', false)
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertSee('value="cutover@klassapp.test"', false);

        $this->get('/password/reset/preview-token?email=cutover@klassapp.test')->assertOk()
            ->assertSee('data-screen="reset-newpw"', false)
            ->assertSee('name="token"', false);
    }

    public function test_live_404_and_419_use_the_account_layout(): void
    {
        $notFound = $this->get('/this-route-definitely-does-not-exist-cutover-check');
        $notFound->assertNotFound();
        $notFound->assertSee('data-screen="error-404"', false);
        $notFound->assertSee('data-code="404"', false);
        $notFound->assertSee("We can&#039;t find that page", false);
        $this->assertStringNotContainsString('/preview/errors', $notFound->getContent());

        $this->get('/preview/errors/419')->assertNotFound();
        $expired = view('errors.419')->render();
        $this->assertStringContainsString('data-screen="error-419"', $expired);
    }
}
