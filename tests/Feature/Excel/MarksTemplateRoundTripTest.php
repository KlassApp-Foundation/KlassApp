<?php

namespace Tests\Feature\Excel;

use App\Exports\Marks\MarksTemplateExport;
use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\MustBeTeacher;
use App\Http\Middleware\VerifyCsrfToken;
use App\Imports\MarksSheetReader;
use App\Models\Academics\Marks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\Support\MarksImportFixture;
use Tests\TestCase;

/** The xlsx marks template goes out, is filled in a spreadsheet program, and comes back unchanged. */
class MarksTemplateRoundTripTest extends TestCase
{
    use MarksImportFixture;
    use RefreshDatabase;
    use WritesSpreadsheets;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBeTeacher::class, MustBeSchoolAdmin::class, MustBePrivilege::class]);
        $this->buildMarksImportFixture();
    }

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheets();
        parent::tearDown();
    }

    public function test_the_export_reads_back_cell_for_cell(): void
    {
        $headings = ['KLS number', 'student_name', 'Mark (out of 100, or ABS)'];
        $rows = [['KLS0000001', 'Amina Nakato', ''], ['KLS0000002', 'Brian Okello', '']];
        $info = [['Subject', 'MATHEMATICS'], ['Maximum marks', '100'], ['Template key', '7-0123456789']];

        $path = $this->xlsxFromBinary(Excel::raw(new MarksTemplateExport($headings, $rows, $info), \Maatwebsite\Excel\Excel::XLSX));

        $sheets = Excel::toArray(new MarksSheetReader, $path);
        $this->assertCount(2, $sheets);
        $this->assertSame([$headings[0], $headings[1], $headings[2]], $sheets[0][0]);
        $this->assertSame(['KLS0000001', 'Amina Nakato', null], $sheets[0][1]);
        $this->assertSame(['KLS0000002', 'Brian Okello', null], $sheets[0][2]);
        // A numeric string such as "100" is stored as a number; the importer compares it as text.
        $this->assertEquals($info, $sheets[1]);
        $this->assertSame("7-0123456789", $sheets[1][2][1], "the template key stays text");

        $book = IOFactory::load($path);
        $this->assertSame(['Marks', 'Exam info'], $book->getSheetNames());
        $this->assertTrue($book->getSheetByName('Marks')->getStyle('A1')->getFont()->getBold(), 'heading row is bold');
        $this->assertFalse($book->getSheetByName('Marks')->getStyle('A2')->getFont()->getBold());
        $this->assertTrue($book->getSheetByName('Exam info')->getStyle('A3')->getFont()->getBold(), 'labels are bold');
        $this->assertFalse($book->getSheetByName('Exam info')->getStyle('B3')->getFont()->getBold());
    }

    public function test_a_filled_xlsx_template_saves_every_mark(): void
    {
        $download = $this->actingAs($this->owner)->get(route('teacher.exam.marks.template', $this->exam));
        $download->assertOk();
        $base = $download->baseResponse;
        $bytes = $base instanceof BinaryFileResponse ? file_get_contents($base->getFile()->getPathname()) : $download->streamedContent();
        $path = $this->xlsxFromBinary($bytes);

        // Fill the mark column as a teacher would, in the downloaded file itself, and save it.
        $book = IOFactory::load($path);
        $sheet = $book->getSheetByName('Marks');
        $expected = [];
        $marks = [80, 'ABS', 59];
        foreach (range(2, $sheet->getHighestRow()) as $i => $row) {
            $sheet->setCellValue('C'.$row, $marks[$i]);
            $expected[(string) $sheet->getCell('A'.$row)->getValue()] = $marks[$i];
        }
        IOFactory::createWriter($book, 'Xlsx')->save($path);
        $this->assertCount(3, $expected, 'the template lists the three enrolled learners');

        $upload = new UploadedFile($path, 'marks.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $preview = $this->actingAs($this->owner)->post(route('teacher.exam.marks.import.preview', $this->exam), ['file' => $upload]);
        $preview->assertOk();
        $html = $preview->getContent();
        $this->assertStringNotContainsString('data-testid="marks-import-warnings"', $html, 'the Exam info sheet came back and matched this exam');
        $this->assertStringContainsString('data-testid="count-new">3<', $html);
        $this->assertStringContainsString('data-testid="count-skipped">0<', $html);
        $this->assertSame(0, Marks::count(), 'the preview saves nothing');

        preg_match('/name="token" value="([A-Za-z0-9]{40})"/', $html, $m);
        $this->actingAs($this->owner)->post(route('teacher.exam.marks.import.confirm', $this->exam), ['token' => $m[1] ?? ''])->assertRedirect();

        $this->assertSame(3, Marks::where("exam_id", $this->exam->id)->count());
        $byStudent = Marks::where('exam_id', $this->exam->id)->get()->keyBy('student_id');
        $this->assertSame(80.0, (float) $byStudent[$this->students[1]->id]->marks);
        $this->assertSame(59.0, (float) $byStudent[$this->students[3]->id]->marks);
        $this->assertTrue($this->isAbsent($byStudent[$this->students[2]->id]), 'ABS is saved as absent, not as a zero');
    }

    private function isAbsent(Marks $mark): bool
    {
        return (bool) $mark->absent;
    }
}
