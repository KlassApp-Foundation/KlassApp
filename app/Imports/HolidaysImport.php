<?php

namespace App\Imports;

use App\Helpers\SiteHelper;
use App\Models\Events;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class HolidaysImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void
    {
        $insertedcount = 0;

        try {
            $school_id = Auth::user()->school_id;
            $academic_year = SiteHelper::getAcademicYear($school_id);

            foreach ($rows as $row) {
                $date = $this->day($row['date'] ?? null);
                if (empty($row['title'] ?? null) || $date === null) {
                    continue;
                }

                $event = Events::where([
                    ['school_id', $school_id],
                    ['academic_year_id', $academic_year->id],
                    ['select_type', 'school'],
                    ['category', 'holidays'],
                    ['title', $row['title']],
                    ['start_date', $date.' 00:00:00'],
                ])->first();

                if (! $event) {
                    Events::newHoliday((int) $school_id, (int) $academic_year->id, (string) $row['title'], $date)->save();

                    $insertedcount++;
                }
            }
        } catch (Exception $e) {
            Log::warning('Holiday import stopped: '.$e->getMessage());
        }

        Session::put('insertedcount', $insertedcount);
    }

    /** A date cell as Y-m-d: text such as 25-12-2026 (the export's format) or a spreadsheet date number. */
    private function day(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
        }
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        $time = strtotime(trim($value));

        return $time === false ? null : date('Y-m-d', $time);
    }
}
