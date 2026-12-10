<?php

namespace Tests\Feature\Toshi;

use App\Http\Middleware\MustBePrivilege;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Standard;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Board T4: Toshi closed is one "Ask Toshi" launcher in a 64px strip at the bottom right of every
 * admin and head teacher page. The K edge handle, the Meet Toshi pill and its script are gone.
 */
class ToshiLauncherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->withoutMiddleware([MustBePrivilege::class]);
        DB::table('usergroups')->upsert([
            ['id' => 1, 'name' => 'superadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'schoolsubadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 8, 'name' => 'librarian', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 11, 'name' => 'accountant', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
    }

    private function dashboard(string $mode, bool $enabled, string $path = '/admin/dashboard', int $usergroup = 3)
    {
        $school = School::create([
            'name' => 'Launcher School '.Str::random(4),
            'email' => Str::random(8).'@test.sch.ug',
            'phone' => '+256700'.random_int(100000, 999999),
            'slug' => Str::random(10),
            'status' => 1,
            'toshi_enabled' => $enabled ? 1 : 0,
            'toshi_mode' => $mode,
        ]);
        if ($mode === 'onboarding') {
            $school->forceFill(['is_test' => 1])->save();
        }
        AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026',
            'description' => 'Year',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 1,
        ]);
        Standard::create([
            'school_id' => $school->id,
            'name' => 'primary',
            'order' => 1,
            'status' => 1,
        ]);
        $admin = User::factory()->create([
            'school_id' => $school->id,
            'usergroup_id' => $usergroup,
            'email' => Str::random(8).'@test.sch.ug',
            'password' => bcrypt('password'),
            'status' => 'active',
            'email_verified' => 1,
        ]);
        Userprofile::create([
            'user_id' => $admin->id,
            'school_id' => $school->id,
            'usergroup_id' => $usergroup,
            'firstname' => 'Launcher',
            'lastname' => 'Admin',
        ]);

        return $this->actingAs($admin)->get($path);
    }

    private function css(): string
    {
        return file_get_contents(base_path('packages/toshi-ui/resources/css/toshi-ui.css'));
    }

    /** Admins and head teachers see the launcher on every legacy-shell page, not only the dashboard. */
    public function test_admin_and_head_teacher_get_ask_toshi_on_every_page(): void
    {
        foreach ([3, 4] as $usergroup) {
            foreach (['/admin/dashboard', '/admin/students', '/admin/academic-term'] as $path) {
                $html = $this->dashboard('preview', false, $path, $usergroup)->assertOk()->getContent();
                $where = 'usergroup '.$usergroup.' on '.$path;
                $this->assertSame(1, substr_count($html, 'data-testid="toshi-launcher"'), 'one launcher for '.$where);
                $this->assertStringContainsString('data-testid="toshi-launcher-strip"', $html, $where);
                $this->assertMatchesRegularExpression('/<button type="button" id="toshi-launcher"[^>]*aria-controls="toshi-panel"[^>]*aria-expanded="false"/', $html, $where);
                $this->assertMatchesRegularExpression('/toshi-launcher-mark" aria-hidden="true">K<\/span>\s*<span>Ask Toshi<\/span>/', $html, $where);
            }
        }
    }

    public function test_the_handle_and_the_meet_toshi_pill_are_gone(): void
    {
        foreach (['preview' => false, 'onboarding' => false, 'assistant' => true] as $mode => $enabled) {
            $html = $this->dashboard($mode, $enabled)->assertOk()->getContent();
            foreach (['toshi-toggle', 'toshi-entry-pill', 'toshi-early-pill', 'toshi-pill', 'toshi-entry-pill.js', 'data-pill-page'] as $old) {
                $this->assertStringNotContainsString($old, $html, $old.' in '.$mode);
            }
        }
        $this->assertFileDoesNotExist(public_path('js/toshi-entry-pill.js'));
        $this->assertStringNotContainsString('--d-toshi-pill-zone', file_get_contents(base_path('resources/assets/design-system/tokens/spacing.css')));
    }

    /** Teacher (5), bursar (11), librarian (8) and parent (7) get no launcher yet; the panel stays. */
    public function test_other_school_roles_get_no_launcher(): void
    {
        foreach ([5 => '/teacher/dashboard', 11 => '/accountant/dashboard', 8 => '/library/dashboard', 7 => '/parent/dashboard'] as $usergroup => $path) {
            $html = $this->dashboard('preview', false, $path, $usergroup)->assertOk()->getContent();
            $this->assertStringNotContainsString('data-testid="toshi-launcher"', $html, 'launcher for usergroup '.$usergroup);
            $this->assertStringContainsString('window.toshiSetCollapsed', $html, 'panel script for usergroup '.$usergroup);
        }
    }

    public function test_the_site_admin_gets_no_launcher(): void
    {
        $siteAdmin = User::factory()->create([
            'school_id' => null,
            'usergroup_id' => 1,
            'email' => Str::random(8).'@test.sch.ug',
            'password' => bcrypt('password'),
            'status' => 'active',
            'email_verified' => 1,
        ]);
        $html = $this->actingAs($siteAdmin)->get('/superadmin/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('window.toshiSetCollapsed', $html);
        $this->assertStringNotContainsString('data-testid="toshi-launcher"', $html);
    }

    public function test_launcher_roles_live_in_one_list(): void
    {
        $this->assertSame([3, 4], \App\Services\Toshi\ToshiUiSwitch::LAUNCHER_USERGROUPS);
        $launcher = file_get_contents(resource_path('views/layouts/partials/toshi-launcher.blade.php'));
        $this->assertStringContainsString('->showsLauncher()', $launcher);
        $embed = file_get_contents(resource_path('views/layouts/partials/toshi-embed.blade.php'));
        $this->assertSame(1, substr_count($embed, 'in_array('), 'only the panel allow-list may use in_array');
    }

    /** The strip is 64px, sticks to the bottom of the content, and is hidden while Toshi is open. */
    public function test_strip_and_button_follow_board_t4(): void
    {
        $css = $this->css();
        $section = explode('TOSHI LAUNCHER', $css, 2)[1] ?? '';
        $this->assertNotSame('', $section);
        $section = preg_replace('/\s*([{};:,])\s*/', '$1', $section);
        $this->assertMatchesRegularExpression('/\.toshi-launcher-strip\{[^}]*position:sticky;bottom:0;[^}]*height:64px;[^}]*justify-content:flex-end;[^}]*background:#FAFAF5;border-top:1px solid #E2E8F0/', $section);
        $this->assertStringContainsString('html:not(.toshi-collapsed) .toshi-launcher-strip,body:not(.toshi-collapsed) .toshi-launcher-strip', $section);
        $this->assertMatchesRegularExpression('/\.toshi-launcher\{[^}]*min-height:48px;[^}]*border-radius:999px;background:#FFFFFF;border:1px solid #1E293B;color:#1E293B;font:600 15px\/1 \'DM Sans\'/', $section);
        $this->assertStringContainsString('.toshi-launcher:focus-visible{outline:2px solid #1E6FD9;outline-offset:2px;', $section);
        $this->assertMatchesRegularExpression('/\.toshi-launcher-mark\{width:28px;height:28px;border-radius:8px;background:#15803D;color:#FFFFFF;/', $section);
        $this->assertStringContainsString('body.toshi-collapsed:has(.toshi-launcher-strip) #klass-toasts{bottom:calc(64px + 24px + env(safe-area-inset-bottom)) !important;', $section);
        $published = file_get_contents(public_path('vendor/toshi-ui/toshi-ui.css'));
        $this->assertSame($css, $published, 'run php artisan vendor:publish --tag=toshi-ui-css --force');
    }

    /** On a page shorter than the screen the strip still sits on the bottom edge, not under the content. */
    public function test_strip_sits_on_the_bottom_edge_of_a_short_page(): void
    {
        $section = explode('TOSHI LAUNCHER', $this->css(), 2)[1] ?? '';
        $section = preg_replace('/\s*([{};:,>()])\s*/', '$1', $section);
        $this->assertStringContainsString('main:has(>.dashboard-content-area>.toshi-launcher-strip){min-height:calc(100dvh - var(--ka-topbar-h,64px));}', $section);
        $this->assertStringContainsString('.dashboard-content-area:has(>.toshi-launcher-strip){display:flex;flex-direction:column;}', $section);
        $this->assertStringContainsString('.dashboard-content-area:has(>.toshi-launcher-strip)>*{flex-shrink:0;}', $section);
        $this->assertMatchesRegularExpression('/\.toshi-launcher-strip\{[^}]*margin:auto -1rem 0;/', $section);
    }

    public function test_old_handle_css_and_the_phone_padding_are_gone(): void
    {
        $refresh = file_get_contents(public_path('css/dashboard-refresh.css'));
        foreach ([$this->css(), $refresh] as $sheet) {
            foreach (['#toshi-toggle', '.toshi-toggle', '#toshi-entry-pill', '.toshi-pill', 'toshi-handle', 'toshi-pill-on'] as $old) {
                $this->assertStringNotContainsString($old, $sheet);
            }
        }
        $this->assertDoesNotMatchRegularExpression('/body\.toshi-collapsed \.dashboard-content-area\s*\{\s*padding-right:\s*64px/', $refresh);
    }

    public function test_close_has_a_label_esc_closes_and_focus_returns_to_ask_toshi(): void
    {
        $panel = file_get_contents(resource_path('views/livewire/agent-toshi.blade.php'));
        $this->assertMatchesRegularExpression('/data-testid="toshi-close"[^>]*aria-label="Close Toshi"|aria-label="Close Toshi"[^>]*data-testid="toshi-close"/', $panel);
        $embed = file_get_contents(resource_path('views/layouts/partials/toshi-embed.blade.php'));
        $this->assertStringContainsString("e.key !== 'Escape'", $embed);
        $this->assertStringContainsString('window.toshiEscBound', $embed);
        $this->assertStringContainsString("getElementById('toshi-launcher')", $embed);
        $this->assertStringContainsString("setAttribute('aria-expanded'", $embed);
    }
}
