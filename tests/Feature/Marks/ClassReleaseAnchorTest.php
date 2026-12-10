<?php

namespace Tests\Feature\Marks;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Services\MarksRelease\MarksReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The release form lists one exam per sitting: the sitting's first exam, which can belong to
 * another class. A class release is stored on an exam of its own class in that sitting.
 */
class ClassReleaseAnchorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_class_release_is_stored_on_its_own_classs_exam_of_the_sitting(): void
    {
        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        DB::table('exam_types')->upsert([
            ['id' => 1, 'name' => 'Mid Term', 'code' => 'MID', 'contributes_to_report_total' => 1, 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        config(['queue.default' => 'sync', 'services.whatsapp.replies_enabled' => false]);

        $school = School::create([
            'name' => 'Anchor Primary', 'slug' => 'anchor-primary', 'email' => 'office@anchor.test',
            'phone' => '0740000126', 'status' => 1,
        ]);
        $year = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026', 'description' => 'y',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $standard = Standard::create(['school_id' => $school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $school->id, 'email' => 'admin@anchor.test', 'status' => 'active']);
        $teacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $school->id, 'email' => 'teacher@anchor.test', 'status' => 'active']);
        $term = AcademicTerm::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term III',
            'status' => 'current', 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-01',
        ]);

        // P.1's exam is made first, so it is the sitting's first exam and the one the form lists.
        $classes = [];
        foreach (['P.1', 'P.4'] as $i => $name) {
            $section = Section::create(['school_id' => $school->id, 'name' => $name, 'status' => 1]);
            $link = StandardLink::create([
                'school_id' => $school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
                'section_id' => $section->id, 'class_teacher_id' => $teacher->id, 'stream' => 'A', 'status' => 1,
            ]);
            $subject = Subject::create([
                'school_id' => $school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
                'section_id' => $section->id, 'name' => 'English', 'code' => 'ENG'.$i, 'type' => 'core', 'status' => 1,
            ]);
            $learner = User::factory()->create([
                'usergroup_id' => 6, 'school_id' => $school->id, 'name' => 'Anchor Learner '.$i,
                'email' => 'learner'.$i.'@anchor.test', 'status' => 'active',
            ]);
            StudentAcademic::create([
                'school_id' => $school->id, 'academic_year_id' => $year->id, 'user_id' => $learner->id, 'standardLink_id' => $link->id,
            ]);
            $exam = Exam::withoutEvents(fn () => Exam::create([
                'school_id' => $school->id, 'standard_id' => $standard->id, 'section_id' => $section->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'exam_type_id' => 1,
                'academic_term_id' => $term->id, 'academic_year_id' => $year->id,
                'scheduled_at' => '2026-10-10 09:00:00', 'status' => 'submitted',
            ]));
            Marks::create([
                'student_id' => $learner->id, 'exam_id' => $exam->id, 'school_id' => $school->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'section_id' => $section->id,
                'marks' => 70, 'grade' => '',
            ]);
            ExamMarksSubmission::create([
                'school_id' => $school->id, 'exam_id' => $exam->id, 'class_id' => $section->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'status' => 'locked',
                'approval_status' => 'approved', 'submitted_at' => now(), 'approved_at' => now(),
            ]);
            $classes[$name] = ['link' => $link, 'exam' => $exam];
        }

        $releases = app(MarksReleaseService::class);
        $listed = $releases->exams($admin)->first();
        $this->assertSame((int) $classes['P.1']['exam']->id, $listed['id'], 'the form lists the sitting by its first exam');

        $release = $releases->create($admin, $listed['id'], (int) $classes['P.4']['link']->id, null, 'Africa/Kampala');

        $this->assertSame((int) $classes['P.4']['exam']->id, (int) $release->exam_id);
        $this->assertSame('class', $release->scope);
        $this->assertSame((int) $classes['P.4']['link']->id, (int) $release->standard_link_id);
    }
}
