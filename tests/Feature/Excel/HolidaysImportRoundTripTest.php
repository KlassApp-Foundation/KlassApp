<?php

namespace Tests\Feature\Excel;

use App\Imports\HolidaysImport;
use App\Models\AcademicYear;
use App\Models\Events;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Tests\TestCase;

class HolidaysImportRoundTripTest extends TestCase
{
    use RefreshDatabase;
    use WritesSpreadsheets;

    private School $school;

    private AcademicYear $year;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->school = School::create([
            'name' => 'Holiday School', 'slug' => 'holiday-school',
            'email' => 'holiday@excel.test', 'phone' => '+256700000081', 'status' => 1,
        ]);
        $this->year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 3, 'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();
        parent::tearDown();
    }

    public function test_every_row_of_the_holiday_file_is_saved(): void
    {
        $this->actingAs($this->admin);

        // The same layout the holiday export writes: title, date as d-m-Y.
        $file = $this->xlsxUpload([
            ['title', 'date'],
            ['Heroes Day', '09-06-2026'],
            ['Independence Day', '09-10-2026'],
            ['Christmas Day', '25-12-2026'],
        ]);

        Excel::import(new HolidaysImport, $file);

        $saved = Events::where('school_id', $this->school->id)
            ->where('category', 'holidays')
            ->orderBy('start_date')
            ->get()
            ->map(fn (Events $e) => [$e->title, $e->start_date->format('Y-m-d'), $e->academic_year_id])
            ->all();

        $this->assertSame([
            ['Heroes Day', '2026-06-09', $this->year->id],
            ['Independence Day', '2026-10-09', $this->year->id],
            ['Christmas Day', '2026-12-25', $this->year->id],
        ], $saved);
        $this->assertSame(3, Session::get('insertedcount'));
    }

    public function test_importing_the_same_file_twice_adds_nothing(): void
    {
        $this->actingAs($this->admin);
        $rows = [['title', 'date'], ['Heroes Day', '09-06-2026'], ['Christmas Day', '25-12-2026']];

        Excel::import(new HolidaysImport, $this->xlsxUpload($rows));
        Excel::import(new HolidaysImport, $this->xlsxUpload($rows));

        $this->assertSame(2, Events::where('school_id', $this->school->id)->where('category', 'holidays')->count());
        $this->assertSame(0, Session::get('insertedcount'));
    }

    public function test_a_date_typed_as_an_excel_date_keeps_its_day(): void
    {
        $this->actingAs($this->admin);

        // A spreadsheet program stores a typed date as a serial number, not text.
        $file = $this->xlsxUpload([
            ['title', 'date'],
            ['Heroes Day', ExcelDate::PHPToExcel(new \DateTimeImmutable('2026-06-09'))],
        ]);

        Excel::import(new HolidaysImport, $file);

        $holiday = Events::where('school_id', $this->school->id)->where('category', 'holidays')->sole();
        $this->assertSame('2026-06-09', $holiday->start_date->format('Y-m-d'));
        $this->assertSame('2026-06-09', $holiday->end_date->format('Y-m-d'));
    }
}
