<?php

namespace App\Services\Dashboard;

use App\Contracts\Results\ReleaseGate;
use App\Helpers\SiteHelper;
use App\Models\Events;
use App\Models\NoticeBoard;
use App\Models\User;
use App\Support\DisplayName;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Figures for the parent Home (Ledger handoff section 9, board D4-PA): the child's latest released
 * sitting (total, aggregate, division, release date), reports released this term, the learner card
 * and the school's notices and events. Results come only from the portal bundle, which already
 * holds released sittings only.
 */
class ParentDashboardFigures
{
    public function __construct(
        private SchoolDashboardFigures $school,
        private ReleaseGate $releases,
    ) {}

    /**
     * @param  array<string, mixed>  $bundle  ParentPortalService::bundle() for this child
     * @return array<string, mixed>
     */
    public function forChild(User $student, int $schoolId, array $bundle, ?CarbonInterface $today = null): array
    {
        $today ??= Carbon::now();
        $year = $schoolId > 0 ? SiteHelper::getAcademicYear($schoolId) : null;
        $term = $year ? $this->school->currentTerm($schoolId, (int) $year->id, $today) : null;
        $termLine = $term ? trim($term->name.' '.$year->name) : ($year?->name ?? '');

        $groups = $bundle['grades']['exam_groups'] ?? [];
        $latest = $groups === [] ? null : $groups[array_key_last($groups)];

        return [
            'learner' => $this->learner($student),
            'termLine' => $termLine,
            'marksFailed' => (bool) ($bundle['errors']['marks'] ?? false),
            'latest' => $latest === null ? null : $this->sitting($student, $latest),
            'reportsThisTerm' => $term === null ? null : count(array_filter(
                $groups,
                fn (array $group) => (int) ($group['term_id'] ?? 0) === (int) $term->id,
            )),
            'notices' => $year ? $this->notices($student, $schoolId, (int) $year->id, $today) : [],
        ];
    }

    /** @return array<string, mixed> */
    private function learner(User $student): array
    {
        $name = DisplayName::title((string) ($student->displayName ?: $student->name));
        $link = $student->studentAcademicLatest?->standardLink;
        $teacher = $link?->teacher;

        return [
            'id' => (int) $student->id,
            'name' => $name,
            'initials' => DisplayName::initials($name),
            'kls' => $student->admissionNumber(),
            'stream' => $link?->StandardSection,
            'linkId' => $link ? (int) $link->id : null,
            'classTeacher' => $teacher ? DisplayName::title((string) ($teacher->displayName ?: $teacher->name)) : null,
            'active' => $student->status === 'active',
        ];
    }

    /**
     * @param  array<string, mixed>  $group
     * @return array<string, mixed>
     */
    private function sitting(User $student, array $group): array
    {
        $subjects = $group['subjects'] ?? [];

        return [
            'sitting' => (string) ($group['sitting'] ?? 'Exam'),
            'term' => (string) ($group['term'] ?? ''),
            'total' => (int) round(array_sum(array_map(fn (array $row) => (float) $row['score'], $subjects))),
            'outOf' => count($subjects) * 100,
            'subjects' => count($subjects),
            'aggregate' => $group['aggregate'] ?? null,
            'division' => $group['division'] ?? null,
            'releasedAt' => $this->releasedAt($student, $group),
        ];
    }

    /** @param  array<string, mixed>  $group */
    private function releasedAt(User $student, array $group): ?CarbonInterface
    {
        $section = $group['section_id'] ?? null;
        foreach ($this->releases->releasedSittings($student) as $sitting) {
            if ($sitting->academicTermId === ($group['term_id'] ?? null)
                && $sitting->examTypeId === ($group['exam_type_id'] ?? null)
                && ($sitting->sectionId === null || $sitting->sectionId === $section)
                && $sitting->releasedAt !== null) {
                return Carbon::instance($sitting->releasedAt);
            }
        }

        return null;
    }

    /**
     * Notices for the whole school or the child's stream, and coming events, newest first. At most four.
     *
     * @return list<array{kind: string, title: string, date: CarbonInterface}>
     */
    private function notices(User $student, int $schoolId, int $yearId, CarbonInterface $today): array
    {
        $linkId = $student->studentAcademicLatest?->standardLink_id;
        $day = $today->toDateString();

        $notices = NoticeBoard::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $yearId)
            ->where('status', 1)
            ->whereDate('publish_date', '<=', $day)
            ->whereDate('expire_date', '>=', $day)
            ->where(function ($query) use ($linkId) {
                $query->where('type', 'school');
                if ($linkId) {
                    $query->orWhere(fn ($class) => $class->where('type', 'class')->where('standardLink_id', $linkId));
                }
            })
            ->orderByDesc('publish_date')
            ->limit(4)
            ->get(['title', 'publish_date'])
            ->map(fn (NoticeBoard $row) => ['kind' => 'Notice', 'title' => (string) $row->title, 'date' => Carbon::parse($row->publish_date)]);

        $events = Events::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $yearId)
            ->where('status', 'active')
            // Marks deadlines and timetable slots are staff events, not for families.
            ->whereNull('exam_id')
            ->whereNull('timetable_slot_id')
            ->whereDate('start_date', '>=', $day)
            ->where(function ($query) use ($linkId) {
                $query->whereNull('standard_id');
                if ($linkId) {
                    $query->orWhere('standard_id', $linkId);
                }
            })
            ->orderBy('start_date')
            ->limit(4)
            ->get(['title', 'start_date'])
            ->map(fn (Events $row) => ['kind' => 'Event', 'title' => (string) $row->title, 'date' => Carbon::parse($row->start_date)]);

        return $notices->concat($events)->take(4)->values()->all();
    }
}
