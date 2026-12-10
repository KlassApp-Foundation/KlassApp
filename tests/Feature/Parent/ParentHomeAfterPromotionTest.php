<?php

namespace Tests\Feature\Parent;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\Academics\SchoolGradingSystem;
use App\Models\ReportDivisionRange;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Services\MarksRelease\MarksReleaseService;
use App\Services\ParentLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A learner promoted into next year's class (#1475) keeps last year's released results on the
 * parent Home after the school starts the new year, until the new year has a released sitting.
 */
class ParentHomeAfterPromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_home_keeps_last_years_released_sitting_after_promotion(): void
    {
        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        DB::table('exam_types')->upsert([
            ['id' => 2, 'name' => 'End of Term', 'code' => 'EOT', 'contributes_to_report_total' => 1, 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        config(['queue.default' => 'sync', 'services.whatsapp.replies_enabled' => false]);

        $school = School::create([
            'name' => 'Promoted Primary', 'slug' => 'promoted-primary', 'email' => 'office@promoted.test',
            'phone' => '0740000125', 'status' => 1,
        ]);
        $thisYear = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026', 'description' => 'y',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $nextYear = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2027', 'description' => 'y',
            'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'status' => 0,
        ]);
        $standard = Standard::create(['school_id' => $school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        SchoolGradingSystem::create([
            'school_id' => $school->id, 'standard_id' => $standard->id,
            'grade' => 'D1', 'points' => 1, 'min_score' => 60, 'max_score' => 100, 'remark' => 'Good',
        ]);
        ReportDivisionRange::create([
            'school_id' => $school->id, 'standard_id' => $standard->id, 'label' => 'D1', 'min_aggregate' => 1, 'max_aggregate' => 3, 'position' => 0,
        ]);
        $p4 = Section::create(['school_id' => $school->id, 'name' => 'P.4', 'status' => 1]);
        $p5 = Section::create(['school_id' => $school->id, 'name' => 'P.5', 'status' => 1]);
        $admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $school->id, 'email' => 'admin@promoted.test', 'status' => 'active']);
        $teacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $school->id, 'email' => 'teacher@promoted.test', 'status' => 'active']);
        $p4Link = StandardLink::create([
            'school_id' => $school->id, 'academic_year_id' => $thisYear->id, 'standard_id' => $standard->id,
            'section_id' => $p4->id, 'class_teacher_id' => $teacher->id, 'stream' => 'A', 'status' => 1,
        ]);
        $p5Link = StandardLink::create([
            'school_id' => $school->id, 'academic_year_id' => $nextYear->id, 'standard_id' => $standard->id,
            'section_id' => $p5->id, 'class_teacher_id' => $teacher->id, 'stream' => 'A', 'status' => 1,
        ]);
        $term = AcademicTerm::create([
            'school_id' => $school->id, 'academic_year_id' => $thisYear->id, 'name' => 'Term III',
            'status' => 'current', 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-01',
        ]);
        AcademicTerm::create([
            'school_id' => $school->id, 'academic_year_id' => $nextYear->id, 'name' => 'Term I',
            'status' => 'next', 'starts_on' => '2027-02-01', 'ends_on' => '2027-05-01',
        ]);
        $subject = Subject::create([
            'school_id' => $school->id, 'academic_year_id' => $thisYear->id, 'standard_id' => $standard->id,
            'section_id' => $p4->id, 'name' => 'English', 'code' => 'ENG', 'type' => 'core', 'status' => 1,
        ]);
        $learner = User::factory()->create([
            'usergroup_id' => 6, 'school_id' => $school->id, 'name' => 'Promoted Learner',
            'email' => 'learner@promoted.test', 'status' => 'active', 'registration_number' => 'KLS0096303',
        ]);
        $thisYearRow = StudentAcademic::create([
            'school_id' => $school->id, 'academic_year_id' => $thisYear->id, 'user_id' => $learner->id, 'standardLink_id' => $p4Link->id,
        ]);

        // Last year's End of Term, released to the class.
        $exam = Exam::withoutEvents(fn () => Exam::create([
            'school_id' => $school->id, 'standard_id' => $standard->id, 'section_id' => $p4->id,
            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'exam_type_id' => 2,
            'academic_term_id' => $term->id, 'academic_year_id' => $thisYear->id,
            'scheduled_at' => '2026-11-20 09:00:00', 'status' => 'submitted',
        ]));
        Marks::create([
            'student_id' => $learner->id, 'exam_id' => $exam->id, 'school_id' => $school->id,
            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'section_id' => $p4->id,
            'marks' => 87, 'grade' => '',
        ]);
        ExamMarksSubmission::create([
            'school_id' => $school->id, 'exam_id' => $exam->id, 'class_id' => $p4->id,
            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'status' => 'locked',
            'approval_status' => 'approved', 'submitted_at' => now(), 'approved_at' => now(),
        ]);
        $releases = app(MarksReleaseService::class);
        $release = $releases->create($admin, (int) $exam->id, (int) $p4Link->id, null, 'Africa/Kampala');
        $this->assertTrue($releases->run((int) $release->id));

        app(ParentLinkService::class)->linkByStudentId('+256700555077', $learner->id, 'Promo Parent');
        $parent = User::findOrFail((int) DB::table('student_parent_links')->where('student_id', $learner->id)->value('parent_id'));
        $parent->update(['status' => 'active']);

        // Promotion (ClassPromotion::placeInNextYear): next year's row, this year's row left as it is.
        $nextRow = $thisYearRow->replicate(['id', 'created_at', 'updated_at']);
        $nextRow->academic_year_id = $nextYear->id;
        $nextRow->standardLink_id = $p5Link->id;
        $nextRow->save();

        // The school starts the new year.
        $thisYear->update(['status' => 0]);
        $nextYear->update(['status' => 1]);
        Cache::forget('academic_year_for_school_'.$school->id);

        $page = $this->actingAs($parent)->get(route('parent.dashboard'))->assertOk()->getContent();

        // The learner card shows next year's class, and last year's released sitting still shows.
        $this->assertStringContainsString('P.5', $page);
        $this->assertStringContainsString('End of Term, Term III 2026', $page);
        $this->assertDoesNotMatchRegularExpression('/data-testid="kpi-total"[^>]*data-status="empty"/', $page);
    }
}
