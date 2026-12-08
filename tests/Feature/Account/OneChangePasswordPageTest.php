<?php

namespace Tests\Feature\Account;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Every role changes its password on one page, /account/password; the old per-role pages send people there. */
class OneChangePasswordPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_old_per_role_change_password_pages_redirect_to_the_account_page(): void
    {
        DB::table('usergroups')->upsert(collect([3 => 'schooladmin', 5 => 'teacher', 6 => 'student', 10 => 'receptionist', 11 => 'accountant'])
            ->map(fn ($name, $id) => ['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()])->values()->all(), 'id');
        $school = School::create(['name' => 'One Page School', 'slug' => 'one-page', 'email' => 'office@one-page.test', 'phone' => '0700000444', 'status' => 1, 'registration_country' => 'Uganda']);
        // A set-up school: the admin area sends admins of a school with no year or classes to the dashboard first.
        \App\Models\AcademicYear::create(['school_id' => $school->id, 'name' => (string) now()->year, 'description' => 'Current Academic Year', 'start_date' => now()->subMonth(), 'end_date' => now()->addMonths(6), 'status' => 1]);
        \App\Models\Standard::create(['school_id' => $school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        \Illuminate\Support\Facades\Cache::flush();

        foreach ([3 => '/admin/changepassword', 5 => '/teacher/changepassword', 6 => '/student/changepassword', 10 => '/receptionist/changepassword', 11 => '/accountant/changepassword'] as $group => $url) {
            $user = User::factory()->create(['usergroup_id' => $group, 'school_id' => $school->id]);
            $this->actingAs($user)->get($url)->assertRedirect('/account/password');
            $this->actingAs($user)->post($url, ['oldpassword' => 'x', 'newpassword' => 'y', 'confirmpassword' => 'y'])->assertRedirect('/account/password');
        }

        $this->get('/account/password')->assertOk()->assertSee('data-testid="change-password-form"', false);
    }
}
