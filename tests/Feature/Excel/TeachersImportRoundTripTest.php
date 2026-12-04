<?php

namespace Tests\Feature\Excel;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\VerifyCsrfToken;
use App\Imports\TeachersImport;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class TeachersImportRoundTripTest extends TestCase
{
    use RefreshDatabase;
    use WritesSpreadsheets;

    /** The columns of the teacher sample file (TeacherImportExportController::downloadFormat). */
    private const HEADINGS = ['firstname', 'lastname', 'mobile_no', 'email', 'gender', 'date_of_birth', 'address', 'district', 'region',
        'country', 'joining_date', 'employee_id', 'specialization', 'designation', 'notes'];

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class, MustBeSchoolAdmin::class]);

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('countries')->insert([
            'name' => 'Uganda', 'short_name' => 'UG', 'tel_prefix' => '256', 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->school = School::create([
            'name' => 'Teacher Import School', 'slug' => 'teacher-import-school', 'email' => 'teachers@excel.test',
            'phone' => '+256700000091', 'status' => 1, 'registration_country' => 'Uganda',
        ]);
        AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 3, 'status' => 'active']);
    }

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();
        parent::tearDown();
    }

    /** @return list<list<string>> */
    private function sampleRows(): array
    {
        return [
            self::HEADINGS,
            ['Grace', 'Apio', '0772100200', 'grace.apio@excel.test', 'female', '1990-05-10', 'Plot 1', 'Kampala', 'Central', 'Uganda', '2025-01-10', 'EMP101', 'Mathematics', 'Head Of Department', ''],
            ['Peter', 'Odongo', '0772100300', 'peter.odongo@excel.test', 'male', '1988-02-01', 'Plot 2', 'Kampala', 'Central', 'Uganda', '2025-01-10', 'EMP102', 'English', 'Bursar', ''],
        ];
    }

    public function test_every_row_of_the_sample_layout_becomes_a_teacher(): void
    {
        $this->actingAs($this->admin);

        Excel::import(new TeachersImport(null), $this->xlsxUpload($this->sampleRows()));

        $teachers = User::where('school_id', $this->school->id)->where('usergroup_id', 5)->orderBy('email')->get();
        $this->assertSame(['grace.apio@excel.test', 'peter.odongo@excel.test'], $teachers->pluck('email')->all());
        $this->assertSame(['+256772100200', '+256772100300'], $teachers->pluck('mobile_no')->all(), 'numbers use the school\'s country');
        $this->assertSame(['EMP101', 'EMP102'], $teachers->map(fn (User $t) => $t->teacherprofile()->value("employee_id"))->all());
        $this->assertSame(
            [['head_of_the_department', null], ['others', 'Bursar']],
            $teachers->map(fn (User $t) => array_values((array) $t->teacherprofile()->first(['designation', 'sub_designation'])?->only(['designation', 'sub_designation'])))->all(),
            'the sample wording is stored as its value; other text is kept under others',
        );
        $this->assertSame(2, Session::get('insertedcount'));
    }

    public function test_importing_the_same_file_twice_adds_no_one(): void
    {
        $this->actingAs($this->admin);

        Excel::import(new TeachersImport(null), $this->xlsxUpload($this->sampleRows()));
        Excel::import(new TeachersImport(null), $this->xlsxUpload($this->sampleRows()));

        $this->assertSame(2, User::where('school_id', $this->school->id)->where('usergroup_id', 5)->count());
        $this->assertSame(0, Session::get('insertedcount'));
    }

    public function test_numbers_follow_the_school_country_when_the_row_names_none(): void
    {
        DB::table("countries")->insert([
            "name" => "Kenya", "short_name" => "KE", "tel_prefix" => "254", "status" => 1, "created_at" => now(), "updated_at" => now(),
        ]);
        $this->school->update(["registration_country" => "Kenya"]);
        $this->actingAs($this->admin);
        $rows = $this->sampleRows();
        $rows[1][9] = "";
        $rows[2][9] = "Kenya";
        $rows[1][2] = "0712100200";
        $rows[2][2] = "0712100300";

        Excel::import(new TeachersImport(null), $this->xlsxUpload($rows));

        $this->assertSame(
            ["+254712100200", "+254712100300"],
            User::where("school_id", $this->school->id)->where("usergroup_id", 5)->orderBy("email")->pluck("mobile_no")->all(),
        );
    }

    public function test_a_row_that_cannot_be_read_returns_the_import_error_message(): void
    {
        $rows = $this->sampleRows();
        $rows[2][5] = 'not a date';

        $response = $this->actingAs($this->admin)
            ->from('/admin/import/teacher')
            ->post('/admin/importTeachers', ['import_file' => $this->xlsxUpload($rows, 'teachers.xlsx')]);

        $response->assertRedirect('/admin/import/teacher');
        $response->assertSessionHas('failmessage', 'Import failed due to an error. Please check your file format and try again.');
    }
}
