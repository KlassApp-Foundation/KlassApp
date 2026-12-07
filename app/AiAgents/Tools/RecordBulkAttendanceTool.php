<?php

namespace App\AiAgents\Tools;

use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use App\AiAgents\Concerns\AuthorizesToshiAction;
use App\AiAgents\Concerns\ConfirmsBeforeWrite;
use App\AiAgents\Concerns\HasPreExecutionGuards;
use App\AiAgents\Concerns\VerifiableTool;
use App\Models\Attendance;
use App\Models\User;
use App\Services\EntityResolver;
use App\Services\ToshiActionService;
use Illuminate\Support\Facades\DB;
use App\Services\Toshi\WriteContext;

class RecordBulkAttendanceTool implements Tool, VerifiableTool
{
    use AuthorizesToshiAction;
    use ConfirmsBeforeWrite;
    use HasPreExecutionGuards;

    private array $resolvedStudents = [];
    private array $unresolvedNames = [];
    private array $rawStudents = [];

    public function description(): string
    {
        return 'Record attendance for multiple students at once. Provide a JSON array of student records, each with student name or ID, date, and status. Always use student names first — only use student_identifier when the name was ambiguous and you received an ID to disambiguate.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'students' => $schema->array()
                ->items($schema->object([
                    'student' => $schema->string()->description('Student full name'),
                    'student_identifier' => $schema->string()->optional()->description('Student ID number, admission number, or klassapp_student_id. Use ONLY when the name was ambiguous and you need to disambiguate — set disambiguation_confirmed=true when the user explicitly replied with this ID after seeing the candidate list.'),
                    'disambiguation_confirmed' => $schema->boolean()->optional()->description('Set to true ONLY when the ambiguous-match candidate list was shown to the user AND they replied with a specific ID from that list. Never set this without showing the candidates first.'),
                    'date' => $schema->string()->description('Date in Y-m-d format'),
                    'status' => $schema->string()->enum(['present', 'absent', 'late', 'excused'])->description('Attendance status'),
                ]))
                ->description('Array of student attendance records'),
        ];
    }

    // ── Guards ──

    protected function guardStudentsNotEmpty(): ?string
    {
        $students = $this->getRawStudents();
        if (empty($students)) {
            return 'needs_fallback_split';
        }
        return null;
    }

    protected function guardStudentNamesAreComplete(): ?string
    {
        $students = $this->getRawStudents();
        foreach ($students as $i => $entry) {
            $name = trim($entry['student'] ?? '');
            if (str_word_count($name) < 2 && strlen($name) > 0) {
                return "❌ \"{$name}\" doesn't look like a full name. Please provide the student's full name (e.g. \"Bob Student\").";
            }
            if (empty($name)) {
                return "❌ Student record #" . ($i + 1) . " is missing a name.";
            }
        }
        return null;
    }

    protected function guardValidStatuses(): ?string
    {
        $valid = ['present', 'absent', 'late', 'excused'];
        foreach ($this->getRawStudents() as $i => $entry) {
            $status = strtolower(trim($entry['status'] ?? 'present'));
            if (!in_array($status, $valid)) {
                return "❌ Record #" . ($i + 1) . " (" . ($entry['student'] ?? '?') . "): status must be one of: " . implode(', ', $valid) . ".";
            }
        }
        return null;
    }

    protected function guardNoDuplicateNames(): ?string
    {
        $names = [];
        foreach ($this->getRawStudents() as $entry) {
            $n = strtolower(trim($entry['student'] ?? ''));
            if (in_array($n, $names)) {
                return "❌ Duplicate student: \"{$entry['student']}\" appears more than once in the same batch.";
            }
            $names[] = $n;
        }
        return null;
    }

    private function getRawStudents(): array
    {
        return $this->rawStudents ?? [];
    }

    // ── Handle ──

    public function handle(Request $request, ?WriteContext $context = null): string
    {
        $user = auth()->user() ?? request()->user();
        $error = $this->authorizeOrMessage($user);
        if ($error) return $error;

        $this->rawStudents = $request->get('students', []);
        $schoolId = ToshiActionService::getEffectiveSchoolId($user);

        // Run guards — special case: empty students triggers fallback split
        $guardResult = $this->runGuards();
        if ($guardResult === 'needs_fallback_split') {
            return $this->fallbackSplit($request, $user, $schoolId);
        }
        if ($guardResult !== null) {
            return $guardResult;
        }

        // Resolve each student name to a model
        $this->resolvedStudents = [];
        $this->unresolvedNames = [];
        $ambiguousEntries = [];
        foreach ($this->rawStudents as $entry) {
            $identifier = trim($entry['student_identifier'] ?? '');
            if ($identifier !== '') {
                // Identifier-based resolution: strongest disambiguator
                $idResult = EntityResolver::resolveStudentByIdentifier($schoolId, $identifier);
                if ($idResult['state'] === 'resolved') {
                    $confirmed = (bool) ($entry['disambiguation_confirmed'] ?? false);
                    if (!$confirmed) {
                        $dupError = ToshiActionService::guardDuplicateName($schoolId, $idResult['model']->id, 'student');
                        if ($dupError) {
                            // Show ALL candidates with the same name, not just the resolved one
                            $allDupes = EntityResolver::resolveStudent($schoolId, $idResult['model']->name);
                            if ($allDupes['state'] === 'ambiguous') {
                                $ambiguousEntries[] = $allDupes;
                            } else {
                                // Fallback: at minimum show the one we found
                                $ambiguousEntries[] = [
                                    'candidates' => [
                                        ['id' => $idResult['model']->id, 'name' => $idResult['model']->name, 'class' => EntityResolver::classLabelForUser($schoolId, $idResult['model'])],
                                    ],
                                ];
                            }
                            $this->unresolvedNames[] = $entry['student'] ?: $identifier;
                            continue;
                        }
                    }
                    $this->resolvedStudents[] = [
                        'model' => $idResult['model'],
                        'status' => strtolower(trim($entry['status'] ?? 'present')),
                        'date' => $entry['date'] ?? now()->toDateString(),
                    ];
                } else {
                    $this->unresolvedNames[] = $entry['student'] ?: $identifier;
                }
            } else {
                $result = EntityResolver::resolveStudent($schoolId, trim($entry['student']));
                if ($result['state'] === 'resolved') {
                    $this->resolvedStudents[] = [
                        'model' => $result['model'],
                        'status' => strtolower(trim($entry['status'] ?? 'present')),
                        'date' => $entry['date'] ?? now()->toDateString(),
                    ];
                } elseif ($result['state'] === 'ambiguous') {
                    $ambiguousEntries[] = $result;
                    $this->unresolvedNames[] = $entry['student'];
                } else {
                    $this->unresolvedNames[] = $entry['student'];
                }
            }
        }

        // Handle ambiguous entries: show candidates for each
        if (!empty($ambiguousEntries)) {
            $msg = '';
            foreach ($ambiguousEntries as $ae) {
                $candidateName = $ae['candidates'][0]['name'] ?? 'unknown';
                $lines = [];
                foreach ($ae['candidates'] as $c) {
                    $classInfo = isset($c['class']) ? ", {$c['class']}" : '';
                    $lines[] = "ID {$c['id']}: {$c['name']}{$classInfo}";
                }
                $list = implode("\n", $lines);
                $msg .= "Found **" . count($ae['candidates']) . "** students matching \"{$candidateName}\":\n{$list}\n\n";
            }
            $msg .= "Please reply with the ID number to specify which one (e.g. \"124\").";
            return $msg;
        }

        if (!empty($this->unresolvedNames)) {
            $list = implode(', ', array_map(fn($n) => "\"{$n}\"", $this->unresolvedNames));
            return "❌ Could not find student(s): {$list}. Please check the spelling and try again.";
        }

        // A student already marked for that date and session (by a teacher, say) is never changed
        // silently: the card names the mark it replaces, and the card's arguments carry those marks.
        // If the marks found now differ from the ones the person saw, Toshi asks again.
        $existing = $this->existingMarks($schoolId);
        $seen = (array) $request->get('replaces', []);
        ksort($seen);

        $count = count($this->resolvedStudents);
        $previewLines = [];
        foreach ($this->resolvedStudents as $rs) {
            $previewLines[] = $rs['model']->name . ' → ' . $rs['status'];
        }
        $previewStr = implode('; ', $previewLines);
        $replacing = [];
        foreach ($this->resolvedStudents as $rs) {
            if (isset($existing[$rs['model']->id])) {
                $replacing[] = "{$rs['model']->name} is already marked {$existing[$rs['model']->id]} for {$rs['date']}; this changes it to {$rs['status']}";
            }
        }
        $replacingStr = $replacing ? "\n⚠️ " . implode(".\n⚠️ ", $replacing) . '.' : '';

        // The names as given, not the resolved models: pressing Confirm runs this method again
        // with these arguments, so they must resolve the same way.
        $args = ['students' => array_values($this->rawStudents), 'replaces' => $existing];
        $confirm = $this->confirmOrExecute('toolRecordBulkAttendance', $args,
            fn() => "Record attendance for {$count} student(s): {$previewStr}{$replacingStr}",
            $existing === $seen ? $context : null);
        if ($confirm !== null) return $confirm;

        // Second pass — write inside a transaction. The class comes from this year's enrolment,
        // and a student already marked for that date and session is updated, never given a
        // second row (attendance is one row per student, date and session).
        $academicYearId = optional(\App\Helpers\SiteHelper::getAcademicYear($schoolId))->id;
        DB::beginTransaction();
        try {
            $written = 0;
            foreach ($this->resolvedStudents as $rs) {
                $studentAcademic = \App\Models\StudentAcademic::where('school_id', $schoolId)
                    ->where('user_id', $rs['model']->id)
                    ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->first();

                $row = Attendance::where('school_id', $schoolId)
                    ->where('user_id', $rs['model']->id)
                    ->whereDate('date', $rs['date'])
                    ->where('session', 'forenoon')
                    ->first() ?? new Attendance([
                        'school_id' => $schoolId,
                        'user_id'   => $rs['model']->id,
                        'date'      => $rs['date'],
                        'session'   => 'forenoon',
                    ]);

                $row->fill([
                    'status'           => ToshiActionService::attendanceStatusValue($rs['status']),
                    'remarks'          => $rs['status'],
                    'academic_year_id' => $studentAcademic?->academic_year_id ?? $academicYearId,
                    'standardLink_id'  => $studentAcademic?->standardLink_id,
                    'recorded_by'      => $user->id,
                ])->save();
                $written++;
            }

            if ($written !== count($this->resolvedStudents)) {
                throw new \RuntimeException("Wrote {$written} rows but expected " . count($this->resolvedStudents));
            }

            DB::commit();
            return "✅ Attendance recorded for {$written} student(s).";
        } catch (\Exception $e) {
            DB::rollBack();
            return "❌ Failed to record attendance: " . $e->getMessage();
        }
    }

    /**
     * Marks already recorded for the resolved students on their dates (forenoon session) whose
     * word differs from the one asked for, keyed by student id, sorted.
     *
     * @return array<int|string, string>
     */
    private function existingMarks(int $schoolId): array
    {
        $marks = [];
        foreach ($this->resolvedStudents as $rs) {
            $row = Attendance::where('school_id', $schoolId)
                ->where('user_id', $rs['model']->id)
                ->whereDate('date', $rs['date'])
                ->where('session', 'forenoon')
                ->first();
            if ($row === null) {
                continue;
            }
            $word = $row->remarks !== null && $row->remarks !== ''
                ? (string) $row->remarks
                : ((int) $row->status === 0 ? 'absent' : 'present');
            if ($word !== $rs['status']) {
                $marks[$rs['model']->id] = $word;
            }
        }
        ksort($marks);

        return $marks;
    }

    /**
     * Fallback: if the LLM sent an empty students array, re-parse the
     * original user message for "Name, status" / "Name as status" patterns
     * and route each through the single RecordAttendanceTool.
     */
    private function fallbackSplit(Request $request, $user, int $schoolId): string
    {
        // This path isn't reachable from the LLM's structured output —
        // it's reached when the LLM sends `"students": []`. In that case,
        // return a clarifying message instead of silently dropping.
        return "❌ I couldn't identify any students in your request. Please specify students clearly — for example: \"Bob Student present, Charlie Student absent\".";
    }

    public function verify(Request $request): array
    {
        $user = auth()->user() ?? request()->user();
        $schoolId = $user->school_id;
        if (!$schoolId) {
            return ['verified' => false, 'message' => 'No school assigned for verification.'];
        }

        $students = $request->get('students', []);
        if (empty($students)) {
            return ['verified' => false, 'message' => 'No student records to verify.'];
        }

        $missing = 0;
        foreach ($students as $item) {
            $model = $item['model'] ?? null;
            if (!$model) {
                $missing++;
                continue;
            }
            $exists = Attendance::where('school_id', $schoolId)
                ->where('user_id', $model->id)
                ->whereDate('date', $item['date'] ?? now()->toDateString())
                ->exists();
            if (!$exists) {
                $missing++;
            }
        }

        return [
            'verified' => $missing === 0,
            'message' => $missing === 0
                ? 'All attendance records confirmed in database.'
                : "{$missing} attendance record(s) not found after writing.",
        ];
    }
}
