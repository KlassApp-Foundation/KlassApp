<?php

namespace Tests\Feature\Teacher;

use App\Http\Middleware\MustBeTeacher;
use App\Models\AcademicYear;
use App\Models\NoticeBoard;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The teacher Notices page (resources/assets/js/components/noticeboard/List.vue, mode "teacher") asks for
 * the notices at /teacher/notice/show/list and for the class filter at /teacher/notice/list.
 */
class TeacherNoticeListTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private User $teacher;

    private StandardLink $ownClass;

    private StandardLink $otherClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(MustBeTeacher::class);
        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = $this->school('Northwind Notices');
        $this->year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->teacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'name' => 'Notice Teacher']);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'P.4', 'order' => 4, 'status' => 1]);
        $this->ownClass = $this->stream($standard, 'Blue');
        $this->otherClass = $this->stream($standard, 'Green');
        $subject = Subject::create([
            'school_id' => $this->school->id, 'standard_id' => $standard->id, 'section_id' => $this->ownClass->section_id,
            'academic_year_id' => $this->year->id, 'name' => 'English', 'type' => 'core', 'status' => 1,
        ]);
        Teacherlink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'standardLink_id' => $this->ownClass->id, 'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id,
        ]);
    }

    public function test_the_teacher_sees_current_school_notices_and_their_own_classes_notices(): void
    {
        $school = $this->notice('Sports day', null);
        $own = $this->notice('Blue class trip', $this->ownClass->id);
        $this->notice('Green class trip', $this->otherClass->id);
        $this->notice('Old notice', null, expired: true);
        $this->notice('Draft notice', null, status: 0);

        $other = $this->school('Other School');
        $otherYear = AcademicYear::create(['school_id' => $other->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1]);
        NoticeBoard::create([
            'school_id' => $other->id, 'academic_year_id' => $otherYear->id, 'standardLink_id' => null, 'type' => 'school',
            'title' => 'Other school notice', 'publish_date' => now(), 'expire_date' => now()->addDays(5), 'description' => 'x', 'status' => 1,
        ]);

        $titles = collect($this->actingAs($this->teacher)
            ->getJson('/teacher/notice/show/list/?standardLink_id=&search=')
            ->assertOk()
            ->json('data'))->pluck('title')->sort()->values()->all();

        $this->assertSame(['Blue class trip', 'Sports day'], $titles);
        $this->assertNotNull($school);
        $this->assertNotNull($own);
    }

    public function test_show_expired_adds_expired_notices_of_the_same_school_only(): void
    {
        $this->notice('Sports day', null);
        $this->notice('Old notice', null, expired: true);
        $this->notice('Old green notice', $this->otherClass->id, expired: true);

        $titles = collect($this->actingAs($this->teacher)
            ->getJson('/teacher/notice/show/list/?showExpired=true')
            ->assertOk()
            ->json('data'))->pluck('title')->sort()->values()->all();

        $this->assertSame(['Old notice', 'Sports day'], $titles);
    }

    public function test_the_class_filter_lists_the_teachers_classes_and_narrows_the_notices(): void
    {
        $this->notice('Sports day', null);
        $this->notice('Blue class trip', $this->ownClass->id);

        $classes = $this->actingAs($this->teacher)
            ->getJson('/teacher/notice/list')
            ->assertOk()
            ->json('standardLinklist');
        $this->assertSame([$this->ownClass->id], collect($classes)->pluck('id')->all());

        $titles = collect($this->actingAs($this->teacher)
            ->getJson('/teacher/notice/show/list/?standardLink_id='.$this->ownClass->id.'&search=')
            ->assertOk()
            ->json('data'))->pluck('title')->all();
        $this->assertSame(['Blue class trip'], $titles);

        $titles = collect($this->actingAs($this->teacher)
            ->getJson('/teacher/notice/show/list/?standardLink_id=&search=sports')
            ->assertOk()
            ->json('data'))->pluck('title')->all();
        $this->assertSame(['Sports day'], $titles);
    }

    private function school(string $name): School
    {
        return School::create([
            'name' => $name.' '.uniqid(), 'slug' => 'school-'.uniqid(), 'email' => uniqid().'@notices.test',
            'phone' => '555'.random_int(1000000, 9999999), 'status' => 1,
        ]);
    }

    private function stream(Standard $standard, string $name): StandardLink
    {
        $section = Section::create(['school_id' => $this->school->id, 'name' => $name, 'status' => 1]);

        return StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'standard_id' => $standard->id, 'section_id' => $section->id, 'stream' => $name, 'status' => 1,
        ]);
    }

    private function notice(string $title, ?int $standardLinkId, bool $expired = false, int $status = 1): NoticeBoard
    {
        return NoticeBoard::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'standardLink_id' => $standardLinkId,
            'type' => $standardLinkId ? 'class' : 'school', 'title' => $title, 'publish_date' => now()->subDays(10),
            'expire_date' => $expired ? now()->subDays(2) : now()->addDays(5), 'description' => 'Details', 'status' => $expired ? 0 : $status,
        ]);
    }
}
