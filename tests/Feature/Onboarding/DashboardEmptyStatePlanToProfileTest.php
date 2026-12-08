<?php

namespace Tests\Feature\Onboarding;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Country;
use App\Models\CurrentPlan;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardEmptyStatePlanToProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withoutMiddleware(MustBePrivilege::class);

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Country::create([
            'name' => 'Uganda',
            'short_name' => 'UG',
            'status' => 1,
            'order' => 1,
        ]);

        $this->school = School::create([
            'name' => "Empty's School",
            'email' => 'empty@test.sch.ug',
            'phone' => '0700000066',
            'slug' => 'empty-school',
            'status' => 1,
            'curriculum' => null,
            'toshi_enabled' => 1,
        ]);

        $this->admin = User::create([
            'school_id' => $this->school->id,
            'usergroup_id' => 3,
            'name' => 'Empty Admin',
            'email' => 'admin@empty.sch.ug',
            'password' => bcrypt('password'),
            'status' => 'active',
            'email_verified' => 1,
        ]);

        Userprofile::create([
            'school_id' => $this->school->id,
            'user_id' => $this->admin->id,
            'usergroup_id' => 3,
            'firstname' => 'Empty',
            'lastname' => 'Admin',
        ]);
    }

    public function test_pre_onboarding_dashboard_hides_plan_card_and_kpi_cards(): void
    {
        $plan = Plan::create([
            'name' => 'Freemium',
            'display_name' => 'Freemium',
            'cycle' => 30,
            'no_of_students' => 0,
            'no_of_users' => 0,
            'amount' => 0,
            'order' => 1,
            'is_active' => 1,
        ]);
        CurrentPlan::create([
            'school_id' => $this->school->id,
            'plan_id' => $plan->id,
            'status' => 'running',
        ]);

        $this->actingAs($this->admin);
        $response = $this->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('data-testid="dashboard-v2-shell"', false);
        $response->assertSee('data-testid="chart-results-empty"', false)->assertSee('Nothing needs attention.', false);

        $response->assertDontSee('data-testid="plan-usage-banner"', false);
        $response->assertDontSee('Freemium Plan', false);
        $response->assertDontSee('dashboard-kpi-card', false);
        $response->assertDontSee('dashboard-notice-card', false);
        $response->assertDontSee('id="graph"', false);
    }

    public function test_post_onboarding_dashboard_shows_kpis_without_plan_card(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/admin/dashboard/dashboard.blade.php'));
        $v2 = file_get_contents(resource_path('views/admin/dashboard/dashboard_v2.blade.php'));
        $this->assertStringContainsString("@include('dashboards._school'", $v2);
        $this->assertStringNotContainsString('empty-state-product-demo', $v2);
        $this->assertStringNotContainsString('data-testid="plan-usage-banner"', $v2);
        $this->assertStringNotContainsString('data-testid="setup-banner"', $v2);

    }

    public function test_profile_settings_shows_plan_info_line(): void
    {
        $plan = Plan::create([
            'name' => 'Freemium',
            'display_name' => 'Freemium',
            'cycle' => 30,
            'no_of_students' => 0,
            'no_of_users' => 0,
            'amount' => 0,
            'order' => 1,
            'is_active' => 1,
        ]);
        CurrentPlan::create([
            'school_id' => $this->school->id,
            'plan_id' => $plan->id,
            'status' => 'running',
        ]);

        $this->actingAs($this->admin);
        $response = $this->get('/admin/editprofile');

        $response->assertOk();
        $response->assertSee('data-testid="profile-plan-info"', false);
        $response->assertSee('Current plan:', false);
        $response->assertSee('Freemium', false);
        $response->assertSee('/admin/subscriptions', false);
    }

    public function test_profile_settings_shows_no_plan_line_when_missing(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin/editprofile');

        $response->assertOk();
        $response->assertSee('data-testid="profile-plan-info"', false);
        $response->assertSee('No active plan.', false);
    }

    public function test_pre_academic_year_admin_can_open_edit_profile_for_plan_info(): void
    {
        // Re-enable MustBePrivilege — profile is allowlisted so plan can leave the dashboard.
        $this->withMiddleware(MustBePrivilege::class);

        $plan = Plan::create([
            'name' => 'Freemium',
            'display_name' => 'Freemium',
            'cycle' => 30,
            'no_of_students' => 0,
            'no_of_users' => 0,
            'amount' => 0,
            'order' => 1,
            'is_active' => 1,
        ]);
        CurrentPlan::create([
            'school_id' => $this->school->id,
            'plan_id' => $plan->id,
            'status' => 'running',
        ]);

        $this->actingAs($this->admin);
        $response = $this->get('/admin/editprofile');

        $response->assertOk();
        $response->assertSee('data-testid="profile-plan-info"', false);
        $response->assertSee('Current plan:', false);
        $response->assertSee('Freemium', false);
    }
}
