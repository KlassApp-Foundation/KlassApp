<?php

namespace Tests\Feature\EarlyAccess;

use App\Models\EarlyAccessRequest;
use App\Models\User;
use App\Notifications\EarlyAccessRequestedNotification;
use App\Services\SchoolSignupBootstrapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Task 2: early access page, request storage, admin list and CSV export.
 */
class EarlyAccessPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('PRAGMA foreign_keys = ON');
        // The test cache store is a file store; clear rate limiter hits.
        \Illuminate\Support\Facades\Cache::flush();
        config(['app.timezone' => 'Africa/Kampala']);
        date_default_timezone_set('Africa/Kampala');

        DB::table('usergroups')->insert([
            ['id' => 1, 'name' => 'superadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('plans')->insert([
            ['id' => 1, 'cycle' => 30, 'name' => 'Freemium', 'display_name' => 'Freemium', 'order' => 1, 'is_active' => 1, 'amount' => 0, 'no_of_students' => 0, 'no_of_users' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['klassapp.signup_enabled' => false, 'services.whatsapp.privacy_notice_url' => 'https://example.org/privacy']);
    }

    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
        parent::tearDown();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'school_name' => 'Hillside Academy',
            'contact_name' => 'Alex Example',
            'contact_role' => 'Head teacher',
            'email' => 'alex@example.com',
            'phone' => '+16135550199',
            'country' => 'Canada',
            'approx_students' => '320',
            'consent' => '1',
        ], $overrides);
    }

    public function test_T2_early_access_page_uses_the_account_layout_with_privacy_link_and_spam_trap(): void
    {
        $response = $this->get('/early-access');

        $response->assertOk();
        $response->assertViewIs('auth.early-access');
        $response->assertSee('data-screen="early-access"', false);
        $response->assertSee('class="acct-form"', false);
        $response->assertSee('KlassApp is opening to schools in stages.');
        $response->assertSee('href="https://example.org/privacy"', false);
        $response->assertSee('name="website"', false);
        $response->assertSee('data-loading-label="Sending"', false);
        // Global wording: no country or region framing outside the country list.
        $copy = preg_replace('#<select\b.*?</select>#s', '', $response->getContent());
        $this->assertStringNotContainsString('Africa', $copy);
        $this->assertStringNotContainsString('Uganda', $copy);
    }

    public function test_T2_early_access_old_page_and_countdown_are_gone(): void
    {
        $this->assertFalse(view()->exists('early-access.show'));
        $this->assertFileDoesNotExist(resource_path('views/early-access/show.blade.php'));
        $this->assertNull(config('klassapp.launch_at'));

        $page = $this->get('/early-access')->getContent();
        $this->assertStringNotContainsString('ap-page', $page);
        $this->assertStringNotContainsString('ea-countdown', $page);
        $this->assertStringNotContainsString('early-access-countdown', $page);
        $this->assertStringNotContainsString('.ap-note', (string) file_get_contents(resource_path('css/auth-preview.css')));
    }

    public function test_T2_early_access_privacy_link_reads_the_whatsapp_privacy_notice_value(): void
    {
        config(['services.whatsapp.privacy_notice_url' => 'https://example.net/notice']);

        $this->get('/early-access')
            ->assertSee('href="https://example.net/notice"', false)
            ->assertSee('data-testid="early-access-privacy-link"', false);
    }

    public function test_T2_early_access_privacy_link_hidden_when_url_is_empty(): void
    {
        config(['services.whatsapp.privacy_notice_url' => null]);

        $response = $this->get('/early-access');

        $response->assertOk();
        $response->assertDontSee('data-testid="early-access-privacy-link"', false);
        $response->assertDontSee('/privacy-policy', false);
    }

    public function test_T2_early_access_phone_field_carries_the_country_list(): void
    {
        $response = $this->get('/early-access');

        $response->assertSee('data-phone-field', false);
        $response->assertSee('name="country" id="ea-phone-country"', false);
        $response->assertSee('<option value="Canada" data-iso="CA" data-dial="+1"', false);
        $response->assertSee('<option value="Other"', false);
        // The number waits for a country and is the national part only.
        $response->assertSee('autocomplete="tel-national"', false);
        $this->assertMatchesRegularExpression('#<input type="tel" name="phone" id="ea-phone"[^>]*\bdisabled\b#s', $response->getContent());
        $response->assertSee('Choose your country first. We add the code for you.');
    }

    public function test_T2_early_access_phone_field_keeps_the_chosen_country_after_an_error(): void
    {
        $this->from('/early-access')->post('/early-access', $this->validPayload(['phone' => '0712', 'country' => 'Canada']));

        $page = $this->get('/early-access')->getContent();
        $this->assertStringContainsString('<option value="Canada" data-iso="CA" data-dial="+1" data-min', $page);
        $this->assertMatchesRegularExpression('#<option value="Canada"[^>]*selected#', $page);
        $this->assertDoesNotMatchRegularExpression('#<input type="tel" name="phone" id="ea-phone"[^>]*\bdisabled\b#s', $page);
        $this->assertStringContainsString('value="0712"', $page);
        $this->assertStringContainsString('aria-invalid="true"', $page);
    }

    public function test_T2_early_access_country_must_come_from_the_list(): void
    {
        $this->post('/early-access', $this->validPayload(['country' => 'Exampleland']))
            ->assertSessionHasErrors(['country' => 'Please choose your country from the list.']);

        $this->assertSame(0, EarlyAccessRequest::count());
    }

    public function test_T2_early_access_country_list_includes_active_countries_from_the_app(): void
    {
        DB::table('countries')->insert(['name' => 'Testonia', 'short_name' => 'TS', 'iso_code' => 'TST', 'tel_prefix' => '999', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->get('/early-access')->assertSee('<option value="Testonia"', false);
    }

    public function test_T2_early_access_validation_messages_are_friendly_for_every_field(): void
    {
        $response = $this->from('/early-access')->post('/early-access', [
            'school_name' => '', 'contact_name' => '', 'contact_role' => '', 'email' => '',
            'phone' => '', 'country' => '', 'approx_students' => '',
        ]);

        $response->assertSessionHasErrors([
            'school_name' => 'Enter your school\'s name.',
            'contact_name' => 'Enter your name.',
            'contact_role' => 'Please tell us your role at the school, for example head teacher.',
            'email' => 'Enter an email address like name@school.org.',
            'phone' => 'Enter a phone number we can reach you on.',
            'country' => 'Choose your country first. We add the code for you.',
            'approx_students' => 'Please tell us roughly how many students you have.',
            'consent' => 'Please tick the box to let us store your details and contact you.',
        ]);

        $page = $this->get('/early-access')->getContent();
        $this->assertStringNotContainsString('The approx students field', $page);
        $this->assertStringNotContainsString('field is required', $page);
    }

    public function test_T2_early_access_errors_show_inline_once_with_one_line_summary(): void
    {
        $this->from('/early-access')->post('/early-access', $this->validPayload(['approx_students' => '', 'email' => 'not-an-email']));

        $page = $this->get('/early-access')->getContent();

        // Each message appears exactly once, next to its field.
        $this->assertSame(1, substr_count($page, 'Please tell us roughly how many students you have.'));
        $this->assertSame(1, substr_count($page, 'Enter an email address like name@school.org.'));
        $this->assertStringContainsString('id="ea-approx_students-error"', $page);
        $this->assertStringContainsString('aria-describedby="ea-email-error"', $page);
        $this->assertStringContainsString('Check the highlighted fields.', $page);
        // One-line summary linking to the first field with an error, no message list.
        $this->assertSame(1, substr_count($page, 'data-testid="early-access-error-summary"'));
        $this->assertStringContainsString('<a href="#ea-email">Go to the first one</a>', $page);
        $this->assertStringNotContainsString('data-testid="auth-flash-error"', $page);
    }

    public function test_T2_early_access_request_is_stored_logged_and_notifies_platform_admins_only(): void
    {
        Notification::fake();
        Log::spy();

        $platform = $this->makeUser('platform@example.com', 1);
        $schoolAdmin = $this->makeUser('schooladmin@example.com', 3);

        $this->post('/early-access', $this->validPayload())
            ->assertRedirect(route('early-access.show'));

        $row = EarlyAccessRequest::sole();
        $this->assertSame('Hillside Academy', $row->school_name);
        $this->assertSame('Alex Example', $row->contact_name);
        $this->assertSame('Head teacher', $row->contact_role);
        $this->assertSame('alex@example.com', $row->email);
        $this->assertSame('+16135550199', $row->phone);
        $this->assertSame('Canada', $row->country);
        $this->assertSame(320, $row->approx_students);
        $this->assertNotNull($row->consented_at);

        Notification::assertSentTo($platform, EarlyAccessRequestedNotification::class);
        Notification::assertNotSentTo($schoolAdmin, EarlyAccessRequestedNotification::class);
        Log::shouldHaveReceived('info')->withArgs(fn ($m) => $m === 'Early access request received')->once();

        $this->get('/early-access')
            ->assertSee('data-testid="early-access-success"', false)
            ->assertSee('Thanks, we have your request')
            ->assertSee('We will be in touch at <strong>alex@example.com</strong>.', false)
            ->assertDontSee('data-testid="early-access-form"', false);
    }

    public function test_T2_early_access_phone_typed_as_a_national_number_is_stored_in_international_form(): void
    {
        $this->post('/early-access', $this->validPayload([
            'phone' => '0772 123 456', 'country' => 'Uganda',
        ]))->assertRedirect(route('early-access.show'));

        $row = EarlyAccessRequest::sole();
        $this->assertSame('+256772123456', $row->phone);
        $this->assertSame('Uganda', $row->country);
    }

    public function test_T2_early_access_requires_consent(): void
    {
        $this->post('/early-access', $this->validPayload(['consent' => null]))
            ->assertSessionHasErrors('consent');

        $this->assertSame(0, EarlyAccessRequest::count());
    }

    public function test_T2_early_access_spam_trap_drops_the_request(): void
    {
        $this->post('/early-access', $this->validPayload(['website' => 'http://spam.example']))
            ->assertRedirect(route('early-access.show'));

        $this->assertSame(0, EarlyAccessRequest::count());
    }

    public function test_T2_early_access_store_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/early-access', $this->validPayload(['email' => "a{$i}@example.com"]))->assertRedirect();
        }

        $this->post('/early-access', $this->validPayload(['email' => 'late@example.com']))->assertStatus(429);
        $this->assertSame(5, EarlyAccessRequest::count());
    }

    public function test_T2_early_access_list_and_export_are_platform_admin_only(): void
    {
        EarlyAccessRequest::create($this->validPayload(['consented_at' => now(), 'school_name' => '=HYPERLINK("x")']));

        $this->get(route('platform.early-access.index'))->assertRedirect('/login');
        $this->get(route('platform.early-access.export'))->assertRedirect('/login');

        $schoolAdmin = $this->makeUser('schooladmin@example.com', 3);
        $this->actingAs($schoolAdmin)->get(route('platform.early-access.index'))->assertForbidden();
        $this->actingAs($schoolAdmin)->get(route('platform.early-access.export'))->assertForbidden();

        $platform = $this->makeUser('platform@example.com', 1);
        $this->actingAs($platform)->get(route('platform.early-access.index'))
            ->assertOk()->assertSee('alex@example.com');

        $csv = $this->actingAs($platform)->get(route('platform.early-access.export'));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringContainsString('school_name', $body);
        $this->assertStringContainsString('alex@example.com', $body);
        $this->assertStringContainsString("'=HYPERLINK", $body);
    }

    public function test_T2_early_access_migration_is_safe_to_run_twice(): void
    {
        $migration = require database_path('migrations/2026_10_15_093000_create_early_access_requests_table.php');
        $migration->up();
        $migration->up();

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('early_access_requests'));
    }

    private function makeUser(string $email, int $group): User
    {
        $user = app(SchoolSignupBootstrapService::class)->bootstrapAsOperator([
            'name' => 'Person ' . $group,
            'email' => $email,
            'phone' => null,
            'password' => 'secret123',
        ]);
        $user->forceFill(['usergroup_id' => $group, 'status' => 'active'])->save();

        return $user->fresh();
    }
}
