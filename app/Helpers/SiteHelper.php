<?php

namespace App\Helpers;

use App\Http\Resources\AssignmentTeacher as AssignmentTeacherResource;
use App\Http\Resources\API\NonScholastic as NonScholasticResource;
use App\Http\Resources\TeacherDetail as TeacherDetailResource;
use App\Http\Resources\StandardLink as StandardLinkResource;
use App\Http\Resources\API\Scholastic as ScholasticResource;
use App\Http\Resources\TeacherLink as TeacherLinkResource;
use App\Http\Resources\API\Country as CountryResource;
use App\Http\Resources\Standard as StandardResource;
use App\Http\Resources\API\City as CityResource;
use App\Models\TeacherLeaveApplication;
use Illuminate\Support\Facades\Cache;
use App\Models\TeacherProfile;
use App\Models\Qualification;
use App\Models\NonScholastic;
use App\Models\StandardLink;
use App\Models\SchoolDetail;
use App\Models\AcademicYear;
use App\Models\Teacherlink;
use App\Models\Scholastic;
use App\Models\Standard;
use App\Models\Country;
use App\Models\WhatsAppUser;
use App\Models\School;
use App\Models\City;
use App\Models\User;

class SiteHelper
{   
    /**
     * Cache key for an admin's "view another academic year" choice. Per school:
     * a shared key let one school's choice change every other school's year.
     */
    /**
     * Session key for the year one signed-in person is viewing through the top-bar switch. It lives in
     * that person's session only: switching never changes the year anyone else sees. The school's
     * current year (academic_years.status = 1) is set only by an admin in Settings.
     */
    public static function viewingYearKey($school_id): string
    {
        return 'viewing_academic_year.'.$school_id;
    }

    /** The year the signed-in person chose to view for this school, if they chose one. */
    public static function viewingYearId($school_id): ?int
    {
        if (! app()->bound('request') || ! request()->hasSession() || ! auth()->check()
            || (int) auth()->user()->school_id !== (int) $school_id) {
            return null;
        }
        $id = request()->session()->get(self::viewingYearKey($school_id));

        return $id ? (int) $id : null;
    }

    /**
     * The year to show: the one the signed-in person is viewing, otherwise the school's current year.
     * Use schoolCurrentYear() where the school's own current year is meant regardless of who looks.
     */
    public static function getAcademicYear($school_id)
    {
        $viewing = self::viewingYearId($school_id);
        if ($viewing !== null) {
            $year = AcademicYear::where('school_id', $school_id)->where('id', $viewing)->first();
            if ($year) {
                return $year;
            }
        }

        return self::schoolCurrentYear($school_id);
    }

    /** The school's current year (status = 1), the same for everyone. */
    public static function schoolCurrentYear($school_id)
    {
        $schoolCacheKey = "academic_year_for_school_".$school_id;

        // Cache the year's ID, never the model. A cached model carries its own columns and
        // outlives the school it came from, so a newly created school that reused a deleted
        // school's id was served the old school's academic year (observed on staging: a fresh
        // school with zero academic_years rows received a year created days earlier).
        // An id is one cheap re-fetch away and cannot carry stale data with it.
        $yearId = Cache::remember($schoolCacheKey, env('CACHE_TIME'), function () use ($school_id) {
            // status=1 is the real "current" flag (see AcademicYearController::updateStatus
            // and AcademicYear::getStatusDisplayAttribute). Description is free text —
            // never use it as the primary signal (wizard / admin forms allow custom copy).
            $current = AcademicYear::where('school_id', $school_id)
                ->where('status', 1)
                ->orderByDesc('id')
                ->value('id');

            if ($current !== null) {
                return $current;
            }

            // Legacy fallback for rows that only marked current via description.
            return AcademicYear::where('school_id', $school_id)
                ->where('description', 'Current Academic Year')
                ->orderByDesc('id')
                ->value('id');
        });

        if (! $yearId) {
            return null;
        }

        // Re-scoped by school_id on the way out, so even a stale id can never resolve to a
        // different school's year.
        return AcademicYear::where('school_id', $school_id)->where('id', $yearId)->first();
    }

    public static function getAdmin($school_id)
    {
        $schoolCacheKey = "admin".$school_id;
        return Cache::remember( $schoolCacheKey, env('CACHE_TIME'), function () use ($school_id)  {
            $academic_year = SiteHelper::getAcademicYear($school_id);
            //return User::where([['school_id',$school_id],['academic_year_id',$academic_year->id]])->ByRole(3)->first();
            return User::where('school_id',$school_id)->ByRole(3)->first();
        });
    }

    public static function getCountries()
    {
        $cached = Cache::remember("countries", env('CACHE_TIME'), function () {
            $country = Country::all();

            return CountryResource::collection($country)->keyby('id');
        });

        // Never serve a cached EMPTY list. An empty result cached before the table was seeded
        // poisons every select that depends on it for the whole TTL, and this one silently
        // broke the school-details form: the country select rendered with no options, so the
        // bound value collapsed to empty and every submission failed "Country Is Required".
        if ($cached->isEmpty()) {
            Cache::forget('countries');
            $cached = CountryResource::collection(Country::all())->keyby('id');
        }

        return $cached;
    }

    public static function getCities()
    {
        $cached = Cache::remember("cities", env('CACHE_TIME'), function () {
            $city = City::query()->where('status', 1)->whereNull('deleted_at')->get();

            return CityResource::collection($city)->groupby('country_id');
        });

        // Same guard as getCountries(): a cached empty list must not be served.
        if ($cached->isEmpty()) {
            Cache::forget('cities');
            $cached = CityResource::collection(
                City::query()->where('status', 1)->whereNull('deleted_at')->get()
            )->groupby('country_id');
        }

        return $cached;
    }

    public static function getQualifications()
    {
        return Cache::remember( "qualifications", env('CACHE_TIME'), function ()  {
            return Qualification::where([['status',1],['type','others']])->orWhere('type','pg')->orWhere('type','ug')->orderBy('id','DESC')->get();
        });
    }

    public static function getAdditionalCertificates()
    {
        return Cache::remember( "additionalcertificates", env('CACHE_TIME'), function ()  {
            return Qualification::where([['status',1],['type','teacher']])->orWhere('type','others')->orderBy('id','DESC')->get();
        });
    }

    public static function getUGList()
    {
        return Cache::remember( "UGList", env('CACHE_TIME'), function ()  {
            return Qualification::where([['status',1],['type','ug']])->get();
        });
    }

    public static function getPGList()
    {
        return Cache::remember( "PGList", env('CACHE_TIME'), function ()  {
            return Qualification::where([['status',1],['type','pg']])->get();
        });
    }

    public static function getStandardLinkList($school_id)
    {
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $academic_year_id = $academic_year ? $academic_year->id : 'none';
        // Key renamed from 'standardLink…' so lists cached with the standards
        // join's clobbered ids are not served after deploy.
        $standardLinkCacheKey = 'standardLinkList'.$school_id.'_'.$academic_year_id;
        return Cache::remember( $standardLinkCacheKey, env('CACHE_TIME'), function () use ($school_id,$academic_year)  {
            if (!$academic_year) return collect();
            $standardLink = StandardLink::where('standards_link.school_id', $school_id)
                ->where('standards_link.academic_year_id', $academic_year->id)
                // Portable ordering (FIELD() is MySQL-only and breaks the
                // SQLite test env): same sequence as ordering by this
                // school's standards "order" column.
                ->join('standards', 'standards.id', '=', 'standards_link.standard_id')
                // Without this the joined standards columns (id, status, …)
                // overwrite the class's own and every class reports its
                // standard's id.
                ->select('standards_link.*')
                ->orderBy('standards.order')
                ->orderBy('standards_link.stream')
                ->orderBy('standards_link.section_id')
                ->get()
                ->unique(function($item) {
                    return $item->standard_id.'-'.$item->section_id;
                });
            return StandardLinkResource::collection($standardLink);
        });
    }

    /**
     * StandardLinks where the teacher is class_teacher_id for the current academic year.
     * Same filter the teacher API attendance index uses.
     *
     * @return \Illuminate\Support\Collection<int, StandardLink>
     */
    public static function getClassTeacherStandardLinks(int $school_id, int $teacher_id)
    {
        $academic_year = self::getAcademicYear($school_id);
        if (! $academic_year) {
            return collect();
        }

        return StandardLink::query()
            ->where('school_id', $school_id)
            ->where('academic_year_id', $academic_year->id)
            ->where('class_teacher_id', $teacher_id)
            ->orderBy('section_id')
            ->get();
    }

    public static function isClassTeacherOfStandardLink(int $school_id, int $teacher_id, int $standardLink_id): bool
    {
        return self::getClassTeacherStandardLinks($school_id, $teacher_id)
            ->contains(fn (StandardLink $link) => (int) $link->id === $standardLink_id);
    }

    /** school_details meta key: whether teachers may write reception-desk records. */
    public const TEACHER_RECEPTIONIST_ACCESS_KEY = 'teacher_receptionist_access';

    /**
     * Whether teachers at this school may create/update/delete reception-desk records
     * (visitor log, call log, postal record). Fail-safe: a missing or unrecognised value
     * resolves to DISABLED, the same safe-default principle as attendance_scope. Cached
     * per school, forgotten on write.
     */
    public static function teacherReceptionistAccessEnabled(int $school_id): bool
    {
        $cacheKey = 'teacher_receptionist_access_'.$school_id;
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && in_array($cached, ['0', '1'], true)) {
            return $cached === '1';
        }

        $value = SchoolDetail::query()
            ->where('school_id', $school_id)
            ->where('meta_key', self::TEACHER_RECEPTIONIST_ACCESS_KEY)
            ->value('meta_value');

        $enabled = trim((string) $value) === '1';
        Cache::put($cacheKey, $enabled ? '1' : '0', env('CACHE_TIME'));

        return $enabled;
    }

    public static function forgetTeacherReceptionistAccess(int $school_id): void
    {
        Cache::forget('teacher_receptionist_access_'.$school_id);
    }

    /** school_details meta key: whether a class teacher may release their own class's marks. */
    public const TEACHERS_MAY_RELEASE_MARKS_KEY = 'teachers_may_release_marks';

    /**
     * Whether class teachers at this school may release marks for their own class.
     *
     * ON when the school has never saved a value (the row is missing or blank).
     * A stored value is on only when it is '1'. The Maintenance checkbox shows
     * this same answer, so saving the page without turning the switch off keeps
     * it on.
     *
     * A class head is sections.class_teacher_id and may release every stream
     * of that class. A teacher named only on a stream may release that stream
     * (see MarksReleaseService::links()). A school admin is never affected
     * by this setting.
     */
    public static function teachersMayReleaseMarks(int $school_id): bool
    {
        $value = SchoolDetail::query()
            ->where('school_id', $school_id)
            ->where('meta_key', self::TEACHERS_MAY_RELEASE_MARKS_KEY)
            ->value('meta_value');

        if ($value === null || trim((string) $value) === '') {
            return true; // never set: keep the behaviour the school already had
        }

        return trim((string) $value) === '1';
    }

    public static function forgetTeachersMayReleaseMarks(int $school_id): void
    {
        Cache::forget('teachers_may_release_marks_'.$school_id);
    }

    /** Attendance-scope meta key on school_details (same per-school pattern as the access switches). */
    public const ATTENDANCE_SCOPE_KEY = 'attendance_scope';

    /** Fail-safe default. Missing or unrecognised values resolve to this, never to school_wide. */
    public const ATTENDANCE_SCOPE_DEFAULT = 'classes_i_teach';

    public const ATTENDANCE_SCOPES = ['class_teacher_only', 'classes_i_teach', 'school_wide'];

    /**
     * This school's attendance scope. Fail-safe: a missing row or an unrecognised value
     * resolves to classes_i_teach, NEVER to school_wide. Cached per school; the writer
     * forgets the key so a change is never served stale (see the #789 empty-cache lesson).
     */
    public static function resolveAttendanceScope(int $school_id): string
    {
        $cacheKey = 'attendance_scope_'.$school_id;
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && in_array($cached, self::ATTENDANCE_SCOPES, true)) {
            return $cached;
        }

        $value = SchoolDetail::query()
            ->where('school_id', $school_id)
            ->where('meta_key', self::ATTENDANCE_SCOPE_KEY)
            ->value('meta_value');

        $scope = (is_string($value) && in_array(trim($value), self::ATTENDANCE_SCOPES, true))
            ? trim($value)
            : self::ATTENDANCE_SCOPE_DEFAULT;

        // Only a real, valid value is cached. A missing setting resolves to the default
        // every time, so no stale or empty read can ever be served.
        Cache::put($cacheKey, $scope, env('CACHE_TIME'));

        return $scope;
    }

    public static function forgetAttendanceScope(int $school_id): void
    {
        Cache::forget('attendance_scope_'.$school_id);
    }

    /**
     * The StandardLink query a teacher may record attendance against, under the active scope.
     * Every branch is tenant-scoped by school_id and academic year and requires an active
     * class (status = 1). ONE source of truth so the web and API paths cannot diverge.
     *
     * @return \Illuminate\Database\Eloquent\Builder|null  null when there is no academic year
     */
    protected static function attendanceScopeStandardLinkQuery(int $school_id, int $teacher_id)
    {
        // Defence in depth: the teacher must belong to the school being checked. Callers
        // pass Auth::user()->school_id, but a mismatched pair must still fail closed rather
        // than silently resolve against another tenant's classes.
        $teacherBelongsToSchool = User::query()
            ->whereKey($teacher_id)
            ->where('school_id', $school_id)
            ->exists();

        if (! $teacherBelongsToSchool) {
            return null;
        }

        $academic_year = self::getAcademicYear($school_id);

        if (! $academic_year) {
            return null;
        }

        $scope = self::resolveAttendanceScope($school_id);

        $query = StandardLink::query()
            ->where('school_id', $school_id)
            ->where('academic_year_id', $academic_year->id)
            ->where('status', 1);

        if ($scope === 'class_teacher_only') {
            // The original shipped scope: homeroom classes only.
            $query->where('class_teacher_id', $teacher_id);
        } elseif ($scope === 'classes_i_teach') {
            // Homeroom UNION subject assignments (class_teacher_links via the Teacherlink
            // model). The union keeps schools without imported assignments working.
            $subjectLinkIds = Teacherlink::query()
                ->where('school_id', $school_id)
                ->where('academic_year_id', $academic_year->id)
                ->where('teacher_id', $teacher_id)
                ->pluck('standardLink_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $query->where(function ($q) use ($teacher_id, $subjectLinkIds) {
                $q->where('class_teacher_id', $teacher_id);

                if (! empty($subjectLinkIds)) {
                    $q->orWhereIn('id', $subjectLinkIds);
                }
            });
        }
        // 'school_wide': any active class in this school, no further constraint.

        return $query;
    }

    /**
     * The classes a teacher may record attendance against, under the active scope.
     * Used by both the web and the API attendance listings.
     *
     * @return \Illuminate\Support\Collection<int, StandardLink>
     */
    public static function attendanceScopeStandardLinks(int $school_id, int $teacher_id)
    {
        $query = self::attendanceScopeStandardLinkQuery($school_id, $teacher_id);

        return $query ? $query->orderBy('section_id')->get() : collect();
    }

    /**
     * Whether this teacher may record attendance for this class, under the active scope.
     * $school_id must come from the authenticated user, never from request input.
     */
    public static function canTeacherRecordAttendance(int $school_id, int $teacher_id, int $standardLink_id): bool
    {
        if ((int) $standardLink_id <= 0) {
            return false;
        }

        $query = self::attendanceScopeStandardLinkQuery($school_id, $teacher_id);

        return $query ? $query->whereKey((int) $standardLink_id)->exists() : false;
    }

    public static function getStandardList($school_id)
    {
        $standardCacheKey = 'standard_'.$school_id;
        return Cache::remember( $standardCacheKey, env('CACHE_TIME'), function () use ($school_id)  {
            $standards = Standard::where('school_id',$school_id)->orderBy('order')->get();
            if(count($standards) > 0)
            {
                return StandardResource::collection($standards);
            }
        });
    }

    public static function getTeachingDesignations()
    {
        return Cache::remember( "teaching_designations", env('CACHE_TIME'), function () {
            $name = array('Principal','Vice Principal','Head Of The Department','Senior Teacher','Assistant Teacher','Teacher','Co-ordinator','Physical Education Teacher','Others');
            $id = array('principal','vice_principal','head_of_the_department','senior_teacher','assistant_teacher','teacher','co_ordinator','physical_education_teacher','others');
            for($i = 1 ; $i <= count($name) ; $i++)
            {
                $array[$i]['id']    = $id[$i-1];
                $array[$i]['name']  = $name[$i-1];
            }
            
            return $array;
        });
    }

    public static function getNonTeachingDesignations()
    {
        return Cache::remember( "non_teaching_designations", env('CACHE_TIME'), function () {
              $name = array('Accountant','Receptionist','Librarian','Lab Assistant','Clerk','Peon','Driver','Helpers','Security','Transport Coordinator','Others');
            $id = array('accountant','receptionist','librarian','lab_assistant','clerk','stock_keeper','peon','driver','helpers','security','transport_coordinator','others');


            for($i = 1 ; $i <= count($name) ; $i++)
            {
                $array[$i]['id']    = $id[$i-1];
                $array[$i]['name']  = $name[$i-1];
            }
            
            return $array;
        });
    }

    public static function getBloodGroups()
    {
        $array = [];

        $list_id = array('a+','a1+','b+','b1+','o+','ab+','a1b+','a-','a1-','b-','b1-','o-','ab-','a1b-');
        $list_name = array('A+','A1+','B+','B1+','O+','AB+','A1B+','A-','A1-','B-','B1-','O-','AB-','A1B-');

        return Cache::remember( "blood_groups", env('CACHE_TIME'), function () use($list_id,$list_name) {
            for($i = 1 ; $i <= count($list_name) ; $i++)
            {
                $array[$i]['num'] = $list_id[$i-1];
                $array[$i]['name'] = $list_name[$i-1];
            }
            return $array;
        });
    }

    public static function getMaritalList()
    {
        $array = [];

        $list_id = array('single','married','divorced','widowed');
        $list_name = array('Single','Married','Divorced','Widowed');

        return Cache::remember( "marital_list", env('CACHE_TIME'), function () use($list_id,$list_name) {

            for($i = 1 ; $i <= count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i-1];
                $array[$i]['name'] = $list_name[$i-1];
            }
            return $array;
        });
    }

    public static function getCasteList()
    {
        $array = [];

        $list_id = array('BC','BCM','FC','MBC','OBC','Others','SC','SCA','ST');
        $list_name = array('BC','BCM','FC','MBC','OBC','Others','SC','SCA','ST');


        return Cache::remember( "caste_list", env('CACHE_TIME'), function () use($list_id,$list_name) {

            for($i = 1 ; $i <= count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i-1];
                $array[$i]['name'] = $list_name[$i-1];
            }
            return $array;
        });
    }

    public static function getTransportList()
    {
        $array = [];


        $list_id = array('auto','car','city_bus','cycle','rickshaw','school_bus','taxi','walking');
        $list_name = array('Auto','Car','City Bus','Cycle','Rickshaw','School Bus','Taxi','Walking');

        return Cache::remember( "transport_list", env('CACHE_TIME'), function () use($list_id,$list_name) {

            for($i = 1 ; $i <= count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i-1];
                $array[$i]['name'] = $list_name[$i-1];
            }
            return $array;
        });
    }

    public static function getClassStudentCount($school_id,$academic_year_id,$standardLink_id)
    {
        $key = 'class_student_count_'.$school_id.'_'.$academic_year_id.'_'.$standardLink_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year_id,$standardLink_id) {
            return User::where([['status','active']])->ByRole(6)->whereHas('studentAcademic',function($query) use ($school_id,$academic_year_id,$standardLink_id)
            {
                $query->where([
                    ['school_id',$school_id],
                    ['academic_year_id',$academic_year_id],
                    ['standardLink_id',$standardLink_id]
                ]);
            })->count();
        });
    }

    public static function getHODList($school_id)
    {
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $key = "hod_list_".$school_id.'_'.$academic_year->id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year) {
            $users = User::ByRole(5)->where('status','active')->whereHas('teacherprofile',function($query) use ($school_id,$academic_year)
            {
                $query->where([
                    ['school_id',$school_id],
                    ['academic_year_id',$academic_year->id],
                    ['designation','head_of_the_department']
                ]);
            })->get();
            $teachers = TeacherDetailResource::collection($users);
            return $teachers;
        });
    }

    public static function getPrincipalList($school_id)
    {
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $key = "principal_list_".$school_id.'_'.$academic_year->id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year) {
            $users = User::ByRole(5)->where('status','active')->whereHas('teacherprofile',function($query) use ($school_id,$academic_year)
            {
                $query->where([
                    ['school_id',$school_id],
                    ['academic_year_id',$academic_year->id],
                    ['designation','principal']
                ])->orWhere('designation','vice_principal');
            })->get();
            $teachers = TeacherDetailResource::collection($users);
            return $teachers;
        });
    }

    public static function getTeachingStaffList($school_id,$academic_year_id)
    {
        $key = "teaching_staff_lists_".$school_id.'_'.$academic_year_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year_id) {
            return User::where('usergroup_id',5)->where('status','active')->whereHas('teacherprofile',function($query) use ($school_id,$academic_year_id)
            {
                $query->where([
                    ['school_id',$school_id],
                    ['academic_year_id',$academic_year_id]
                ]);
            })->get()->sortBy('userprofile.firstname');
        });
    }


    public static function getStandardSubjectList($school_id,$teacher_id)
    {
        $academic_year = SiteHelper::getAcademicYear($school_id);
        //$key = "standard_subject_list_".$school_id.'_'.$academic_year->id.'_'.$teacher_id;
        //return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year,$teacher_id) {

        $standardLinks = StandardLink::where([
                ['school_id',$school_id],
                ['academic_year_id',$academic_year->id],
                ['class_teacher_id',$teacher_id]
            ])->pluck('id')->toArray();

        $teacherlinks = Teacherlink::where([
            ['school_id',$school_id],
            ['academic_year_id',$academic_year->id],
            ['teacher_id',$teacher_id]
        ])->pluck('standardLink_id')->toArray();

        $standards = array_merge($standardLinks,$teacherlinks);

        $standardLink = StandardLink::whereIn('id',$standards)->get();

        $standards = StandardLinkResource::collection($standardLink);

            $teacherLink = Teacherlink::where([
                ['school_id',$school_id],
                ['academic_year_id',$academic_year->id],
                ['teacher_id',$teacher_id]
            ])->get();
            //$standardLinklist = AssignmentTeacherResource::collection($teacherLink);
            $subjectlist = TeacherLinkResource::collection($teacherLink)->groupBy('standardLink_id');

            $array = [];

            $array['standardLinklist']=$standards;
            $array['subjectlist']=$subjectlist;
            return $array;
       // });
    }

    public static function getFeedbackCategoryList()
    {
        $array = [];

        $list_id = array('feedback_or_bug_for_app_or_software','student_profile_or_info','complaints','suggestions','others');
        $list_name = array('Feedback / Bug For App / Software','Student Profile / Info','Complaints','Suggestions','Others');

        return Cache::remember( "feedback_category_list", env('CACHE_TIME'), function () use($list_id,$list_name) {

            for($i = 1 ; $i <= count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i-1];
                $array[$i]['name'] = $list_name[$i-1];
            }
            return $array;
        });
    }

    public static function getClassStudents($school_id,$academic_year_id,$standardLink_id)
    {
        //dd($standardLink_id);

        $key = 'class_students_'.$school_id.'_'.$academic_year_id.'_'.$standardLink_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year_id,$standardLink_id) {
            return User::ByRole(6)->where('status','active')->whereHas('studentAcademic',function($query) use ($school_id,$academic_year_id,$standardLink_id)
            {
                $query->where([
                    ['school_id',$school_id],
                    ['academic_year_id',$academic_year_id],
                    ['standardLink_id',$standardLink_id]
                ]);
            })->get()->sortBy('userprofile.firstname');
        });
    }

    public static function getTeachers($school_id,$academic_year_id)
    {
        $key = "teacher_lists_".$school_id.'_'.$academic_year_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year_id) {
            return User::whereIn('usergroup_id',[5,8,10,11,12])->where('status','active')->whereHas('teacherprofile',function($query) use ($school_id,$academic_year_id)
            {
                $query->where([
                    ['school_id',$school_id],
                    ['academic_year_id',$academic_year_id]
                ]);
            })->get()->sortBy('userprofile.firstname');
        });
    }

    public static function getPendingLeaveCount($school_id,$academic_year_id,$teacher_id)
    {
        $key = "pending_leave_count_".$school_id.'_'.$academic_year_id.'_'.$teacher_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id,$academic_year_id,$teacher_id) {
            $teacherprofiles = TeacherProfile::where([
                ['school_id',$school_id],
                ['academic_year_id',$academic_year_id],
                ['reporting_to',$teacher_id]
            ])->pluck('user_id')->toArray();

            $pending_count = TeacherLeaveApplication::where([
                ['school_id',$school_id],
                ['academic_year_id',$academic_year_id],
                ['status','pending']
            ])->whereIn('user_id',$teacherprofiles)->count();

            return $pending_count;
        });
    }

    public static function getScholasticList($school_id)
    {
        $key = "scholastic_list_".$school_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id) {
            $sc_grade = Scholastic::where('school_id',$school_id)->get();
            return ScholasticResource::collection($sc_grade);
        });
    }

    public static function getNonScholasticList($school_id)
    {
        $key = "non_scholastic_list_".$school_id;
        return Cache::remember( $key, env('CACHE_TIME'), function () use ($school_id) {
            $non_sc_grade = NonScholastic::where('school_id',$school_id)->get();
            return NonScholasticResource::collection($non_sc_grade);
        });
    }

    public static function getTaskAssigneeList()
    {
        $array = [];

        $list_id = array('class','self','student','teacher');
        $list_name = array('Class','Self','Student','Teachers');

        return Cache::remember( "task_assignee_list", env('CACHE_TIME'), function () use($list_id,$list_name) {
            for($i = 0 ; $i < count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i];
                $array[$i]['name'] = $list_name[$i];
            }
            return $array;
        });
    }

    public static function getTaskReminderList()
    {
        $array = [];

        $list_id = array('one_hour_before_the_task','one_day_before_the_task','two_days_before_the_task');
        $list_name = array('One Hour Before The Task','One Day Before The Task','Two Days Before The Task');

        return Cache::remember( "task_reminder_list", env('CACHE_TIME'), function () use($list_id,$list_name) {
            for($i = 0 ; $i < count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i];
                $array[$i]['name'] = $list_name[$i];
            }
            return $array;
        });
    }

    public static function getAcademicYearStatusList()
    {
        $array = [];

        $list_id = array('current','new','old');
        $list_name = array('Current Academic Year','New Academic Year','Old Academic Year');

        return Cache::remember( "academic_year_status_list", env('CACHE_TIME'), function () use($list_id,$list_name) {
            for($i = 0 ; $i < count($list_name) ; $i++)
            {
                $array[$i]['id'] = $list_id[$i];
                $array[$i]['name'] = $list_name[$i];
            }
            return $array;
        });
    }

    public static function getClasCooridnators($school_id,$auth_id)
    {
        return User::where([['id','!=',$auth_id],['school_id',$school_id],['status','active']])->whereHas(
            'roles', function($q){
                $q->where('name', 'class_coordinator');
            }
        );

       
    }

    /**
     * Best-effort school-office WhatsApp number for parent-facing messages.
     * Prefers an active schooladmin's WhatsAppUser phone, then users.mobile_no, then schools.phone.
     */
    public static function schoolAdminWhatsAppPhone(?int $schoolId): ?string
    {
        if ($schoolId === null || $schoolId <= 0) {
            return null;
        }

        $waPhone = WhatsAppUser::query()
            ->where('school_id', $schoolId)
            ->whereHas('user', function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId)
                    ->where('usergroup_id', 3)
                    ->where('status', 'active');
            })
            ->orderBy('id')
            ->value('phone');

        if (is_string($waPhone) && trim($waPhone) !== '') {
            return WhatsAppPhoneHelper::normalise($waPhone);
        }

        $mobile = User::query()
            ->where('school_id', $schoolId)
            ->where('usergroup_id', 3)
            ->where('status', 'active')
            ->whereNotNull('mobile_no')
            ->where('mobile_no', '!=', '')
            ->orderBy('id')
            ->value('mobile_no');

        if (is_string($mobile) && trim($mobile) !== '') {
            return WhatsAppPhoneHelper::normalise($mobile);
        }

        $schoolPhone = School::query()->where('id', $schoolId)->value('phone');
        if (is_string($schoolPhone) && trim($schoolPhone) !== '') {
            return WhatsAppPhoneHelper::normalise($schoolPhone);
        }

        return null;
    }

    /**
     * Footer line for fee / office-contact WhatsApp copy.
     */
    public static function schoolOfficeWhatsAppFooter(?int $schoolId, string $fallback = 'Contact the school office for details.'): string
    {
        $phone = self::schoolAdminWhatsAppPhone($schoolId);
        if ($phone === null) {
            return $fallback;
        }

        return "WhatsApp the school office: {$phone}";
    }

    /**
     * Public lead form for sales (same Book-a-demo form, source_page=sales).
     * Fragment must stay literal so browsers land on #demo.
     */
    public static function talkToSalesUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/?source=sales#demo';
    }
}