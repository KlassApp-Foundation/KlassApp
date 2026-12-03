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
 * Ledger shell gating (PR 0): with DASHBOARD_LEDGER_ENABLED off (the default) and LEDGER_WIRE_NAVIGATE off,
 * no role renders any Ledger markup, and the shell is only reachable through the teacher layout.
 */
class LedgerGatingTest extends TestCase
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

    public function test_the_flag_and_the_switch_default_to_off_in_config(): void
    {
        $this->assertFalse(config('dashboard.ledger_enabled'));
        $this->assertFalse(config('ledger.wire_navigate')); // the spike is opt-in
    }

    public function test_teacher_page_has_no_ledger_markup_while_the_flag_is_off(): void
    {
        config(['dashboard.ledger_enabled' => false, 'ledger.wire_navigate' => false]);
        $this->assertNoLedgerMarkup($this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent());
        // The flag alone gates the shell: wire:navigate stays off too even with its switch on.
        config(['ledger.wire_navigate' => true]);
        $this->assertNoLedgerMarkup($this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent());
    }

    public function test_admin_page_has_no_ledger_markup_with_the_flag_on_or_off(): void
    {
        foreach ([false, true] as $flag) {
            config(['dashboard.ledger_enabled' => $flag]);
            $this->assertNoLedgerMarkup($this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->getContent());
        }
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
