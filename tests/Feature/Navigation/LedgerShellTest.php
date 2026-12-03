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
        config(['dashboard.ledger_enabled' => true]); // the shell is behind the dashboard flag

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

    public function test_nav_links_swap_pages_without_a_reload_unless_the_switch_is_off(): void
    {
        config(['ledger.wire_navigate' => true]);
        $on = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();
        // Livewire's own scripts mention wire:navigate, so look for the attribute on a link.
        $this->assertMatchesRegularExpression('/<a [^>]*\swire:navigate[\s>]/', $on);
        // jQuery and custom.js sit in <head> so a swap never re-runs them (a second jQuery orphans the handlers).
        $this->assertLessThan(strpos($on, '</head>'), strpos($on, 'js/jquery.min.js'));
        $this->assertSame(1, substr_count($on, 'js/jquery.min.js'));
        $this->assertStringContainsString('data-ledger-navigate="1"', $on);

        config(['ledger.wire_navigate' => false]);
        $off = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/<a [^>]*\swire:navigate[\s>]/', $off);
        $this->assertGreaterThan(strpos($off, '</head>'), strpos($off, 'js/jquery.min.js'));
        $this->assertStringContainsString('data-ledger-navigate="0"', $off);
    }

    public function test_the_toshi_panel_is_kept_resident_under_persist(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('x-persist="toshi"', $html);
        $this->assertStringContainsString('data-toshi-root', $html);
        $this->assertStringContainsString("style.setProperty('--toshi-w', '400px')", $html, 'opens at 400px every time');
    }

    public function test_other_layouts_do_not_load_the_ledger_shell_or_persist_toshi(): void
    {
        // A role layout that does not set the section renders exactly as before.
        $html = view('layouts.app')->render();

        $this->assertStringNotContainsString('ledger-shell', $html);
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
