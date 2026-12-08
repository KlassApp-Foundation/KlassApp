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
use App\Services\Parent\ParentPortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The parent Marks page shows each released sitting's own division and aggregate. A later sitting in
 * the same term that is not released yet never changes them.
 */
class ParentDivisionIsTheSittingsOwnTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_division_and_aggregate_come_only_from_the_released_sitting(): void
    {
        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        DB::table('exam_types')->upsert([
            ['id' => 1, 'name' => 'Mid Term', 'code' => 'MID', 'contributes_to_report_total' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'End of Term', 'code' => 'EOT', 'contributes_to_report_total' => 1, 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        config(['queue.default' => 'sync', 'services.whatsapp.replies_enabled' => false]);

        $school = School::create([
            'name' => 'Sitting Primary', 'slug' => 'sitting-primary', 'email' => 'office@sitting.test',
            'phone' => '0740000123', 'status' => 1,
        ]);
        $year = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026', 'description' => 'y',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $standard = Standard::create(['school_id' => $school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        SchoolGradingSystem::create([
            'school_id' => $school->id, 'standard_id' => $standard->id,
            'grade' => 'D1', 'points' => 1, 'min_score' => 60, 'max_score' => 100, 'remark' => 'Good',
        ]);
        SchoolGradingSystem::create([
            'school_id' => $school->id, 'standard_id' => $standard->id,
            'grade' => 'F9', 'points' => 6, 'min_score' => 0, 'max_score' => 59, 'remark' => 'Fair',
        ]);
        ReportDivisionRange::create([
            'school_id' => $school->id, 'standard_id' => $standard->id, 'label' => 'D1', 'min_aggregate' => 1, 'max_aggregate' => 3, 'position' => 0,
        ]);
        ReportDivisionRange::create([
            'school_id' => $school->id, 'standard_id' => $standard->id, 'label' => 'D2', 'min_aggregate' => 4, 'max_aggregate' => 9, 'position' => 1,
        ]);
        $section = Section::create(['school_id' => $school->id, 'name' => 'P.1', 'status' => 1]);
        $admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $school->id, 'email' => 'admin@sitting.test', 'status' => 'active']);
        $teacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $school->id, 'email' => 'teacher@sitting.test', 'status' => 'active']);
        $link = StandardLink::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $section->id, 'class_teacher_id' => $teacher->id, 'stream' => 'A', 'status' => 1,
        ]);
        $term = AcademicTerm::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term II',
            'status' => 'current', 'starts_on' => '2026-05-01', 'ends_on' => '2026-08-01',
        ]);
        $subject = Subject::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $section->id, 'name' => 'English', 'code' => 'ENG', 'type' => 'core', 'status' => 1,
        ]);
        $learner = User::factory()->create([
            'usergroup_id' => 6, 'school_id' => $school->id, 'name' => 'Sitting Learner',
            'email' => 'learner@sitting.test', 'status' => 'active', 'registration_number' => 'KLS0096301',
        ]);
        StudentAcademic::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'user_id' => $learner->id, 'standardLink_id' => $link->id,
        ]);

        $sitting = function (int $typeId, int $mark, string $when) use ($school, $standard, $section, $subject, $teacher, $term, $year, $learner): Exam {
            $exam = Exam::withoutEvents(fn () => Exam::create([
                'school_id' => $school->id, 'standard_id' => $standard->id, 'section_id' => $section->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'exam_type_id' => $typeId,
                'academic_term_id' => $term->id, 'academic_year_id' => $year->id,
                'scheduled_at' => $when, 'status' => 'submitted',
            ]));
            Marks::create([
                'student_id' => $learner->id, 'exam_id' => $exam->id, 'school_id' => $school->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'section_id' => $section->id,
                'marks' => $mark, 'grade' => '',
            ]);
            ExamMarksSubmission::create([
                'school_id' => $school->id, 'exam_id' => $exam->id, 'class_id' => $section->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'status' => 'locked',
                'approval_status' => 'approved', 'submitted_at' => now(), 'approved_at' => now(),
            ]);

            return $exam;
        };
        $midTerm = $sitting(1, 50, '2026-06-10 09:00:00');
        $sitting(2, 90, '2026-07-25 09:00:00');
        $releases = app(MarksReleaseService::class);
        $release = $releases->create($admin, (int) $midTerm->id, (int) $link->id, null, 'Africa/Kampala');
        $this->assertTrue($releases->run((int) $release->id));

        $bundle = app(ParentPortalService::class)->bundle($learner, (int) $school->id);
        $groups = $bundle['grades']['exam_groups'];

        $this->assertCount(1, $groups, 'only the released Mid Term is shown');
        $this->assertStringContainsString('Mid Term', $groups[0]['exam_type']);
        $this->assertSame('D2', $groups[0]['division'], 'Mid Term alone: 50 is 6 points, Division D2');
        $this->assertEquals(6, $groups[0]['aggregate']);

        $page = view('portal.partials.family-marks', ['bundle' => $bundle, 'links' => ['report' => '/parent/report']])->render();
        $this->assertMatchesRegularExpression('/data-testid="family-division">\s*Division D2\s*</', $page);
        $this->assertMatchesRegularExpression('/data-testid="family-aggregate">\s*Aggregate 6\s*</', $page);
    }
}
