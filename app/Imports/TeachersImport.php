<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use App\Models\Qualification;
use App\Models\AcademicYear;
use App\Traits\RegisterUser;
use App\Models\Country;
use App\Models\City;
use App\Models\User;
use App\Services\PlanLimitService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;

class TeachersImport implements ToCollection, WithHeadingRow
{
    use RegisterUser;

    /** The values teacherprofile.designation accepts. */
    private const DESIGNATIONS = ['assistant_teacher', 'co_ordinator', 'head_of_the_department', 'librarian', 'others', 'principal',
        'teacher', 'senior_teacher', 'vice_principal', 'accountant', 'receptionist', 'lab_assistant', 'clerk', 'stock_keeper', 'peon',
        'driver', 'helpers', 'security', 'physical_education_teacher', 'transport_coordinator'];

    /** Wordings people type for a designation whose stored value differs. */
    private const DESIGNATION_ALIASES = ['head_of_department' => 'head_of_the_department', 'coordinator' => 'co_ordinator'];

    public int $skippedByPlan = 0;

    public ?string $planMessage = null;

    public function __construct(private ?int $maxNewTeachers = null) {}

    public function collection(Collection $rows): void
    {
            // An error reaches TeacherImportExportController::import, which logs it and shows the import error message.
            $school_id     = Auth::user()->school_id;
            $academic_year = AcademicYear::where('school_id', $school_id)
                                ->where('status', 1)
                                ->first();

            $insertedcount = 0;
            $schoolCountry = \App\Models\School::query()->whereKey($school_id)->value('registration_country');
            $schoolCountry = is_string($schoolCountry) ? $schoolCountry : null;

            foreach ($rows as $row) {

                // ✅ Skip empty rows
                if (empty($row['firstname'] ?? null)) {
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | LOCATION
                |--------------------------------------------------------------------------
                */
                $country = !empty($row['country'] ?? null)
                    ? Country::where('name', 'LIKE', '%' . $row['country'] . '%')->first()
                    : null;



                $city = !empty($row['district'] ?? null)
                    ? City::where('name', 'LIKE', '%' . $row['district'] . '%')->first()
                    : null;

                /*
                |--------------------------------------------------------------------------
                | QUALIFICATIONS - Now Safe
                |--------------------------------------------------------------------------
                */
                $qualification_array = [];

                // Additional Courses (if column exists)
                if (!empty($row['additional_coures'] ?? null)) {
                    $courses = array_map('trim', str_getcsv($row['additional_coures'], ',', '"', '\\'));

                    foreach ($courses as $course) {
                        $q = Qualification::where('type', 'teacher')
                            ->where('display_name', 'LIKE', '%' . $course . '%')
                            ->value('id');

                        if ($q) {
                            $qualification_array[] = $q;
                        }
                    }
                }

                // UG Degree (Safe)
                $ug_degree = null;
                if (!empty($row['ug_degree'] ?? null)) {
                    $ug_degree = Qualification::where('type', 'ug')
                        ->where('display_name', 'LIKE', '%' . $row['ug_degree'] . '%')
                        ->value('id');
                }

                // PG Degree (Safe)
                $pg_degree = null;
                if (!empty($row['pg_degree'] ?? null)) {
                    $pg_degree = Qualification::where('type', 'pg')
                        ->where('display_name', 'LIKE', '%' . $row['pg_degree'] . '%')
                        ->value('id');
                }

                /*
                |--------------------------------------------------------------------------
                | EMPLOYEE ID
                |--------------------------------------------------------------------------
                */
                $employee_id = !empty($row['employee_id'] ?? null)
                    ? $row['employee_id']
                    : 'EMP' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

                /*
                |--------------------------------------------------------------------------
                | BUILD TEACHER OBJECT
                |--------------------------------------------------------------------------
                */
                $teacher = new \stdClass();
                $teacher->firstname        = $row['firstname'];
                $teacher->lastname         = $row['lastname'] ?? null;
                // A number is read in the country the row names, or else the school's own country.
                $phoneCountry = $country?->name ?? $schoolCountry;
                $teacher->mobile_no        = \App\Support\PhoneCountry::normalise((string) ($row['mobile_no'] ?? ''), $phoneCountry);
                $teacher->email            = !empty($row['email'] ?? null) ? strtolower($row['email']) : null;
                $teacher->gender           = $row['gender'] ?? null;

                $teacher->date_of_birth    = !empty($row['date_of_birth'] ?? null)
                    ? Carbon::parse($row['date_of_birth'])->format('Y-m-d')
                    : null;

                $teacher->address          = $row['address'] ?? null;
                $teacher->city_id          = $city->id ?? null;
                $teacher->country_id       = $country->id ?? null;

                $teacher->joining_date     = !empty($row['joining_date'] ?? null)
                    ? Carbon::parse($row['joining_date'])->format('Y-m-d')
                    : null;

                $teacher->employee_id      = $employee_id;
                $teacher->specialization   = $row['specialization'] ?? null;

                // RegisterUser::CreateTeacher saves one teacher profile per qualification id in a list, or one profile for null.
                $teacher->qualification_id = $qualification_array === [] ? null : $qualification_array;
                $teacher->name             = null;
                $teacher->ug_degree        = $ug_degree;
                $teacher->pg_degree        = $pg_degree;
                $teacher->job_type         = null;
                $teacher->interested_in    = null;
                $teacher->reporting_to     = null;
                $teacher->sub_qualification = $row['sub_additional_coures'] ?? null;

                [$teacher->designation, $teacher->sub_designation] = $this->designation($row['designation'] ?? null);
                $teacher->notes            = $row['notes'] ?? null;

                /*
                |--------------------------------------------------------------------------
                | DUPLICATE CHECK
                |--------------------------------------------------------------------------
                */
                $exists = User::where('school_id', $school_id)
                    ->where(function ($query) use ($teacher, $employee_id, $phoneCountry, $school_id) {
                        $query->whereHas('teacherprofile', function ($q) use ($employee_id) {
                            $q->where('employee_id', $employee_id);
                        });
                        if (! empty($teacher->mobile_no)) {
                            $query->orWhere(function ($phone) use ($teacher, $phoneCountry, $school_id) {
                                $phone->matchingPhone((string) $teacher->mobile_no, $phoneCountry, (int) $school_id);
                            });
                        }
                    })
                    ->exists();

                if (!$exists) {
                    if ($this->maxNewTeachers !== null && $insertedcount >= $this->maxNewTeachers) {
                        $this->skippedByPlan++;
                        $this->planMessage ??= app(PlanLimitService::class)->message((int) $school_id, 'teachers');
                        continue;
                    }

                    $this->CreateTeacher($teacher, $school_id, $academic_year, "", 5, true);
                    $insertedcount++;
                }
            }

            Session::put('insertedcount', $insertedcount);
            Session::put('plan_skipped', $this->skippedByPlan);
            Session::put('plan_message', $this->planMessage);
    }

    /**
     * The designation typed in the file, as a stored value. Text that matches none is kept
     * as sub_designation under "others", so nothing typed is lost.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function designation(mixed $typed): array
    {
        $typed = trim((string) $typed);
        if ($typed === '') {
            return [null, null];
        }
        $value = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($typed)), '_');
        $value = self::DESIGNATION_ALIASES[$value] ?? $value;

        return in_array($value, self::DESIGNATIONS, true) ? [$value, null] : ['others', $typed];
    }
}
