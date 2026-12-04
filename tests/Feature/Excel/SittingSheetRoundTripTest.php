<?php

namespace Tests\Feature\Excel;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\Academics\SchoolGradingSystem;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

/** The combined sheet download holds the same rows the page shows, cell for cell. */
class SittingSheetRoundTripTest extends TestCase
{
    use RefreshDatabase;
    use WritesSpreadsheets;

    private School $school;
    private School $otherSchool;
    private User $admin;
    private User $teacher;
    private User $otherTeacher;
    private User $ada;
    private User $bea;
    private Section $section;
    private StandardLink $east;
    private StandardLink $west;
    private AcademicTerm $term;
    private Subject $english;
    private Exam $englishExam;
    private Subject $maths;
    private Exam $mathsExam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\MustBePrivilege::class);

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('exam_types')->insert([
            ['id' => 2, 'name' => 'End Of Term', 'code' => 'EOT', 'contributes_to_report_total' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->school = School::create([
            'name' => 'Sheet School', 'slug' => 'excel-sheet-school',
            'email' => 'sheet@excel.test', 'phone' => '+256700000041',
            'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $this->otherSchool = School::create([
            'name' => 'Other Sheet School', 'slug' => 'excel-sheet-other',
            'email' => 'other@excel.test', 'phone' => '+256700000042',
            'status' => 1, 'registration_country' => 'Uganda',
        ]);

        $year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'description' => 'AY 2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->term = AcademicTerm::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => 'Term I', 'starts_on' => '2026-01-01', 'ends_on' => '2026-04-30',
            'status' => 'current',
        ]);
        $standard = Standard::create([
            'school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1,
        ]);
        $this->section = Section::create([
            'school_id' => $this->school->id, 'name' => 'P.7', 'status' => 1,
        ]);
        $this->teacher = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 5,
            'name' => 'Class Teacher', 'email' => 'class@excel.test', 'status' => 'active',
        ]);
        $this->otherTeacher = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 5,
            'name' => 'Other Teacher', 'email' => 'other.teacher@excel.test', 'status' => 'active',
        ]);
        $this->section->class_teacher_id = $this->teacher->id;
        $this->section->save();

        $this->east = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $this->section->id,
            'class_teacher_id' => $this->teacher->id, 'stream' => 'East', 'status' => 1,
        ]);
        $this->west = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $this->section->id,
            'class_teacher_id' => $this->teacher->id, 'stream' => 'West', 'status' => 1,
        ]);

        $this->admin = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 3,
            'name' => 'Sheet Admin', 'email' => 'admin@excel.test', 'status' => 'active',
        ]);
        $this->ada = $this->learner('Ada East', $this->east, $year);
        $this->bea = $this->learner('Bea West', $this->west, $year);

        $this->english = Subject::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $this->section->id,
            'name' => 'English', 'code' => 'ENG', 'type' => 'core', 'status' => 1,
        ]);
        SchoolGradingSystem::create([
            'school_id' => $this->school->id, 'standard_id' => $standard->id,
            'grade' => 'C3', 'points' => 3, 'min_score' => 0, 'max_score' => 100, 'remark' => 'C3',
        ]);

        $this->englishExam = Exam::withoutEvents(fn () => Exam::create([
            'school_id' => $this->school->id,
            'standard_id' => $standard->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->english->id,
            'teacher_id' => $this->teacher->id,
            'exam_type_id' => 2,
            'academic_term_id' => $this->term->id,
            'academic_year_id' => $year->id,
            'scheduled_at' => '2026-04-01',
            'status' => 'undone',
        ]));
        $this->mark($this->ada, 80);
        $this->mark($this->bea, 70);
        ExamMarksSubmission::create([
            'school_id' => $this->school->id,
            'exam_id' => $this->englishExam->id,
            'class_id' => $this->section->id,
            'subject_id' => $this->english->id,
            'teacher_id' => $this->teacher->id,
            'status' => 'submitted',
            'approval_status' => 'approved',
        ]);


        $this->maths = Subject::create([
            "school_id" => $this->school->id, "academic_year_id" => $year->id,
            "standard_id" => $standard->id, "section_id" => $this->section->id,
            "name" => "Maths", "code" => "MTC", "type" => "core", "status" => 1,
        ]);
        $this->mathsExam = Exam::withoutEvents(fn () => Exam::create([
            "school_id" => $this->school->id, "standard_id" => $standard->id,
            "section_id" => $this->section->id, "subject_id" => $this->maths->id,
            "teacher_id" => $this->otherTeacher->id, "exam_type_id" => 2,
            "academic_term_id" => $this->term->id, "academic_year_id" => $year->id,
            "scheduled_at" => "2026-04-02", "status" => "undone",
        ]));
        $this->saveMark($this->mathsExam, $this->ada, 61);
        $this->saveMark($this->mathsExam, $this->bea, null);
        ExamMarksSubmission::create([
            "school_id" => $this->school->id, "exam_id" => $this->mathsExam->id,
            "class_id" => $this->section->id, "subject_id" => $this->maths->id,
            "teacher_id" => $this->otherTeacher->id, "status" => "submitted", "approval_status" => "approved",
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();
        parent::tearDown();
    }
    public function test_the_admin_download_reads_back_as_the_page_shows(): void
    {
        $book = $this->download($this->actingAs($this->admin)->get(route('admin.marksheet.download', $this->filters())));
        $this->assertSame(["Combined sheet"], $book->getSheetNames());
        $this->assertSame([
            ["Student", "Stream", "ENGLISH (Approved)", "MATHS (Approved)", "Total", "Average", "Aggregate", "Position"],
            ["Ada East", "East", "80", "61", "141", "71", "3", "1 of 2"],
            ["Bea West", "West", "70", "ABS", "70", "35", "3", "1 of 2"],
        ], $book->getActiveSheet()->toArray());
        $this->assertDoesNotMatchRegularExpression("/\\d\\.\\d/", json_encode($book->getActiveSheet()->toArray()), "whole numbers only");

        $html = $this->actingAs($this->admin)->get(route("admin.marks.filter", $this->filters()))->assertOk()->getContent();
        foreach (["Ada East", "Bea West", "141", "71", "35"] as $shown) {
            $this->assertStringContainsString($shown, $html, "the page shows what the file holds");
        }
    }

    public function test_the_class_teacher_download_is_the_same_file(): void
    {
        $admin = $this->download($this->actingAs($this->admin)->get(route("admin.marksheet.download", $this->filters())));
        $teacher = $this->download($this->actingAs($this->teacher)->get(route("teacher.marks.sheet.download", $this->filters())));

        $this->assertSame($admin->getSheetNames(), $teacher->getSheetNames());
        $this->assertSame($admin->getActiveSheet()->toArray(), $teacher->getActiveSheet()->toArray());
    }

    /** @return array<string,int> */
    private function filters(): array
    {
        return ['class' => $this->section->id, 'term' => $this->term->id, 'examType' => 2];
    }

    private function download(TestResponse $response): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $response->assertOk();
        $base = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $base);

        return IOFactory::load($this->xlsxFromBinary(file_get_contents($base->getFile()->getPathname())));
    }

    private function learner(string $name, StandardLink $link, AcademicYear $year): User
    {
        $user = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 6, 'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@excel.test', 'status' => 'active',
        ]);
        StudentAcademic::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'user_id' => $user->id, 'standardLink_id' => $link->id,
        ]);

        return $user;
    }

    private function mark(User $student, int $score): void
    {
        $this->saveMark($this->englishExam, $student, $score);
    }

    /** A null score saves the learner as absent. */
    private function saveMark(Exam $exam, User $student, ?int $score): void
    {
        Marks::create([
            'student_id' => $student->id, 'exam_id' => $exam->id, 'school_id' => $this->school->id,
            'subject_id' => $exam->subject_id, 'teacher_id' => $exam->teacher_id, 'section_id' => $this->section->id,
            'marks' => $score ?? 0, 'absent' => $score === null ? 1 : 0, 'grade' => $score === null ? 'AB' : 'stored',
        ]);
    }
}
