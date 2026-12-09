<?php

namespace Tests\Feature\Setup;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Settings → Academic terms finds the year by its status (current = 1), not by its description text,
 * and Add Term has a year field: the admin can list the year's terms and add one to any of the
 * school's years, with names that follow the school's own pattern (Term I or Term 1).
 */
class AdminTermsListAndAddTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private AcademicYear $year;

    private AcademicYear $next;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class]);
        DB::table('usergroups')->insertOrIgnore([['id' => 3, 'name' => 'SchoolAdmin', 'created_at' => now(), 'updated_at' => now()]]);
        $this->school = School::create(['name' => 'Terms School', 'slug' => 'terms-'.uniqid(), 'email' => uniqid().'@terms.test', 'phone' => '0701'.random_int(100000, 999999), 'status' => 1]);
        $this->admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $this->school->id, 'status' => 'active']);
        // The description is free text: a school's own words, not "Current Academic Year".
        $this->year = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026', 'description' => 'Terms School academic year', 'start_date' => '2026-02-01', 'end_date' => '2026-12-04', 'status' => 1]);
        $this->next = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2027', 'description' => 'Next', 'start_date' => '2027-02-01', 'end_date' => '2027-12-03', 'status' => 2]);
        Cache::forget('academic_year_for_school_'.$this->school->id);
        foreach (['Term I' => ['2026-02-02', '2026-04-30'], 'Term II' => ['2026-05-25', '2026-08-21']] as $name => [$from, $to]) {
            AcademicTerm::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => $name, 'starts_on' => $from, 'ends_on' => $to, 'status' => 'last']);
        }
    }

    public function test_the_terms_page_lists_the_current_years_terms_whatever_the_years_description(): void
    {
        $this->actingAs($this->admin)->get('/admin/academic-term')->assertOk()
            ->assertDontSee('No academic terms found for this year.')
            ->assertSeeInOrder(['Term I', 'Term II']);
    }

    public function test_add_term_has_a_year_field_and_offers_the_schools_own_term_names_not_yet_used(): void
    {
        $page = $this->actingAs($this->admin)->get('/admin/academic-term/create')->assertOk();
        $page->assertSee('name="academic_year_id"', false)->assertSee('2027');
        $this->assertSame(['Term III'], $page->viewData('terms'));

        $this->assertSame(['Term I', 'Term II', 'Term III'], $this->actingAs($this->admin)->get('/admin/academic-term/create?year='.$this->next->id)->viewData('terms'));
    }

    public function test_P7_add_term_carries_the_year_reload_hooks(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/academic-term/create')->assertOk()->getContent();

        $this->assertStringContainsString('data-term-form', $html);
        $this->assertStringContainsString('data-year-url="'.route('admin.academic-term.create').'"', $html);
        $this->assertMatchesRegularExpression('/<select name="academic_year_id"/', $html);
    }

    /** The page content is a Vue root that drops inline scripts, so the year reload must render after it. */
    public function test_P7_the_year_reload_script_renders_outside_the_vue_root(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/academic-term/create')->assertOk()->getContent();

        $script = strpos($html, "[data-term-form] select[name=\"academic_year_id\"]");
        $this->assertNotFalse($script, 'the year reload script is on the page');
        $this->assertGreaterThan(strrpos($html, '</main>'), $script, 'the script must come after the #app root closes');
        $this->assertGreaterThan(strpos($html, '<script', strrpos($html, '</main>')) - 1, $script);
    }

    public function test_P7_an_end_date_before_the_start_date_is_refused_in_plain_words(): void
    {
        $this->actingAs($this->admin)->from('/admin/academic-term/create')->post('/admin/academic-term/store', [
            'academic_year_id' => $this->next->id, 'name' => 'Term I', 'starts_on' => '2027-04-30', 'ends_on' => '2027-02-01',
        ])->assertSessionHasErrors(['ends_on' => 'The end date must be on or after the start date.']);
    }

    public function test_the_admin_adds_a_term_to_the_current_year(): void
    {
        $this->actingAs($this->admin)->post('/admin/academic-term/store', [
            'academic_year_id' => $this->year->id, 'name' => 'Term III', 'starts_on' => '2026-09-14', 'ends_on' => '2026-11-28',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/academic-term?year='.$this->year->id);

        $this->assertDatabaseHas('academic_terms', ['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => 'Term III']);
    }

    public function test_the_next_year_gets_its_own_term_i_and_the_list_shows_it(): void
    {
        $this->actingAs($this->admin)->post('/admin/academic-term/store', [
            'academic_year_id' => $this->next->id, 'name' => 'Term I', 'starts_on' => '2027-02-01', 'ends_on' => '2027-04-30',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/academic-term?year='.$this->next->id);

        $this->actingAs($this->admin)->get('/admin/academic-term?year='.$this->next->id)->assertOk()
            ->assertSee('Term I')->assertDontSee('Term II');
    }

    public function test_the_same_name_twice_in_one_year_and_another_schools_year_are_refused(): void
    {
        $this->actingAs($this->admin)->post('/admin/academic-term/store', ['academic_year_id' => $this->year->id, 'name' => 'Term II'])
            ->assertSessionHasErrors('name');

        $other = School::create(['name' => 'Other', 'slug' => 'other-'.uniqid(), 'email' => uniqid().'@o.test', 'phone' => '0702'.random_int(100000, 999999), 'status' => 1]);
        $otherYear = AcademicYear::create(['school_id' => $other->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1]);
        $this->actingAs($this->admin)->post('/admin/academic-term/store', ['academic_year_id' => $otherYear->id, 'name' => 'Term I'])
            ->assertSessionHasErrors('academic_year_id');
        $this->actingAs($this->admin)->get('/admin/academic-term?year='.$otherYear->id)->assertNotFound();

        $this->assertSame(0, AcademicTerm::query()->where('academic_year_id', $otherYear->id)->count());
    }
}
