<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Academics\Exam;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolReportKindChange;
use App\Services\ReportCardCommentService;
use App\Services\Reports\ReportKindSetting;
use App\Services\StudentReportCardService;
use App\Support\ClassListOrder;
use App\Exports\CombinedMarksheetExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class ReportCardsController extends Controller
{
    /**
     * Available report-card templates: key => [label, Blade view].
     * Canonical registry lives on StudentReportCardService — keep this alias
     * so existing Blade / admin callers stay unchanged.
     */
    public const TEMPLATES = StudentReportCardService::TEMPLATES;

    /** The class screen: one class, one released sitting, positions and a PDF per student. */
    public function index(Request $request, \App\Services\ReportCards\ClassReportScreen $screen)
    {
        $schoolId = (int) Auth::user()->school_id;
        $classes = $screen->classes($schoolId);
        $requestedClassId = (int) $request->query('class');
        $class = $requestedClassId > 0 ? collect($classes)->firstWhere('id', $requestedClassId) : null;
        // No choice yet: open a class that has an exam this term. The first
        // class in the list is often a nursery class with no exam, and the
        // picker used to disappear with it.
        $class ??= $screen->firstWithCurrentTermExam($schoolId, $classes) ?? ($classes[0] ?? null);
        $sittings = $class ? $screen->sittings($schoolId, $class['id']) : [];
        $sitting = collect($sittings)->firstWhere('key', (string) $request->query('exam')) ?? ($sittings[0] ?? null);

        $streamId = (int) $request->query('stream') ?: null;
        if ($class && $streamId !== null && ! in_array($streamId, array_column($class['links'], 'id'), true)) {
            $streamId = null;
        }
        $sort = $request->query('sort') === 'name' ? 'name' : 'position';
        $data = ($class && $sitting) ? $screen->build($schoolId, $class, $sitting, $streamId, $sort) : null;

        $school = School::query()->find($schoolId);

        return view('admin.reports.cards', [
            'classes' => $classes,
            'class' => $class,
            'sittings' => $sittings,
            'sitting' => $sitting,
            'streamId' => $streamId,
            'sort' => $sort,
            'data' => $data,
            'links' => $class['links'] ?? [],
            'reportKind' => app(ReportKindSetting::class)->current($school),
            'reportKindChanges' => $this->reportKindChanges($schoolId),
        ]);
    }

    public function updateReportKind(Request $request, ReportKindSetting $setting)
    {
        $user = Auth::user();
        $school = School::query()->findOrFail((int) $user->school_id);

        $data = $request->validate([
            'report_kind' => ['required', 'string', 'in:'.implode(',', array_keys(ReportKindSetting::OPTIONS))],
        ]);

        $setting->change($school, $user, $data['report_kind']);

        return back()->with(
            'successmessage',
            'Report type saved as '.$setting->label($data['report_kind']).'. This applies from the next release. Reports already released stay as they are.'
        );
    }

    /** @return \Illuminate\Support\Collection<int, SchoolReportKindChange> */
    private function reportKindChanges(int $schoolId)
    {
        return SchoolReportKindChange::query()
            ->where('school_id', $schoolId)
            ->with('user')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    /** The earlier per-term page: report template, recent PDFs, and every class at once. */
    public function history()
    {
        $schoolId = Auth::user()->school_id;

        $terms = AcademicTerm::where('school_id', $schoolId)->orderBy('starts_on')->get();
        $selectedTerm = request('term', $terms->firstWhere('status', 'current')?->id ?? $terms->first()?->id);

        $stdLinks = StandardLink::where('school_id', $schoolId)
            ->with(['section', 'standard'])
            ->get()
            ->filter(function ($sl) use ($schoolId, $selectedTerm) {
                $termId = $selectedTerm !== null && $selectedTerm !== '' ? (int) $selectedTerm : null;
                $sl->eotExam = app(StudentReportCardService::class)->resolveExam($schoolId, $sl, $termId);

                if ($sl->eotExam) {
                    $sl->studentCount = \App\Models\Academics\Marks::where('exam_id', $sl->eotExam->id)
                        ->distinct('student_id')
                        ->count('student_id');

                    $sl->students = \App\Models\User::whereIn('id',
                        \App\Models\Academics\Marks::where('exam_id', $sl->eotExam->id)
                            ->distinct('student_id')
                            ->pluck('student_id')
                    )->orderBy('name')->get(['id', 'name']);
                }

                return $sl->eotExam !== null;
            });
        $stdLinks = ClassListOrder::sortLinks($stdLinks);

        $eotKpis = self::computeEotKpis($schoolId, $selectedTerm);

        $recentGenerations = \App\Models\ReportGeneration::where('school_id', $schoolId)
            ->latest()
            ->take(10)
            ->get();

        $readyByLink = \App\Models\ReportGeneration::where('school_id', $schoolId)
            ->where('status', 'completed')
            ->where('mode', 'merged')
            ->where('academic_term_id', $selectedTerm)
            ->whereNotNull('file_path')
            ->orderByDesc('id')
            ->get()
            ->unique('standard_link_id')
            ->keyBy('standard_link_id');
        foreach ($stdLinks as $link) {
            $link->readyPdf = $readyByLink->get($link->id);
        }

        $school = \App\Models\School::find($schoolId);
        $reportTemplate = $school->report_template ?? 'formal';
        $reportKind = app(ReportKindSetting::class)->current($school);
        $reportKindChanges = $this->reportKindChanges((int) $schoolId);

        return view('admin.reports.cards-history', compact('stdLinks', 'terms', 'selectedTerm', 'eotKpis', 'recentGenerations', 'reportTemplate', 'school', 'reportKind', 'reportKindChanges'));
    }

    public function updateTemplate(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        $request->validate([
            'report_template' => 'required|string|in:' . implode(',', array_keys(self::TEMPLATES)),
        ]);

        \App\Models\School::where('id', $schoolId)->update([
            'report_template' => $request->report_template,
        ]);

        return back()->with('successmessage', 'Report card template updated to ' . self::TEMPLATES[$request->report_template]['label'] . '.');
    }

    /**
     * Compute EOT mark KPIs for bar chart display: per class, per subject, per gender.
     *
     * @return array{perClass: array, perSubject: array, perGender: array}
     */
    /**
     * EOT KPIs for the dashboard + report-cards page.
     *
     * Reads the materialized `report_kpi_snapshots` table (rebuilt by
     * `php artisan report-kpis:rebuild`) and falls back to the original live
     * aggregate when the snapshot is missing or older than
     * config('report_kpis.stale_after_minutes') — so a stale snapshot can never
     * show wrong numbers. The aggregate itself now lives in
     * App\Services\ReportKpiSnapshotService::computeLive().
     */
    public static function computeEotKpis(int $schoolId, ?int $academicTermId = null): array
    {
        return app(\App\Services\ReportKpiSnapshotService::class)->kpis($schoolId, $academicTermId);
    }

    public function downloadClass(StandardLink $stdLink)
    {
        $this->abortUnlessOwnSchool($stdLink->school_id);

        return $this->dispatchGeneration($stdLink, 'zip');
    }

    public function downloadMerged(StandardLink $stdLink)
    {
        $actor = Auth::user();
        $redirect = route('admin.reports.cards.index', array_filter([
            'term' => request('term'),
        ]));

        return app(\App\Services\ClassReportCardDownload::class)->download($actor, $stdLink, $redirect);
    }

    public function combinedMarksheet(StandardLink $stdLink)
    {
        $schoolId = Auth::user()->school_id;

        if ($stdLink->school_id !== $schoolId) {
            abort(403);
        }

        $term = AcademicTerm::where('school_id', $schoolId)
            ->where('status', 'current')
            ->first();

        if (!$term) {
            return back()->with('failmessage', 'No current term found.');
        }

        $className = str_replace(' ', '_', $stdLink->section?->name ?? 'class');

        return Excel::download(
            new CombinedMarksheetExport($stdLink, $term),
            "combined_marksheet_{$className}.xlsx"
        );
    }

    private function dispatchGeneration(StandardLink $stdLink, string $mode)
    {
        $schoolId = Auth::user()->school_id;

        $termId = $this->requestedTermId($schoolId);
        $exam = $this->resolveExam($schoolId, $stdLink, $termId);
        if (!$exam) return $this->refuse('No exam set found for this class.');
        if (! app(StudentReportCardService::class)->hasReleasedSet($schoolId, $stdLink, $exam)) {
            return $this->refuse('No marks are released for this class and term yet. Report cards are built from released marks only.');
        }

        $learners = app(StudentReportCardService::class)->reportLearners($schoolId, $stdLink, $termId);
        if ($learners->isEmpty()) return $this->refuse('No learners in this class.');

        $className = Section::find($stdLink->section_id)->name ?? 'class';

        $generation = \App\Models\ReportGeneration::create([
            'school_id' => $schoolId,
            'standard_link_id' => $stdLink->id,
            'academic_term_id' => $exam->academic_term_id,
            'class_name' => $className,
            'mode' => $mode,
            'status' => 'pending',
            'requested_by' => Auth::id(),
        ]);

        \App\Jobs\GenerateClassReportsJob::dispatch($generation->id);

        return redirect()->route('admin.reports.cards.index', ['class' => $stdLink->section_id])
            ->with('successmessage', "Generating {$className} " . ($mode === 'merged' ? 'merged PDF' : 'zip') . ". It shows on this page when it is ready.");
    }

    public function downloadGeneration(\App\Models\ReportGeneration $generation)
    {
        if ($generation->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        if ($generation->status !== 'completed' || !$generation->file_path) {
            return back()->with('failmessage', 'This report is not ready yet.');
        }

        $path = storage_path('app/' . $generation->file_path);
        if (!file_exists($path)) {
            return back()->with('failmessage', 'Report file no longer exists.');
        }

        return response()->download($path, $generation->file_name);
    }

    public function previewStudent(StandardLink $stdLink, \App\Models\User $learner)
    {
        return $this->singleStudentResponse($stdLink, $learner, false);
    }

    public function downloadStudent(StandardLink $stdLink, \App\Models\User $learner)
    {
        return $this->singleStudentResponse($stdLink, $learner, true);
    }

    public function missingMarksPdf()
    {
        $schoolId = Auth::user()?->school_id;
        if (!$schoolId) return back()->with('failmessage', 'No school linked.');

        $academicTermId = $this->requestedTermId($schoolId)
            ?? AcademicTerm::where('school_id', $schoolId)->where('status', 'current')->value('id');

        $eotIds = Exam::where('school_id', $schoolId)
            ->where('academic_term_id', $academicTermId)
            ->whereHas('examType', fn($q) => $q->where('code', 'EOT'))
            ->pluck('id');

        $stdLinks = StandardLink::where('school_id', $schoolId)
            ->with(['section', 'standard'])
            ->whereHas('standard', fn($q) => $q->whereNot('name', 'nursery'))
            ->get();

        $missing = [];

        foreach ($stdLinks as $sl) {
            $exam = $this->resolveExam($schoolId, $sl, $academicTermId ? (int) $academicTermId : null);
            if (!$exam) continue;

            // The roster decides who is chased, not the mark rows: a learner
            // with no End-of-Term mark anywhere is the one this report is for.
            $markedEot = \Illuminate\Support\Facades\DB::table('marks')
                ->where('school_id', $schoolId)
                ->whereIn('exam_id', $eotIds)
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            $students = app(\App\Services\StudentReportCardService::class)
                ->reportLearners($schoolId, $sl, $academicTermId ? (int) $academicTermId : null)
                ->reject(fn ($student) => in_array((int) $student->id, $markedEot, true))
                ->reject(fn ($student) => preg_match('/[0-9]/', (string) $student->name) === 1)
                ->values();

            if ($students->isNotEmpty()) {
                $missing[] = [
                    'class' => $sl->section->name,
                    'standard' => $sl->standard->name,
                    'count' => $students->count(),
                    'students' => $students,
                ];
            }
        }

        $html = view('admin.reports.missing-marks', [
            'missing' => $missing,
            'school' => \App\Models\School::find($schoolId),
            'academicTermId' => $academicTermId,
        ])->render();

        $pdf = Pdf::loadHTML($html);
        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('missing_marks_report.pdf');
    }

    private function singleStudentResponse(StandardLink $stdLink, \App\Models\User $learner, bool $download)
    {
        $schoolId = Auth::user()?->school_id;
        if (! $schoolId
            || (int) $stdLink->school_id !== (int) $schoolId
            || (int) $learner->school_id !== (int) $schoolId) {
            abort(404);
        }

        try {
            $reports = app(StudentReportCardService::class);
            $termId = $this->requestedTermId($schoolId);
            $exam = $reports->resolveExam($schoolId, $stdLink, $termId);
            if (!$exam) return $this->refuse('No exam set found for this class.');
            if (! $reports->hasReleasedSet($schoolId, $stdLink, $exam)) {
                return $this->refuse('No marks are released for this class and term yet. Report cards are built from released marks only.');
            }

            $pdfContent = $reports->pdfForStudent($schoolId, $stdLink, $learner, null, $termId);

            $name = $learner->displayNameFilenameSlug('student');
            $filename = "{$name}_report_card.pdf";

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => ($download ? 'attachment' : 'inline') . "; filename=\"{$filename}\"",
            ]);
        } catch (\Throwable $e) {
            \Log::error('singleStudentResponse failed', [
                'stdLink' => $stdLink->id,
                'learner' => $learner->id,
                'schoolId' => Auth::user()?->school_id,
                'error' => $e->getMessage(),
            ]);
            return $this->refuse('Failed to generate report. Please try again.');
        }
    }

    /**
     * A refused report-card request goes to the Report cards page, never back(). A URL opened directly
     * has no previous page, so back() would send the request to itself and loop.
     */
    private function refuse(string $message)
    {
        return redirect()->route('admin.reports.cards.index', array_filter(['term' => request('term')]))
            ->with('failmessage', $message);
    }

    private function resolveExam(int $schoolId, StandardLink $stdLink, ?int $academicTermId = null): ?Exam
    {
        return app(StudentReportCardService::class)->resolveExam($schoolId, $stdLink, $academicTermId);
    }

    /**
     * Another school's class or learner is the same response as a missing id.
     */
    private function abortUnlessOwnSchool(int|string|null $ownerSchoolId): void
    {
        if ((int) $ownerSchoolId !== (int) Auth::user()?->school_id) {
            abort(404);
        }
    }

    /**
     * Term from the report-card page. A term that is not this school's is ignored.
     */
    private function requestedTermId(int $schoolId): ?int
    {
        $raw = request('term');
        if ($raw === null || $raw === '') {
            return null;
        }
        $id = (int) $raw;
        if ($id <= 0) {
            return null;
        }
        $belongs = AcademicTerm::query()->where('school_id', $schoolId)->whereKey($id)->exists();

        return $belongs ? $id : null;
    }

    /**
     * Backward-compatible entry point for jobs/commands. Real implementation:
     * StudentReportCardService::generatePdf().
     */
    public static function generatePdf(int $sid, Exam $exam, StandardLink $stdLink, int $schoolId, $helper, ReportCardCommentService $svc, int $totalLearners, int $myPos = 0, ?string $templateKey = null, bool $sample = false, bool $printBlackAndWhite = false, ?array $onlyExamTypeIds = null): string
    {
        return app(StudentReportCardService::class)->generatePdf(
            $sid,
            $exam,
            $stdLink,
            $schoolId,
            $helper,
            $svc,
            $totalLearners,
            $myPos,
            $templateKey,
            $sample,
            $printBlackAndWhite,
            $onlyExamTypeIds,
        );
    }

    public function previewTemplate(Request $request, string $template)
    {
        abort_unless(isset(self::TEMPLATES[$template]), 404);

        $schoolId = Auth::user()->school_id;
        $reports = app(StudentReportCardService::class);

        $currentTermId = AcademicTerm::where('school_id', $schoolId)
            ->where('status', 'current')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->value('id');
        $exam = Exam::where('school_id', $schoolId)
            ->when($currentTermId, fn ($q) => $q->where('academic_term_id', $currentTermId))
            ->whereHas('examType', fn ($q) => $q->where('contributes_to_report_total', 1))
            ->orderBy('id')
            ->first();

        if (!$exam) {
            return back()->with('failmessage', 'No exams with report-total marks yet — nothing to preview.');
        }

        $stdLink = StandardLink::where('section_id', $exam->section_id)->where('standard_id', $exam->standard_id)->first();

        $learner = \App\Models\User::where('usergroup_id', 6)
            ->whereHas('marks', fn ($q) => $q->where('exam_id', $exam->id))
            ->first();

        if (!$stdLink || !$learner) {
            return back()->with('failmessage', 'No students with marks for this term — nothing to preview.');
        }

        $helper = app(\App\Services\StudentReportHelperService::class);
        $svc = app(ReportCardCommentService::class);
        $totalLearners = $reports->classSize($schoolId, $stdLink, (int) $exam->academic_year_id);
        $positionMap = $reports->computePositionMap($exam, $schoolId);
        $myPos = $positionMap[$learner->id] ?? 0;

        $pdf = $reports->generatePdf(
            $learner->id,
            $exam,
            $stdLink,
            $schoolId,
            $helper,
            $svc,
            $totalLearners,
            $myPos,
            $template,
            $request->boolean('sample') && $template === 'progressive',
            $request->boolean('bw') && $template === 'progressive',
        );

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="preview-' . $template . '.pdf"');
    }
}
