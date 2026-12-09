<?php

namespace App\Imports;

use App\Helpers\SiteHelper;
use App\Support\FailureLog;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use App\Models\Subscription;
use App\Models\StandardLink;
use App\Models\Qualification;
use App\Models\AcademicYear;
use App\Traits\RegisterUser;
use App\Models\Standard;
use App\Models\Section;
use App\Models\Country;
use App\Traits\Common;
use App\Models\City;
use App\Models\User;
use App\Services\PlanLimitService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Session;

class UsersImport implements ToCollection, WithHeadingRow
{
    use RegisterUser, Common;

    public int $skippedByPlan = 0;

    public ?string $planMessage = null;

    public function __construct(private ?int $maxNewStudents = null) {}

    public function collection(Collection $rows): void
    {
        $insertedcount = 0;
        $failures = [];
        $rowNumber = 1;

        try {
            $school_id     = Auth::user()->school_id;
            $academic_year = SiteHelper::getAcademicYear($school_id);
            $country = \App\Models\School::query()->whereKey($school_id)->value('registration_country');
            $country = is_string($country) ? $country : null;

            foreach ($rows as $row) {
                $rowNumber++;
                $row = collect($row)->filter(fn($value, $key) => is_string($key))->map(fn($v) => is_string($v) ? trim($v) : $v);
                // $row = collect($row)->filter(function ($value, $key) {
                //     return is_string($key); // removes numeric keys like 11 => 11
                // });
            // dd(array_keys($row->toArray()));
                // ✅ Minimal required fields
                if (empty($row['firstname']) || empty($row['class'])) {
                    Log::warning('Skipping invalid student import row', [
                        'row' => $rowNumber,
                        'school_id' => $school_id,
                    ]);
                    $failures[] = "Row {$rowNumber}: first name and class are required.";
                    continue;
                }

                // ✅ Init objects (IMPORTANT)
                $student = new \stdClass();
                $parent  = new \stdClass();

                /*
                |--------------------------------------------------------------------------
                | BASIC STUDENT DATA        
                |--------------------------------------------------------------------------
                */
                $student->firstname     = $row['firstname'] ?? null;
                $student->lastname      = $row['lastname'] ?? null;
                $student->mobile_no = \App\Support\PhoneCountry::normalise((string) ($row['mobile_no'] ?? ''), $country);
                $student->email        = !empty($row['email']) ? strtolower($row['email']) : null;
                $student->gender       = !empty($row['gender']) ? strtolower($row['gender']) : null;

                // Safe date parsing
                $student->date_of_birth = !empty($row['date_of_birth'])
                    ? Carbon::parse($row['date_of_birth'])->format('Y-m-d')
                    : null;

                /*
                |--------------------------------------------------------------------------
                | LOCATION (UG DEFAULT FRIENDLY)
                |--------------------------------------------------------------------------
                */
                $country = !empty($row['country'])? Country::where('name', 'LIKE', '%' . $row['country'] . '%')->first() : null;

                // $city    = !empty($row['city']) ? City::where('name', 'LIKE', '%' . $row['city'] . '%')->first() : null;
                $city    = !empty($row['district']) ? City::where('name', 'LIKE', '%' . $row['district'] . '%')->first() : null;

                $student->country_id = $country->id ?? null;
        $student->city_id     = $city->id ?? null;
                $student->address    = $row['address'] ?? null;

                /*
                |--------------------------------------------------------------------------
                | CLASS / SECTION (SAFE)
                |--------------------------------------------------------------------------
                */
                $standard = null;
                $section = null;
                $sectionVal = strtolower($row["class"]);

                if($sectionVal){
                    // derrive standards from sections
                    if(str_starts_with($sectionVal, "p")){
                    $standard = Standard::where('school_id', $school_id)->where( 'name', 'primary')->first();
                    }
                    $prefixes = ['b', 'm', 't'];
                    if (collect($prefixes)->contains(fn($p) => str_starts_with($sectionVal, $p))) {
                        $standard = Standard::where('school_id', $school_id)->where('name', 'nursery')->first();
                    }
                    // Keep these lowercase: $sectionVal is lowercased above, so capitalized
                    // entries would never match and imported students would silently lose
                    // their class link (secondary wording like "Senior One").
                    $alevel = ['senior five', 'senior six', 's.5', 's.6', 's5', 's6'];
                    $olevel =  ['senior one', 'senior two', 'senior three', 'senior four', 's.1', 's.2', 's.3', 's.4', 's1', 's2', 's3', 's4'];
                    if(in_array($sectionVal, $alevel)){
                    $standard = Standard::where('school_id', $school_id)->where( 'name', 'a-level')->first();
                    }
                   if(in_array($sectionVal, $olevel)){
                    $standard = Standard::where('school_id', $school_id)->where( 'name', 'o-level')->first();
                    }
                    // Short codes (S.1, s5, …) must resolve to the section's full name before
                    // the sections table lookup — no section is literally named "S.1".
                    $sectionNameMap = [
                        's.1' => 'Senior One', 's1' => 'Senior One',
                        's.2' => 'Senior Two', 's2' => 'Senior Two',
                        's.3' => 'Senior Three', 's3' => 'Senior Three',
                        's.4' => 'Senior Four', 's4' => 'Senior Four',
                        's.5' => 'Senior Five', 's5' => 'Senior Five',
                        's.6' => 'Senior Six', 's6' => 'Senior Six',
                    ];
                    $sectionName  = $sectionNameMap[$sectionVal] ?? $row["class"];
                    $section      = Section::where([['school_id', $school_id], ['name', 'LIKE', $sectionName]])->first();

                }
              
                if ($standard && $section) {
                    $standardLink = StandardLink::where([
                        ['school_id', $school_id],
                        ['standard_id', $standard->id],
                        ['section_id', $section->id]
                    ])->first();

                    $student->standard = $standardLink->id ?? null;
                }

                /*
                |--------------------------------------------------------------------------
                | OPTIONAL FIELDS (IGNORED IF EMPTY)
                |--------------------------------------------------------------------------
                */
                $student->joining_date  = !empty($row['joining_date'])
                    ? Carbon::parse($row['joining_date'])->format('Y-m-d')
                    : null;

                $student->registration_number = $row['admission_number'] ?? null;
                $student->lin         = $row['lin'] ?? $row['LIN'] ?? null;
                $student->std_school_pay_number         = $row['std_school_pay_number'] ?? null;
                $student->notes               = $row['notes'] ?? null;

                /*
                |--------------------------------------------------------------------------
                | PARENT (SAFE + OPTIONAL)
                |--------------------------------------------------------------------------
                */
                $parentPhone = \App\Support\PhoneCountry::normalise((string) ($row['parent_mobile_no'] ?? ''), $country);
                $parent_status = $parentPhone !== null
                    ? User::matchingPhone($parentPhone, $country, (int) $school_id)->where('usergroup_id', 7)->first()
                    : null;

                if (!$parent_status && $parentPhone !== null) {

                    $parent->parent        = 'add';
                    $parent->firstname     = $row['parent_firstname'] ?? null;
                    $parent->lastname      = $row['parent_lastname'] ?? null;
                    $parent->mobile_no     = $parentPhone;
                    $parent->alternate_no  = \App\Support\PhoneCountry::normalise((string) ($row['parent_alternate_no'] ?? ''), $country);
                    $parent->email         = $row['parent_email'] ?? null;
                    $parent->profession    = $row['parent_occupation'] ?? null;
                    $parent->designation   = $row['parent_designation'] ?? null;
                    $parent->relation      = $row['relation'] ?? 'guardian';

                } elseif ($parent_status) {

                    $parent->parent    = 'select';
                    $parent->select_id = $parent_status->id;
                }

                /*
                |--------------------------------------------------------------------------
                | CREATE USER
                |--------------------------------------------------------------------------
                */
                $avatar = '';

                if ($this->maxNewStudents !== null && $insertedcount >= $this->maxNewStudents) {
                    $this->skippedByPlan++;
                    $this->planMessage ??= app(PlanLimitService::class)->message((int) $school_id, 'students');
                    continue;
                }

                $studentUser = $this->CreateUser(
                    $student,
                    $school_id,
                    $academic_year->id ?? null,
                    $avatar,
                    6
                );

                if ($studentUser === null) {
                    $this->recordRowFailure($failures, $rowNumber, (int) $school_id, $this->createUserException);
                    $this->createUserException = null;
                    $this->createUserFailure = null;
                    continue;
                }

                if (!empty($row['parent_mobile_no'])) {
                    $parentPlain = "Row {$rowNumber} could not be imported. The student was saved. Check the parent's details and try again.";
                    try {
                        $parentUser = $this->CreateParent($studentUser->id, $parent, $school_id, 7);
                        if ($parentUser === null) {
                            $thrown = $this->createParentException;
                            $this->createParentException = null;
                            $this->recordRowFailure($failures, $rowNumber, (int) $school_id, $thrown, $parentPlain, 'Student import parent row failed');
                        }
                    } catch (\Throwable $e) {
                        $this->recordRowFailure($failures, $rowNumber, (int) $school_id, $e, $parentPlain, 'Student import parent row failed');
                    }
                }

                $insertedcount++;
            }

            Session::put('insertedcount', $insertedcount);
            Session::put('import_row_failures', $failures);
            Session::put('plan_skipped', $this->skippedByPlan);
            Session::put('plan_message', $this->planMessage);

        } catch (\Throwable $e) {
            $schoolId = (int) (Auth::user()->school_id ?? 0);
            FailureLog::write('Student import stopped', $e, $schoolId, $rowNumber);
            $failures[] = "Row {$rowNumber} could not be imported. Check the student's details and try again.";
            Session::put('insertedcount', $insertedcount ?? 0);
            Session::put('import_row_failures', $failures);
        }
    }

    /**
     * @param  array<int, string>  $failures
     */
    private function recordRowFailure(array &$failures, int $rowNumber, int $schoolId, ?\Throwable $e, ?string $plain = null, string $logMessage = 'Student import row failed'): void
    {
        if ($e instanceof \Throwable) {
            FailureLog::write($logMessage, $e, $schoolId, $rowNumber);
        } else {
            Log::warning('Student import row was not saved', [
                'row' => $rowNumber,
                'school_id' => $schoolId,
            ]);
        }

        $failures[] = $plain ?? "Row {$rowNumber} could not be imported. Check the student's details and try again.";
    }
}