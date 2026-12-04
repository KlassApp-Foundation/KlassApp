<?php

namespace Tests\Feature\Excel;

use App\Imports\PromotionImport;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** The promotion file (the columns PromotionController::export writes) read back by PromotionImport. */
class PromotionImportRoundTripTest extends TestCase
{
    use RefreshDatabase;
    use WritesSpreadsheets;

    private const HEADINGS = ['std_school_pay_number', 'student_name', 'academic_status', 'comments'];

    private School $school;

    private User $admin;

    /** @var array<string,StudentAcademic> by pay number */
    private array $learners = [];

    private StudentAcademic $otherSchoolLearner;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Another school is created first, so its learner has the lower id for the shared pay number.
        $other = $this->school('Other Promotion School', 'other-promotion-school');
        $this->otherSchoolLearner = $this->learner($other['school'], $other['link'], $other['year'], 'PAY-001', 'Other Learner');

        $mine = $this->school('Promotion School', 'promotion-school');
        $this->school = $mine['school'];
        $this->learners['PAY-001'] = $this->learner($this->school, $mine['link'], $mine['year'], 'PAY-001', 'Ada Okello');
        $this->learners['PAY-002'] = $this->learner($this->school, $mine['link'], $mine['year'], 'PAY-002', 'Bea Nakato');
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 3, 'status' => 'active']);

        $next = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2027',
            'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'status' => 0,
        ]);
        Session::put('exam_id', null);
        Session::put('curr_academic_year_id', $mine['year']->id);
        Session::put('next_academic_year_id', $next->id);
        Session::put('curr_standardlink_id', $mine['link']->id);
        Session::put('next_standardlink_id', $mine['link']->id);
    }

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();
        parent::tearDown();
    }

    public function test_failed_learners_are_marked_and_counted(): void
    {
        $this->actingAs($this->admin);

        Excel::import(new PromotionImport, $this->xlsxUpload([
            self::HEADINGS,
            ['PAY-001', 'Ada Okello', 'F', 'Repeat the year'],
            ['PAY-002', 'Bea Nakato', 'F', ''],
        ]));

        $this->assertSame('fail', $this->learners['PAY-001']->fresh()->academic_status);
        $this->assertSame('fail', $this->learners['PAY-002']->fresh()->academic_status);
        $this->assertSame(2, Session::get('insertedcount'));
    }

    public function test_a_pay_number_is_looked_up_in_the_signed_in_school_only(): void
    {
        $this->actingAs($this->admin);

        Excel::import(new PromotionImport, $this->xlsxUpload([
            self::HEADINGS,
            ['PAY-001', 'Ada Okello', 'F', ''],
        ]));

        $this->assertSame('fail', $this->learners['PAY-001']->fresh()->academic_status);
        $this->assertNull($this->otherSchoolLearner->fresh()->academic_status, 'another school\'s learner with the same pay number is unchanged');
    }

    public function test_rows_that_match_no_learner_or_status_are_skipped(): void
    {
        $this->actingAs($this->admin);

        Excel::import(new PromotionImport, $this->xlsxUpload([
            self::HEADINGS,
            ['PAY-999', 'Nobody', 'F', ''],
            ['PAY-001', 'Ada Okello', 'X', ''],
            ['PAY-002', 'Bea Nakato', 'F', ''],
        ]));

        $this->assertNull($this->learners['PAY-001']->fresh()->academic_status);
        $this->assertSame('fail', $this->learners['PAY-002']->fresh()->academic_status);
        $this->assertSame(1, Session::get('insertedcount'), 'only the row that was applied is counted');
    }

    /** @return array{school: School, year: AcademicYear, link: StandardLink} */
    private function school(string $name, string $slug): array
    {
        $school = School::create(['name' => $name, 'slug' => $slug, 'email' => $slug.'@excel.test', 'phone' => '+2567000001'.strlen($slug), 'status' => 1]);
        $year = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $standard = Standard::create(['school_id' => $school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $section = Section::create(['school_id' => $school->id, 'name' => 'P.6', 'status' => 1]);
        $link = StandardLink::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $section->id, 'status' => 1,
        ]);

        return ['school' => $school, 'year' => $year, 'link' => $link];
    }

    private function learner(School $school, StandardLink $link, AcademicYear $year, string $payNumber, string $name): StudentAcademic
    {
        $user = User::factory()->create(['school_id' => $school->id, 'usergroup_id' => 6, 'name' => $name, 'status' => 'active']);

        return StudentAcademic::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'user_id' => $user->id,
            'standardLink_id' => $link->id, 'std_school_pay_number' => $payNumber,
        ]);
    }
}
