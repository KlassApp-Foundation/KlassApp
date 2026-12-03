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
 * The teacher layout renders the Ledger shell, with no flag (owner decision 2026-12-03: design adoption uses no
 * feature flags). Other roles' layouts do not opt in and carry no Ledger markup.
 */
class TeacherLayoutRendersLedgerShellTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $admin;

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
        $this->admin = User::create([
            'school_id' => $school->id, 'usergroup_id' => 3, 'name' => 'Test Admin',
            'email' => 'admin@ledger-shell.sch.ug', 'password' => bcrypt('password'),
            'status' => 'active', 'email_verified' => 1,
        ]);
        Userprofile::create([
            'school_id' => $school->id, 'user_id' => $this->admin->id, 'usergroup_id' => 3,
            'firstname' => 'Test', 'lastname' => 'Admin',
        ]);
    }

    public function test_the_teacher_layout_renders_the_ledger_shell_with_no_flag(): void
    {
        // No configuration is set here: the Ledger shell is simply the teacher shell.
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*\bledger-shell\b/', $html);
        $this->assertStringContainsString('css/ledger-shell.css', $html);
        $this->assertStringContainsString('data-ledger-shell', $html);
        $this->assertStringContainsString(' x-persist="toshi"', $html);
    }

    public function test_the_teacher_shell_links_pages_with_wire_navigate_and_no_switch(): void
    {
        // PR 0b made the chrome scripts swap-safe and removed LEDGER_WIRE_NAVIGATE: no switch is left.
        $this->assertNull(config('ledger'));
        $this->assertFileDoesNotExist(config_path('ledger.php'));
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a [^>]*\swire:navigate[\s>]/', $html);
    }

    public function test_the_admin_layout_has_no_ledger_markup(): void
    {
        $this->assertNoLedgerMarkup($this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->getContent());
    }

    public function test_only_the_teacher_layout_opts_into_the_shell(): void
    {
        $optIns = [];
        foreach (glob(resource_path('views/**/*.blade.php'), GLOB_BRACE) + glob(resource_path('views/*/*/*.blade.php')) as $file) {
            if (preg_match("/^\\s*@section\\('shell-class'/m", file_get_contents($file))) {
                $optIns[] = str_replace(resource_path('views/'), '', $file);
            }
        }
        $this->assertSame(['layouts/teacher/layout.blade.php'], array_values(array_unique($optIns)));
    }

    private function assertNoLedgerMarkup(string $html): void
    {
        $this->assertDoesNotMatchRegularExpression('/<body[^>]*\bledger-shell\b/', $html);
        $this->assertStringNotContainsString('ledger-shell.css', $html);
        $this->assertStringNotContainsString('data-ledger', $html);
        $this->assertStringNotContainsString(' x-persist="', $html); // a plain search: a regex backtracks out on the long inline snapshots
        $this->assertDoesNotMatchRegularExpression('/<a [^>]*\swire:navigate[\s>]/', $html);
        // Livewire tags its own script with data-navigate-once; nothing of ours may carry it.
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*livewire\.min\.js)[^>]*data-navigate-once/', $html);
    }
}
