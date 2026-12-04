<?php

namespace Tests\Feature\Excel;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Writes a real .xlsx file to disk and reads one back, so tests go through the Excel libraries. */
trait WritesSpreadsheets
{
    /** @var list<string> */
    private array $spreadsheetFiles = [];

    /**
     * @param  list<list<mixed>>  $rows  the first row is the heading row
     */
    protected function xlsxUpload(array $rows, string $name = 'upload.xlsx'): UploadedFile
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'ka-xlsx').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($path);
        $this->spreadsheetFiles[] = $path;

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    protected function xlsxFromBinary(string $binary): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ka-xlsx').'.xlsx';
        file_put_contents($path, $binary);
        $this->spreadsheetFiles[] = $path;

        return $path;
    }

    protected function tearDownSpreadsheets(): void
    {
        foreach ($this->spreadsheetFiles as $path) {
            @unlink($path);
        }
        $this->spreadsheetFiles = [];
    }
}
