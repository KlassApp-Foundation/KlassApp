<?php

namespace Tests\Feature\Admin;

use App\Helpers\SiteHelper;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * P2: the top-bar academic year switch changes only what the person who used it is viewing. Nobody
 * else's year changes, and the school's current year is set only in Settings.
 */
class YearViewIsPerPersonTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $y2026;

    private AcademicYear $y2027;

    private User $admin;

    private User $otherAdmin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = School::create([
            'name' => 'Year View School', 'slug' => 'year-view-'.uniqid(), 'email' => 'year-view-'.uniqid().'@t.sch.ug',
            'phone' => '070'.random_int(1000000, 9999999), 'status' => 1,
        ]);
        $this->y2026 = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026', 'description' => 'Year',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->y2027 = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2027', 'description' => 'Year',
            'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'status' => 0,
        ]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 3, 'email' => 'year-admin@t.sch.ug', 'status' => 'active']);
        $this->otherAdmin = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 3, 'email' => 'year-admin2@t.sch.ug', 'status' => 'active']);
        $this->teacher = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 5, 'email' => 'year-teacher@t.sch.ug', 'status' => 'active']);
    }

    private function viewedYearFor(User $user): ?int
    {
        $this->flushSession(); // a new login: this person's own, empty session

        return $this->actingAs($user)->getJson('/admin/list/academicyear')->assertOk()->json('current_year.id');
    }

    public function test_P2_one_user_switching_year_does_not_change_it_for_anyone_else(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/academicyear/index', ['academic_year_id' => $this->y2027->id])
            ->assertOk();

        // The admin who switched now sees 2027, in this session.
        $this->actingAs($this->admin)->getJson('/admin/list/academicyear')
            ->assertOk()->assertJsonPath('current_year.id', $this->y2027->id);

        // Another admin and a teacher of the same school, each in their own session, still see 2026.
        $this->assertSame($this->y2026->id, $this->viewedYearFor($this->otherAdmin));
        $this->assertSame($this->y2026->id, SiteHelper::getAcademicYear($this->school->id)?->id, 'outside anyone\'s session the year is the school\'s');
        $this->assertSame($this->y2026->id, $this->viewedYearFor($this->admin), 'the same admin on a fresh login sees the school year again');

        // The school's current year itself never moved.
        $this->assertSame($this->y2026->id, SiteHelper::schoolCurrentYear($this->school->id)->id);
        $this->assertSame(1, (int) $this->y2026->fresh()->status);
        $this->assertSame(0, (int) $this->y2027->fresh()->status);
    }

    public function test_P2_switching_back_to_the_school_year_clears_the_personal_view(): void
    {
        $this->actingAs($this->admin)->post('/admin/academicyear/index', ['academic_year_id' => $this->y2027->id])->assertOk();
        $this->actingAs($this->admin)->post('/admin/academicyear/index', ['academic_year_id' => $this->y2026->id])->assertOk();

        $this->assertNull(session(SiteHelper::viewingYearKey($this->school->id)));
        $this->actingAs($this->admin)->getJson('/admin/list/academicyear')->assertJsonPath('current_year.id', $this->y2026->id);
    }

    public function test_P2_the_switch_only_accepts_a_year_of_the_users_own_school(): void
    {
        $other = School::create([
            'name' => 'Other School', 'slug' => 'other-'.uniqid(), 'email' => 'other-'.uniqid().'@t.sch.ug',
            'phone' => '070'.random_int(1000000, 9999999), 'status' => 1,
        ]);
        $foreign = AcademicYear::create([
            'school_id' => $other->id, 'name' => '2030', 'description' => 'Year',
            'start_date' => '2030-01-01', 'end_date' => '2030-12-31', 'status' => 1,
        ]);

        $this->actingAs($this->admin)->post('/admin/academicyear/index', ['academic_year_id' => $foreign->id])->assertNotFound();
        $this->assertNull(session(SiteHelper::viewingYearKey($this->school->id)));
    }
}
