<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicYear;
use App\Models\Events;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The add-holiday form saves every holiday it is given. The form reloads the page after every
 * answer, so the outcome is kept for the reloaded page: a success message, or why nothing was saved.
 */
class HolidayFormSavesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_add_holiday_form_saves_each_holiday(): void
    {
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class, MustBeSchoolAdmin::class]);
        DB::table('usergroups')->insert(['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()]);
        $school = School::create(['name' => 'Holiday Form School', 'slug' => 'holiday-form-school', 'email' => 'holiday-form@example.test', 'phone' => '+256700000072', 'status' => 1]);
        $year = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $admin = User::factory()->create(['school_id' => $school->id, 'usergroup_id' => 3, 'status' => 'active']);

        $response = $this->actingAs($admin)->postJson('/admin/holiday/add', [
            'count' => 2,
            'title0' => 'Heroes Day', 'date0' => '2026-06-09',
            'title1' => 'Christmas Day', 'date1' => '2026-12-25',
        ]);

        $response->assertOk()->assertJsonStructure(['success']);
        $saved = Events::where('school_id', $school->id)->where('category', 'holidays')->orderBy('start_date')->get();
        $this->assertSame(['Heroes Day', 'Christmas Day'], $saved->pluck('title')->all());
        $this->assertSame(['2026-06-09', '2026-12-25'], $saved->map(fn (Events $e) => $e->start_date->format('Y-m-d'))->all());
        $this->assertSame([$year->id, $year->id], $saved->pluck('academic_year_id')->all());
        $this->assertSame(['school', 'school'], $saved->pluck('select_type')->all());
    }

    private function admin(): User
    {
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class, MustBeSchoolAdmin::class]);
        DB::table('usergroups')->insert(['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()]);
        $school = School::create(['name' => 'Holiday Message School', 'slug' => 'holiday-message-school', 'email' => 'holiday-message@example.test', 'phone' => '+256700000073', 'status' => 1]);
        AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026',
            'start_date' => '2026-02-02', 'end_date' => '2026-12-04', 'status' => 1,
        ]);

        return User::factory()->create(['school_id' => $school->id, 'usergroup_id' => 3, 'status' => 'active']);
    }

    public function test_the_reloaded_form_says_the_holidays_were_saved(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/admin/holiday/add', [
            'count' => 2,
            'title0' => 'Heroes Day', 'date0' => '2026-06-09',
            'title1' => 'Martyrs Day', 'date1' => '2026-06-03',
        ])->assertOk()->assertJson(['success' => '2 holidays added.']);

        $this->actingAs($admin)->get('/admin/holiday/add')
            ->assertOk()
            ->assertSee('2 holidays added.');
    }

    public function test_the_reloaded_form_says_why_nothing_was_saved(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/admin/holiday/add', [
            'count' => 2,
            'title0' => 'Heroes Day', 'date0' => '2026-06-09',
            'title1' => 'Boxing Day', 'date1' => '2026-12-26',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['date1' => 'Choose a date in this academic year (02 Feb 2026 to 04 Dec 2026).']);

        $this->assertSame(0, Events::where('school_id', $admin->school_id)->count());

        $this->actingAs($admin)->get('/admin/holiday/add')
            ->assertOk()
            ->assertSee('Nothing was saved. Row 2: Choose a date in this academic year (02 Feb 2026 to 04 Dec 2026).');
    }

    public function test_a_form_with_every_row_removed_says_to_add_one(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/admin/holiday/add', ['count' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['count' => 'Add at least one holiday.']);

        $this->actingAs($admin)->get('/admin/holiday/add')
            ->assertOk()
            ->assertSee('Nothing was saved. Add at least one holiday.');
    }
}
