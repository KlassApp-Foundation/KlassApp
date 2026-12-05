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

/** The add-holiday form saves every holiday it is given. */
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
}
