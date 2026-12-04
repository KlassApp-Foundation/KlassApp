<?php

namespace Tests\Feature\Navigation;

use App\Models\Country;
use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Ledger shell (design handoff 2026-12-02), PR 0: the teacher layout opts in; no other layout does.
 */
class LedgerShellTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
        ]);
        Country::create(['name' => 'Uganda', 'short_name' => 'UG', 'status' => 1, 'order' => 1]);

        $school = School::create([
            'name' => 'Ledger Shell School', 'email' => 'ledger-shell@test.sch.ug', 'phone' => '0700000888',
            'slug' => 'ledger-shell-school', 'status' => 1, 'curriculum' => null, 'toshi_enabled' => 1,
        ]);

        $this->teacher = User::create([
            'school_id' => $school->id, 'usergroup_id' => 5, 'name' => 'Test Teacher',
            'email' => 'teacher@ledger-shell.sch.ug', 'password' => bcrypt('password'),
            'status' => 'active', 'email_verified' => 1,
        ]);
        Userprofile::create([
            'school_id' => $school->id, 'user_id' => $this->teacher->id, 'usergroup_id' => 5,
            'firstname' => 'Test', 'lastname' => 'Teacher',
        ]);
    }

    public function test_the_teacher_page_opts_into_the_ledger_shell(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*\bledger-shell\b/', $html);
        $this->assertStringContainsString('css/ledger-shell.css', $html);
        $this->assertStringContainsString('data-ledger-shell', $html);
    }

    public function test_the_current_teacher_nav_item_is_marked_and_only_one(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        // The menu is rendered twice (desktop sidebar and phone drawer): one current item in each, never more.
        $this->assertSame(2, substr_count($html, 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>.*?Dashboard/s', $html);
    }

    public function test_nav_labels_stay_available_to_screen_readers_for_the_icon_rail(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        // The rail hides the visible label, so each link carries it as aria-label and tooltip too.
        $this->assertStringContainsString('aria-label="Classes"', $html);
        $this->assertStringContainsString('title="Classes"', $html);
        $this->assertStringContainsString('aria-label="Timetable"', $html);
    }

    public function test_the_teacher_nav_is_the_twelve_real_items_in_order(): void
    {
        $labels = array_column(config('navigation.roles.teacher.items'), 'label');

        $this->assertSame([
            'Dashboard', 'Classes', 'Timetable', 'Attendance', 'Exams', 'Homework',
            'Marks', 'Review marks', 'Report cards', 'Class streams', 'Notices', 'Events',
        ], $labels);

        foreach (config('navigation.roles.teacher.items') as $item) {
            if (isset($item['route'])) {
                $this->assertTrue(\Illuminate\Support\Facades\Route::has($item['route']), $item['label'].' route is missing');
            }
        }
    }

    public function test_nav_links_swap_pages_without_a_reload(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();
        // Livewire's own scripts mention wire:navigate, so look for the attribute on a link.
        $this->assertMatchesRegularExpression('/<a [^>]*\swire:navigate[\s>]/', $html);
        // jQuery and custom.js sit in <head> so a swap never re-runs them (a second jQuery orphans the handlers).
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'js/jquery.min.js'));
        $this->assertSame(1, substr_count($html, 'js/jquery.min.js'));
        $this->assertStringNotContainsString('data-ledger-navigate', $html);
    }

    public function test_the_chrome_scripts_are_swap_safe(): void
    {
        // A swap replaces <body> and runs the inline scripts again: each block binds its document
        // listeners once and only re-applies state (collapsed class, tooltip element) on a swap.
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        foreach (['__kaCollapseBound', '__kaRailTipAttach', '__kaFlyoutsBound', '__kaLinkRequestBound'] as $guard) {
            $this->assertStringContainsString('window.'.$guard, $html, $guard.' guard is missing');
        }
        $this->assertGreaterThanOrEqual(3, substr_count($html, "addEventListener('livewire:navigated'"));
        // The Ctrl K label runs at once (DOMContentLoaded never fires after a swap).
        $this->assertMatchesRegularExpression("/\\(function \\(\\) \\{\\s*var k = document\\.getElementById\\('command-palette-kbd'\\)/", $html);
        // The command palette is kept resident like Toshi; re-created, Alpine booted it before Livewire.
        $this->assertStringContainsString(' x-persist="command-palette"', $html);
    }

    public function test_the_toshi_panel_is_kept_resident_under_persist(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('x-persist="toshi"', $html);
        $this->assertStringContainsString('data-toshi-root', $html);
        $this->assertStringContainsString("style.setProperty('--toshi-w', '400px')", $html, 'opens at 400px every time');
    }

    public function test_the_teacher_page_backdrop_has_the_dot_background(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<div class="[^"]*\bdashboard-content-area\b[^"]*\bledger-page\b/', $html);

        // dashboard-refresh.css clears the image with a `background` shorthand marked !important, so the
        // shell must restate the dots on the backdrop with the same weight.
        $shell = (string) file_get_contents(public_path('css/ledger-shell.css'));
        $this->assertMatchesRegularExpression('/\.dashboard-content-area\.ledger-page\s*\{[^}]*background-image:\s*var\(--ledger-dot-image\)\s*!important/', $shell);
    }

    public function test_in_content_links_swap_through_one_central_script_in_the_head(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        // In <head>, where Livewire merges scripts and never re-runs them on a swap.
        $head = strstr($html, '</head>', true);
        $this->assertNotFalse($head);
        $this->assertStringContainsString('js/ledger-content-navigate.js', $head);
        $this->assertSame(1, substr_count($html, 'js/ledger-content-navigate.js'));

        // Every exclusion carries a reason, and the file-response rule covers each teacher file route.
        $js = (string) file_get_contents(public_path('js/ledger-content-navigate.js'));
        $this->assertSame(substr_count($js, '{ reason: '), substr_count($js, 'test: function'));
        $this->assertStringContainsString('window.__kaContentNavigateBound', $js);
        foreach (['download', 'pdf', 'export', 'print', 'template', 'preview'] as $segment) {
            $this->assertStringContainsString($segment, $js);
        }
    }

    public function test_a_swap_keeps_the_toshi_state_on_the_html_element(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        // Livewire copies the server's <html> attributes on a swap, which removed the prepaint's state
        // classes and Toshi docked open after every swap. The restore runs from <head>, bound once.
        $head = strstr($html, '</head>', true);
        $this->assertNotFalse($head);
        $this->assertStringContainsString('js/ledger-swap-state.js', $head);
        $this->assertSame(1, substr_count($html, 'js/ledger-swap-state.js'));

        $js = (string) file_get_contents(public_path('js/ledger-swap-state.js'));
        $this->assertStringContainsString('window.__kaSwapStateBound', $js);
        $this->assertStringContainsString("addEventListener('livewire:navigating'", $js);
        $this->assertStringContainsString('e.detail.onSwap(', $js);
    }

    public function test_page_scripts_in_the_teacher_shell_start_after_a_swap(): void
    {
        // A swapped-in page runs its body scripts again, but DOMContentLoaded and load never fire, so a
        // script waiting only for them stays inert. Page scripts start with window.kaOnPageReady; a file that
        // still listens for a page-load event must also run at once when the document is already loaded.
        $layout = (string) file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('window.kaOnPageReady = window.kaOnPageReady || function (fn)', $layout);
        $this->assertStringContainsString("document.addEventListener('livewire:navigated', fn, { once: true })", $layout);
        $this->assertStringContainsString('window.kaOnPageLeave = window.kaOnPageLeave || function (fn)', $layout);

        $inert = [];
        foreach (['teacher', 'partials', 'components', 'class-roster', 'livewire', 'marks-releases', 'layouts/partials', 'layouts/teacher'] as $dir) {
            $path = resource_path('views/'.$dir);
            if (! is_dir($path)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (! str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }
                $source = (string) file_get_contents($file->getPathname());
                $waits = preg_match("/addEventListener\\(\\s*['\"](DOMContentLoaded|load)['\"]|window\\.onload\\s*=/", $source) === 1;
                if ($waits && ! str_contains($source, 'document.readyState')) {
                    $inert[] = str_replace(resource_path('views/'), '', $file->getPathname());
                }
            }
        }
        sort($inert);
        $this->assertSame([], $inert, 'These views wait for a page-load event that never fires after a swap; use window.kaOnPageReady');
    }

    public function test_other_layouts_do_not_load_the_ledger_shell_or_persist_toshi(): void
    {
        // A role layout that does not set the section renders exactly as before.
        $html = view('layouts.app')->render();

        $this->assertStringNotContainsString('ledger-shell', $html);
        $this->assertStringNotContainsString('ledger-page', $html);
        $this->assertStringNotContainsString('ledger-content-navigate', $html);
        $this->assertStringNotContainsString('ledger-swap-state', $html);
        $this->assertDoesNotMatchRegularExpression('/<a [^>]*\swire:navigate[\s>]/', $html);

        // The shared Toshi partials still work when no layout passes the flag (superadmin shell).
        $this->actingAs($this->teacher);
        $embed = view('layouts.partials.toshi-embed')->render();
        $this->assertStringNotContainsString('x-persist', $embed);
        $prepaint = view('layouts.partials.toshi-prepaint')->render();
        $this->assertStringNotContainsString('ka-toshi-docked', $prepaint);
    }

    public function test_the_ledger_tokens_use_theme_inline_and_do_not_replace_the_default_palette(): void
    {
        $css = (string) file_get_contents(resource_path('css/tailwind.css'));

        $this->assertStringContainsString('@theme inline {', $css);
        $this->assertStringContainsString('--color-ledger-ink: var(--d-text);', $css);
        $this->assertStringContainsString('--ledger-dot-fine: #CDD1CF;', $css);
        $this->assertStringContainsString('radial-gradient(circle, var(--ledger-dot-fine)', $css);
        $this->assertStringContainsString('--ledger-sidebar-w: 248px;', $css);
        // Names are prefixed so the existing Tailwind palette (bg-gray-200 and friends) is untouched.
        $this->assertDoesNotMatchRegularExpression('/@theme inline \{[^}]*--color-(gray|slate|red|green|blue)-/s', $css);
    }
}
