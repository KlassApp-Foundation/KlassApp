<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamType;
use App\Models\Academics\SchoolGradingSystem;
use App\Models\Attendance;
use App\Models\FeePayment;
use App\Models\FeesCategories;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use Database\Seeders\Concerns\SeedsRichDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo Junior School — the single canonical demo school.
 *
 * Run on purpose only:
 *     php artisan db:seed --class=DemoJuniorSchoolSeeder
 *
 * - This is a SEEDER, not a migration, and it is referenced by no other
 *   seeder: it never runs automatically on any environment, and it must
 *   never be wired into deploy commands.
 * - The school is marked is_demo, so DemoSchoolCommsGuard blocks every
 *   outbound WhatsApp, SMS, email and push for it and for its users.
 * - Screenshot capture scripts target this school (slug: demo-junior-school).
 *
 * Data: nursery + primary classes with streams on the upper primary, learners,
 * staff (head teacher, teachers, bursar, librarian, receptionist), fee
 * categories and payments (paid, instalment and owing mixes), ten school days
 * of attendance, and end-of-term exams with marks for every primary class.
 */
class DemoJuniorSchoolSeeder extends Seeder
{
    use SeedsRichDemoData;

    public const DOMAIN = 'junior.demo.klassapp.test';

    /**
     * The one school-admin login. Recognised by role and school, not by the
     * old demo-domain address. The password is never stored in this class.
     */
    public const ADMIN_EMAIL = 'demojunior@klassapp.xyz';

    /**
     * Neutral label for the one school admin. Refresh writes this back so a
     * later sign-in cannot leave another person's name on the account.
     */
    public const ADMIN_NAME = 'Demo Admin';

    /** A1: ages by class for seeded dates of birth. */
    public const AGE_BY_CLASS = [
        'Baby Class' => 3, 'Middle Class' => 4, 'Top Class' => 5,
        'P.1' => 6, 'P.2' => 7, 'P.3' => 8, 'P.4' => 9,
        'P.5' => 10, 'P.6' => 11, 'P.7' => 12,
    ];

    /**
     * Set only by demo:provision / demo:reset. Null keeps the staging
     * Demo Junior identity. Never includes a password.
     *
     * @var array<string, mixed>|null
     */
    public static ?array $provision = null;

    /**
     * Students per class. Null keeps the staging plan below. A provisioned
     * school stores its plan in $provision['student_plan'] (and so in its
     * manifest), so demo:reset and demo:refresh reseed the same roster.
     *
     * @var array<string, int>|null
     */
    public static ?array $studentPlan = null;

    /**
     * The live demo roster: 70 students with marks (10 in each of P.1 to
     * P.7) plus 6 nursery pupils, so about 50 attendees each get their own
     * BIND code. demo:provision uses it.
     */
    public const LIVE_DEMO_PLAN = [
        'Baby Class' => 2, 'Middle Class' => 2, 'Top Class' => 2,
        'P.1' => 10, 'P.2' => 10, 'P.3' => 10, 'P.4' => 10,
        'P.5' => 10, 'P.6' => 10, 'P.7' => 10,
    ];

    private School $school;

    private AcademicYear $year;

    private ?User $bursar = null;

    /** @var array<string, Section> */
    private array $sections = [];

    /** @var array<string, StandardLink> */
    private array $links = [];

    /** @var array<string, User> */
    private array $staff = [];

    /** @var array<int, array{grade:string,points:int,min_score:int,max_score:int,remark:string}> */
    private array $primaryGrades = [
        ['grade' => 'D1', 'points' => 1, 'min_score' => 95, 'max_score' => 100, 'remark' => 'Excellent'],
        ['grade' => 'D2', 'points' => 2, 'min_score' => 90, 'max_score' => 94, 'remark' => 'Very Good'],
        ['grade' => 'C3', 'points' => 3, 'min_score' => 75, 'max_score' => 89, 'remark' => 'Good'],
        ['grade' => 'C4', 'points' => 4, 'min_score' => 65, 'max_score' => 74, 'remark' => 'Fair'],
        ['grade' => 'C5', 'points' => 5, 'min_score' => 60, 'max_score' => 64, 'remark' => 'Needs Effort'],
        ['grade' => 'C6', 'points' => 6, 'min_score' => 50, 'max_score' => 59, 'remark' => 'Weak'],
        ['grade' => 'P7', 'points' => 7, 'min_score' => 45, 'max_score' => 49, 'remark' => 'Poor'],
        ['grade' => 'P8', 'points' => 8, 'min_score' => 40, 'max_score' => 44, 'remark' => 'Very Poor'],
        ['grade' => 'F9', 'points' => 9, 'min_score' => 0, 'max_score' => 39, 'remark' => 'Fail'],
    ];

    /**
     * Passwords are per-account: a NEW account gets its own unique random
     * password (never echoed, never read from the environment); an EXISTING
     * account keeps its password (reruns must never overwrite it).
     */
    private function freshPassword(): string
    {
        return Str::random(32);
    }

    public function run(): void
    {
        $this->command?->info('Demo Junior School — manual seed (never automatic; is_demo comms guard applies).');

        $this->seedSchool();
        $this->seedStaff();
        $this->seedClassesAndSubjects();
        $this->seedStudents();
        $this->seedFees();
        $this->seedAttendance();
        $this->seedExamsAndMarks();
        $this->seedRichDemoData();
        $this->rememberProvision();

        $this->command?->info('Demo Junior School seeded.');
        $this->command?->line('School: ' . $this->school->name . ' (slug ' . $this->school->slug . ', is_demo=1)');
        $this->command?->line('Admin: ' . $this->adminEmail() . ' | Head teacher: headteacher@' . $this->richDomain());
        $this->command?->line('Teacher: teacher1@' . $this->richDomain() . ' | Bursar: bursar@' . $this->richDomain());
        $this->command?->line('Passwords: unique random per account (set at account creation only, never echoed).');
    }

    // ──────────────────────────────────────────────────────────────── school

    private function seedSchool(): void
    {
        // Key on email: SchoolObserver::created() overwrites slug with Str::slug(name).
        $school = School::firstOrCreate(
            ['email' => $this->schoolEmail()],
            [
                'name' => $this->schoolName(),
                'slug' => \Illuminate\Support\Str::slug($this->schoolName()),
                'phone' => '077' . random_int(1000000, 9999999),
                'registration_country' => 'Uganda',
                'curriculum' => 'UNEB',
                'status' => 1,
            ]
        );

        $school->forceFill([
            'name' => $this->schoolName(),
            'registration_country' => 'Uganda',
            'curriculum' => 'UNEB',
            'school_category' => 'primary_nursery',
            'status' => 1,
            'is_demo' => 1,
            'is_test' => $this->provisioned() ? 0 : 1,
            'toshi_enabled' => 0,
            'toshi_mode' => \App\Enums\ToshiMode::configuredDefault(),
        ])->save();

        $this->school = $school->refresh();

        $this->year = AcademicYear::firstOrCreate(
            ['school_id' => $this->school->id, 'name' => '2026'],
            [
                'description' => 'Demo Junior School academic year',
                'start_date' => '2026-02-02',
                'end_date' => '2026-12-04',
                'status' => 1,
            ]
        );

        foreach ($this->termRows() as $term) {
            AcademicTerm::updateOrCreate(
                ['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => $term['name']],
                ['starts_on' => $term['starts_on'], 'ends_on' => $term['ends_on'], 'status' => $term['status']]
            );
        }
    }

    // ──────────────────────────────────────────────────────────────── staff

    private function seedStaff(): void
    {
        $this->staff['admin'] = $this->schoolAdmin($this->adminName());
        $this->staff['head'] = $this->user('headteacher', 'Sarah Nabukenya', 4);
        $this->bursar = $this->user('bursar', 'Robert Ssekandi', 11);
        $this->staff['librarian'] = $this->user('library', 'Alice Kirabo', 8);
        $this->staff['reception'] = $this->user('reception', 'Brian Tumusiime', 10);

        $teachers = [
            'Grace Nabirye', 'Peter Okello', 'Rita Auma', 'Samuel Kigozi',
            'Joan Achen', 'Moses Ssentamu', 'Esther Nansubuga', 'Isaac Tumwine',
            'Diana Kembabazi', 'Paul Musoke',
        ];
        foreach ($teachers as $i => $name) {
            $teacher = $this->user('teacher' . ($i + 1), $name, 5);
            $teacher->forceFill([
                'mobile_no' => $this->richFictionalPhone('teacher' . ($i + 1) . '@' . $this->richDomain()),
            ])->save();
            $this->staff['teacher' . ($i + 1)] = $teacher;
        }

        // Best effort: the head teacher also carries the principal designation.
        try {
            $profile = new \App\Models\TeacherProfile;
            $table = $profile->getTable();
            if (! \DB::table($table)->where('user_id', $this->staff['head']->id)->exists()) {
                \DB::table($table)->insert([
                    'user_id' => $this->staff['head']->id,
                    'school_id' => $this->school->id,
                    'academic_year_id' => $this->year->id,
                    'designation' => 'principal',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::info('demo-junior seed: principal profile skipped: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────── classes and subjects

    private function seedClassesAndSubjects(): void
    {
        $nursery = Standard::firstOrCreate(
            ['school_id' => $this->school->id, 'name' => 'nursery'],
            ['order' => 1, 'status' => 1]
        );
        $primary = Standard::firstOrCreate(
            ['school_id' => $this->school->id, 'name' => 'primary'],
            ['order' => 2, 'status' => 1]
        );
        $teacherIds = [];
        foreach (array_keys($this->staff) as $key) {
            if (str_starts_with($key, 'teacher')) {
                $teacherIds[] = $this->staff[$key]->id;
            }
        }

        $classes = [
            ['name' => 'Baby Class', 'level' => 'nursery', 'streams' => [null]],
            ['name' => 'Middle Class', 'level' => 'nursery', 'streams' => [null]],
            ['name' => 'Top Class', 'level' => 'nursery', 'streams' => [null]],
            ['name' => 'P.1', 'level' => 'primary', 'streams' => [null]],
            ['name' => 'P.2', 'level' => 'primary', 'streams' => [null]],
            ['name' => 'P.3', 'level' => 'primary', 'streams' => [null]],
            ['name' => 'P.4', 'level' => 'primary', 'streams' => [null]],
            ['name' => 'P.5', 'level' => 'primary', 'streams' => ['A', 'B']],
            ['name' => 'P.6', 'level' => 'primary', 'streams' => ['A', 'B']],
            ['name' => 'P.7', 'level' => 'primary', 'streams' => ['A', 'B']],
        ];

        $teacherIndex = 0;

        foreach ($classes as $class) {
            $standard = match ($class['level']) {
                'nursery' => $nursery,
                default => $primary,
            };

            $section = Section::firstOrCreate(
                ['school_id' => $this->school->id, 'name' => $class['name']],
                ['status' => 1]
            );

            $classTeacher = $teacherIds[$teacherIndex % count($teacherIds)];
            $teacherIndex++;
            $section->forceFill(['class_teacher_id' => $classTeacher, 'status' => 1])->save();
            $this->sections[$class['name']] = $section;

            foreach ($class['streams'] as $stream) {
                $key = $class['name'] . ($stream ? ' ' . $stream : '');
                $link = StandardLink::firstOrCreate(
                    [
                        'school_id' => $this->school->id,
                        'academic_year_id' => $this->year->id,
                        'section_id' => $section->id,
                        'stream' => $stream,
                    ],
                    [
                        'standard_id' => $standard->id,
                        'class_teacher_id' => $classTeacher,
                        'status' => 1,
                    ]
                );
                $link->forceFill([
                    'standard_id' => $standard->id,
                    'class_teacher_id' => $classTeacher,
                    'status' => 1,
                ])->save();
                $this->links[$key] = $link;
            }

            $subjectNames = match ($class['level']) {
                'nursery' => ['Language' => 'LANG', 'Numbers' => 'NUM', 'Reading' => 'READ'],
                default => ['Mathematics' => 'MTC', 'English' => 'ENG', 'Science' => 'SCI', 'Social Studies' => 'SST'],
            };

            foreach ($subjectNames as $name => $code) {
                $subject = Subject::firstOrCreate(
                    [
                        'school_id' => $this->school->id,
                        'academic_year_id' => $this->year->id,
                        'section_id' => $section->id,
                        'name' => $name,
                    ],
                    [
                        'standard_id' => $standard->id,
                        'code' => $code,
                        'type' => 'core',
                        'status' => 1,
                    ]
                );

                $subjectTeacher = $teacherIds[($teacherIndex + array_search($code, array_values($subjectNames), true)) % count($teacherIds)];

                foreach ($class['streams'] as $stream) {
                    $link = $this->links[$class['name'] . ($stream ? ' ' . $stream : '')];
                    Teacherlink::firstOrCreate(
                        [
                            'school_id' => $this->school->id,
                            'academic_year_id' => $this->year->id,
                            'standardLink_id' => $link->id,
                            'subject_id' => $subject->id,
                        ],
                        ['teacher_id' => $subjectTeacher]
                    );
                }
            }
        }
    }

    // ─────────────────────────────────────────────────────────────── students

    private function seedStudents(): void
    {
        $plan = self::$provision['student_plan'] ?? self::$studentPlan ?? [
            'Baby Class' => 4, 'Middle Class' => 4, 'Top Class' => 4,
            'P.1' => 6, 'P.2' => 6, 'P.3' => 6, 'P.4' => 6,
            'P.5' => 10, 'P.6' => 10, 'P.7' => 10,
        ];
        $names = \App\Support\DemoRosterNames::names(array_sum($plan));

        $n = 0;
        $classIndex = 0;
        foreach ($plan as $className => $count) {
            $linkKeys = array_values(array_filter(array_keys($this->links), fn ($k) => $k === $className || str_starts_with($k, $className . ' ')));

            for ($i = 0; $i < $count; $i++) {
                $n++;
                $student = $this->user('student' . $n, $names[$n - 1], 6);

                // A1: every student carries a date of birth and a gender.
                // The mix changes by class; paired fractions keep the school near 50/50.
                $age = self::AGE_BY_CLASS[$className] ?? 10;
                \App\Models\Userprofile::where('user_id', $student->id)->update([
                    'date_of_birth' => \Illuminate\Support\Carbon::create(2026 - $age, (($n * 5) % 12) + 1, (($n * 7) % 27) + 1)->toDateString(),
                    'gender' => $this->demoStudentGender($classIndex, $i, $count),
                ]);

                $klsNumber = \App\Services\StudentIdGeneratorService::ensureForStudent($student);

                $link = $this->links[$linkKeys[$i % count($linkKeys)]];

                $academic = StudentAcademic::updateOrCreate(
                    [
                        'school_id' => $this->school->id,
                        'academic_year_id' => $this->year->id,
                        'user_id' => $student->id,
                    ],
                    [
                        'standardLink_id' => $link->id,
                        'klassapp_student_id' => $klsNumber,
                        'academic_status' => 'pass',
                        'lin' => $n % 3 === 0 ? $this->learnerLin($n) : null,
                    ]
                );
                unset($academic);
            }
            $classIndex++;
        }

        // Keep no_of_students in step for any link a capture script may show.
        foreach ($this->links as $link) {
            $link->forceFill([
                'no_of_students' => StudentAcademic::where('school_id', $this->school->id)
                    ->where('standardLink_id', $link->id)
                    ->count(),
            ])->save();
        }
    }

    // ─ fees

    private function seedFees(): void
    {
        $termOne = AcademicTerm::where('school_id', $this->school->id)
            ->where('name', 'Term I')
            ->first();

        $nursery = Standard::where('school_id', $this->school->id)->where('name', 'nursery')->first();
        $primary = Standard::where('school_id', $this->school->id)->where('name', 'primary')->first();

        $definitions = array_values(array_filter([
            $nursery ? ['standard' => $nursery, 'name' => 'Tuition', 'amount' => 450000, 'type' => 'tuition'] : null,
            $nursery ? ['standard' => $nursery, 'name' => 'Lunch', 'amount' => 90000, 'type' => 'lunch'] : null,
            $primary ? ['standard' => $primary, 'name' => 'Tuition', 'amount' => 620000, 'type' => 'tuition'] : null,
            $primary ? ['standard' => $primary, 'name' => 'Lunch', 'amount' => 110000, 'type' => 'lunch'] : null,
            $primary ? ['standard' => $primary, 'name' => 'Transport', 'amount' => 150000, 'type' => 'transport'] : null,
        ]));

        $categories = [];
        foreach ($definitions as $def) {
            $categories[$def['name'] . ':' . $def['standard']->id] = FeesCategories::firstOrCreate(
                [
                    'school_id' => $this->school->id,
                    'standard_id' => $def['standard']->id,
                    'name' => $def['name'],
                ],
                [
                    // Demo fees are the school's standard charge for every term,
                    // so they are deliberately not tied to Term I. A term-tied
                    // row is excluded from Term III balances and report cards.
                    'academic_term_id' => null,
                    'amount' => $def['amount'],
                    'due_date' => '2026-04-30',
                    'fee_type' => $def['type'],
                ]
            )->refresh();
        }

        // Rebuild this school's payments on every seed and on demo:refresh.
        // Skipping learners who already had a row left staging on the dates
        // from the first seed, most of them before Term III opened.
        FeePayment::where('school_id', $this->school->id)->delete();

        $students = StudentAcademic::where('school_id', $this->school->id)
            ->with('user')
            ->get();

        $index = 0;
        foreach ($students as $academic) {
            if (! $academic->user) {
                continue;
            }
            $index++;

            $link = $this->links[array_search($academic->standardLink_id, array_map(fn ($l) => $l->id, $this->links), true)] ?? null;
            $standardName = null;
            if ($link) {
                $standardName = Standard::where('id', $link->standard_id)->value('name');
            }
            if (! $standardName) {
                continue;
            }
            $standardId = $link->standard_id;
            $billed = array_values(array_filter(
                $categories,
                fn (FeesCategories $category) => (int) $category->standard_id === (int) $standardId
            ));
            if ($billed === []) {
                continue;
            }

            // 6 of 10 pay every fee in full, 2 of 10 pay half (a balance remains),
            // 2 of 10 have paid nothing. About 70% of the term bill, inside the
            // current term window so the dashboard tile and the fee chart agree.
            $roll = $index % 10;
            $paidOn = $this->paidOnInsideCurrentTerm();

            if ($roll <= 5) {
                foreach ($billed as $offset => $category) {
                    $this->payment($academic->user_id, $category, $category->amount, $paidOn($offset), 'mobile_money');
                }
            } elseif ($roll <= 7) {
                foreach ($billed as $offset => $category) {
                    $half = (int) round(((float) $category->amount) / 2);
                    $this->payment($academic->user_id, $category, $half, $paidOn($offset + 2), 'cash', 'PART-'.$index.'-'.$offset);
                }
            }
        }

        $this->command?->info('Fees seeded: ' . FeePayment::where('school_id', $this->school->id)->count() . ' payments total.');
    }

    /**
     * @return callable(int): string
     */
    private function paidOnInsideCurrentTerm(): callable
    {
        $term = AcademicTerm::where('school_id', $this->school->id)->where('status', 'current')->first();
        $start = $term ? \Carbon\Carbon::parse($term->starts_on)->startOfDay() : now()->subDays(20)->startOfDay();
        $latest = now()->startOfDay();
        if ($term && $term->ends_on) {
            $end = \Carbon\Carbon::parse($term->ends_on)->startOfDay();
            if ($end->lt($latest)) {
                $latest = $end;
            }
        }
        if ($latest->lt($start)) {
            $latest = $start->copy();
        }
        $span = max(1, $start->diffInDays($latest));

        return function (int $slot) use ($start, $span): string {
            $day = (int) round((($slot % 5) / 4) * $span);

            return $start->copy()->addDays(min($day, $span))->toDateString();
        };
    }

    private function payment(int $studentId, FeesCategories $category, float|int $amount, string $paidOn, string $method, ?string $reference = null): void
    {
        FeePayment::create([
            'school_id' => $this->school->id,
            'fee_category_id' => $category->id,
            'user_id' => $studentId,
            'amount' => $amount,
            'paid_on' => $paidOn,
            'payment_method' => $method,
            'reference' => $reference,
            'recorded_by' => $this->bursar->id,
            'status' => 'paid',
        ]);
    }

    // ───────────────────────────────────────────────────────────── attendance

    private function seedAttendance(): void
    {
        $alreadyRecorded = Attendance::where('school_id', $this->school->id)->distinct()->pluck('user_id')->all();

        $students = StudentAcademic::where('school_id', $this->school->id)->get(['user_id', 'standardLink_id']);
        $studentsByLink = [];
        foreach ($students as $s) {
            $studentsByLink[$s->standardLink_id][] = $s->user_id;
        }

        $classTeachers = [];
        foreach ($this->links as $link) {
            $classTeachers[$link->id] = $link->class_teacher_id;
        }

        $days = [];
        $cursor = now()->copy();
        while (count($days) < 40) { // 8 school weeks — the dashboard attendance trend charts the last 8 weeks
            if (! $cursor->isWeekend()) {
                $days[] = $cursor->toDateString();
            }
            $cursor->subDay();
        }

        $count = 0;
        foreach ($studentsByLink as $linkId => $userIds) {
            foreach ($days as $day) {
                foreach (['forenoon', 'afternoon'] as $session) {
                    foreach ($userIds as $userId) {
                        if (in_array($userId, $alreadyRecorded, true)) {
                            continue;
                        }
                        $absent = (crc32($userId . '|' . $day . '|' . $session) % 100) < 4;
                        Attendance::create([
                            'school_id' => $this->school->id,
                            'academic_year_id' => $this->year->id,
                            'standardLink_id' => $linkId,
                            'user_id' => $userId,
                            'date' => $day,
                            'session' => $session,
                            'status' => ! $absent,
                            'reason_id' => null,
                            'remarks' => '',
                            'recorded_by' => $classTeachers[$linkId] ?? $this->staff['teacher1']->id,
                        ]);
                        $count++;
                    }
                }
            }
        }

        $this->command?->info('Attendance seeded: ' . $count . ' new rows over ' . count($days) . ' school days.');
    }

    // ────────────────────────────────────────────────────────── exams & marks

    private function seedExamsAndMarks(): void
    {
        $eot = ExamType::firstOrCreate(['code' => 'EOT'], [
            'name' => 'End of Term Examination',
            'contributes_to_report_total' => true,
        ]);
        $bot = ExamType::firstOrCreate(['code' => 'BOT'], [
            'name' => 'Beginning of Term Examination',
            'contributes_to_report_total' => false,
        ]);

        $termTwo = AcademicTerm::where('school_id', $this->school->id)->where('name', 'Term II')->first();

        // Grading scale for the primary and o-level standards (same shape
        // AcademicSetupService writes).
        foreach (['primary'] as $standardName) {
            $standard = Standard::where('school_id', $this->school->id)->where('name', $standardName)->first();
            if (! $standard) {
                continue;
            }
            foreach ($this->primaryGrades as $grade) {
                SchoolGradingSystem::updateOrCreate(
                    ['school_id' => $this->school->id, 'standard_id' => $standard->id, 'grade' => $grade['grade']],
                    [
                        'points' => $grade['points'],
                        'min_score' => $grade['min_score'],
                        'max_score' => $grade['max_score'],
                        'remark' => $grade['remark'],
                    ]
                );
            }
        }

        $subjects = Subject::where('school_id', $this->school->id)->get();
        $teacherBySubject = Teacherlink::where('school_id', $this->school->id)
            ->pluck('teacher_id', 'subject_id');

        $marksCount = 0;

        $sectionNameById = [];
        foreach ($this->sections as $name => $section) {
            $sectionNameById[$section->id] = $name;
        }

        foreach ($subjects as $subject) {
            $sectionName = $sectionNameById[$subject->section_id] ?? null;

            // Only primary classes carry marks (nursery reporting is narrative).
            if (! $sectionName || str_contains($sectionName, 'Class')) {
                continue;
            }

            // Per class+subject idempotency: a newly added class seeds its own
            // exams and marks without touching existing ones.
            if (Exam::where('school_id', $this->school->id)
                ->where('section_id', $subject->section_id)
                ->where('subject_id', $subject->id)
                ->exists()) {
                continue;
            }

            $exam = Exam::create([
                'standard_id' => $subject->standard_id,
                'school_id' => $this->school->id,
                'section_id' => $subject->section_id,
                'academic_year_id' => $this->year->id,
                'academic_term_id' => $termTwo?->id ?? AcademicTerm::where('school_id', $this->school->id)->value('id'),
                'subject_id' => $subject->id,
                'teacher_id' => $teacherBySubject[$subject->id] ?? $this->staff['teacher1']->id,
                'exam_type_id' => $eot->id,
                'status' => 'done',
                'scheduled_at' => '2026-08-17 09:00:00',
                'default_deadline' => '2026-08-24 17:00:00',
            ]);

            $linkIds = [];
            foreach ($this->links as $link) {
                if ($link->section_id === $subject->section_id) {
                    $linkIds[] = $link->id;
                }
            }

            $studentIds = StudentAcademic::where('school_id', $this->school->id)
                ->whereIn('standardLink_id', $linkIds)
                ->pluck('user_id');

            foreach ($studentIds as $studentId) {
                $score = 45 + (crc32($studentId . '|' . $subject->id . '|demo') % 54); // 45..98
                $grade = $this->gradeFor((int) $score);

                \DB::table('marks')->insert([
                    'student_id' => $studentId,
                    'teacher_id' => $exam->teacher_id,
                    'school_id' => $this->school->id,
                    'subject_id' => $subject->id,
                    'exam_id' => $exam->id,
                    'section_id' => $subject->section_id,
                    'remark_id' => null,
                    'marks' => $score,
                    'grade' => $grade,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $marksCount++;
            }
        }

        $this->command?->info('Exams + marks seeded: ' . $marksCount . ' mark rows across classes.');
    }

    /**
     * Put the live demo exam of an existing demo school back to its seeded,
     * unreleased baseline (status and marks) without reseeding anything
     * else. Used by demo:nightly-reset. Refuses a school that is not is_demo.
     */
    public function restoreFollowAlongExam(School $school): void
    {
        if ((int) $school->is_demo !== 1) {
            throw new \RuntimeException('Refusing: not a demo school.');
        }
        $this->school = $school;
        $this->year = AcademicYear::where('school_id', $school->id)->where('status', 1)->orderByDesc('id')->firstOrFail();
        $this->richEnsureFollowAlongExam();
    }

    private function gradeFor(int $score): string
    {
        foreach ($this->primaryGrades as $grade) {
            if ($score >= $grade['min_score'] && $score <= $grade['max_score']) {
                return $grade['grade'];
            }
        }

        return 'F9';
    }

    /**
     * Rich-data shape for this school (see SeedsRichDemoData::richConfig).
     */
    protected function richConfig(): array
    {
        return [
            'parents' => [
                ['name' => 'Josephine Balaba'],
                ['name' => 'Charles Wambi'],
                ['name' => 'Miriam Ochieng'],
                ['name' => 'David Lubega'],
                ['name' => 'Prossy Nakato'],
                ['name' => 'Emmanuel Tusiime'],
                ['name' => 'Gertrude Namalele'],
                ['name' => 'Fredrick Wasswa'],
                ['name' => 'Angella Kirabo'],
                ['name' => 'Ronald Ssebunya'],
                ['name' => 'Beatrice Anyango'],
                ['name' => 'Julius Kagwa'],
                ['name' => 'Peninah Nabukenya'],
                ['name' => 'George William Ssempala'],
                ['name' => 'Sarah Nalwoga'],
                ['name' => 'Tom Kyaligonza'],
                ['name' => 'Rose Nakimuli'],
                ['name' => 'Duncan Mwesigwa'],
                ['name' => 'Jane Frances Akello'],
                ['name' => 'Vincent Ocen'],
                ['name' => 'Grace Namutebi'],
                ['name' => 'Herbert Byamukama'],
                ['name' => 'Priscilla Ayo'],
                ['name' => 'Martin Ssemakula'],
                ['name' => 'Betty Anyeko'],
                ['name' => 'Lawrence Kigundu'],
                ['name' => 'Ruth Nakanjako'],
                ['name' => 'Simon Peter Opio'],
                ['name' => 'Esther Kyomuhendo'],
                ['name' => 'Andrew Lukyamuzi'],
                ['name' => 'Milly Nassiwa'],
                ['name' => 'Robert Wamala'],
                ['name' => 'Agnes Nabwire'],
                ['name' => 'Charles Lwanga Muwanga'],
                ['name' => 'Doreen Amuge'],
                ['name' => 'Fredrick Ssebaggala'],
                ['name' => 'Margaret Atim'],
                ['name' => 'Joseph Kizito'],
                ['name' => 'Susan Nambooze'],
                ['name' => 'Elias Katumba'],
            ],
            'admissions' => [
                ['standard' => 'primary', 'section' => 'P.1', 'name' => 'Shafik Nsubuga', 'age' => 6, 'gender' => 'male', 'district' => 'Wakiso', 'village' => 'Kyanja', 'last_school' => 'Kyanja Community Primary', 'last_class' => 'Top Class', 'father' => 'Musa Nsubuga', 'father_job' => 'Boda rider', 'mother' => 'Zaituni Nsubuga', 'mother_job' => 'Market vendor'],
                ['standard' => 'primary', 'section' => 'P.4', 'name' => 'Aisha Namatovu', 'age' => 9, 'gender' => 'female', 'district' => 'Mukono', 'village' => 'Namatovu Zone', 'last_school' => 'Bright Stars Primary', 'last_class' => 'P.3', 'father' => 'Yusuf Namatovu', 'father_job' => 'Carpenter', 'mother' => 'Sofia Namatovu', 'mother_job' => 'Tailor'],
            ],
            'exam_section_names' => ['P.1', 'P.2', 'P.3', 'P.4', 'P.5', 'P.6', 'P.7'],
            'follow_along_subjects' => ['Mathematics', 'Science', 'English', 'Social Studies'],
            'skip_second' => ['section' => 'P.6', 'stream' => 'A'],
            'fallback_open' => ['section' => 'P.7', 'subject' => 'Mathematics'],
        ];
    }

    // ───────────────────────────────────────────────────────────────── users

    protected function richDomain(): string
    {
        return self::$provision['domain'] ?? self::DOMAIN;
    }

    protected function richCityName(): string
    {
        return self::$provision['city'] ?? 'Kampala';
    }

    /**
     * About 60 percent of parents are flagged opted-in. Nothing is sent.
     *
     * @param  array<int, int>  $parentIds
     */
    protected function richMarkParentOptIn(array $parentIds): void
    {
        if (! $this->provisioned()) {
            // Staging Demo Junior: the same 60 percent flag as every demo seeder.
            $this->richFlagParentsOptedIn($parentIds);

            return;
        }

        $keep = (int) floor(count($parentIds) * 0.6);
        foreach (array_values($parentIds) as $i => $id) {
            \App\Models\WhatsAppUser::updateOrCreate(
                ['user_id' => $id],
                [
                    'phone' => '+1555000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'school_id' => $this->school->id,
                    'opted_in' => $i < $keep,
                ]
            );
        }
    }

    private function provisioned(): bool
    {
        return is_array(self::$provision);
    }

    /**
     * student_academics.lin is unique across every school. Demo Junior keeps
     * UG-JUN-LIN-####. A provisioned school (Sunset PS, and any later one)
     * gets its own school id in the number, and only writes its own rows.
     */
    private function learnerLin(int $n): string
    {
        $suffix = str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        if (! $this->provisioned()) {
            return 'UG-JUN-LIN-'.$suffix;
        }

        return 'UG-SCH'.$this->school->id.'-LIN-'.$suffix;
    }

    private function schoolName(): string
    {
        return self::$provision['name'] ?? 'Demo Junior School';
    }

    private function schoolEmail(): string
    {
        return self::$provision['school_email'] ?? 'demo-junior@klassapp.xyz';
    }

    private function adminEmail(): string
    {
        return self::$provision['admin_email'] ?? self::ADMIN_EMAIL;
    }

    private function adminName(): string
    {
        return self::$provision['admin_name'] ?? self::ADMIN_NAME;
    }

    /** @return array<int, array{name:string,starts_on:string,ends_on:string,status:string}> */
    private function termRows(): array
    {
        $terms = self::$provision['terms'] ?? null;
        if (is_array($terms) && $terms !== []) {
            return $terms;
        }

        return [
            ['name' => 'Term I', 'starts_on' => '2026-02-02', 'ends_on' => '2026-04-30', 'status' => 'last'],
            ['name' => 'Term II', 'starts_on' => '2026-05-18', 'ends_on' => '2026-08-21', 'status' => 'last'],
            ['name' => 'Term III', 'starts_on' => '2026-08-24', 'ends_on' => '2026-11-28', 'status' => 'current'],
        ];
    }

    private function rememberProvision(): void
    {
        if (! $this->provisioned()) {
            return;
        }

        $manifest = \App\Support\DemoSeedManifest::read((int) $this->school->id) ?? [];
        $manifest['provision'] = self::$provision;
        \App\Support\DemoSeedManifest::write((int) $this->school->id, $manifest);
    }

    /**
     * The school admin is one row per school: the active usergroup-3 account,
     * or the legacy demo-domain admin if that is the only one. A rerun renames
     * the legacy address and never creates a second admin or a new password.
     */
    private function schoolAdmin(string $name): User
    {
        $email = $this->adminEmail();
        $legacy = 'admin@' . $this->richDomain();

        $onSchool = User::where('school_id', $this->school->id)
            ->where('usergroup_id', 3)
            ->orderBy('id')
            ->get();

        $active = $onSchool->where('status', 'active')->values();
        $user = $active->firstWhere('email', $email)
            ?? $active->firstWhere('email', $legacy)
            ?? $active->first()
            ?? $onSchool->firstWhere('email', $legacy)
            ?? $onSchool->firstWhere('email', $email);

        if (! $user) {
            $user = User::create([
                'email' => $email,
                'school_id' => $this->school->id,
                'usergroup_id' => 3,
                'name' => $name,
                'password' => Hash::make($this->freshPassword()),
                'status' => 'active',
                'email_verified' => 1,
            ]);
        } else {
            $fill = ['name' => $name];
            if ($user->email !== $email && ! User::where('email', $email)->where('id', '!=', $user->id)->exists()) {
                $fill['email'] = $email;
            }
            $user->forceFill($fill)->save();
        }

        $profile = \App\Models\Userprofile::firstOrNew(['user_id' => $user->id]);
        $parts = explode(' ', $name, 2);
        $profile->forceFill([
            'user_id' => $user->id,
            'school_id' => $this->school->id,
            'usergroup_id' => 3,
            'firstname' => $parts[0],
            'lastname' => $parts[1] ?? '',
            'status' => 'active',
        ])->save();

        return $user;
    }

    private function user(string $localPart, string $name, int $usergroupId): User
    {
        $email = $localPart . '@' . $this->richDomain();

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'email' => $email,
                'school_id' => $this->school->id,
                'usergroup_id' => $usergroupId,
                'name' => $name,
                // Password on CREATE only: a rerun never overwrites an existing
                // account's password (walkthrough logins keep working).
                'password' => Hash::make($this->freshPassword()),
                'status' => 'active',
                'email_verified' => 1,
            ]);
        }

        $profile = \App\Models\Userprofile::firstOrNew(['user_id' => $user->id]);
        $parts = explode(' ', $name, 2);
        $profile->forceFill([
            'user_id' => $user->id,
            'school_id' => $this->school->id,
            'usergroup_id' => $usergroupId,
            'firstname' => $parts[0],
            'lastname' => $parts[1] ?? '',
            'status' => 'active',
        ])->save();

        return $user;
    }
}
