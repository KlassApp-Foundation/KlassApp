<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Results\CombinedSheetPage;
use App\Services\Promotion\ClassPromotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MarksController extends Controller
{
    public function classExamOverview(Request $request, CombinedSheetPage $sheet)
    {
        $schoolId = (int) Auth::user()->school_id;
        $data = $sheet->viewData($schoolId, $request);
        // Drives the empty state: without exams the grid has nothing to show.
        $data['hasAnyExams'] = \App\Models\Academics\Exam::where('school_id', $schoolId)->exists();

        return view('admin.marks.filter', $data);
    }

    public function promoteStudents(Request $request, ClassPromotion $promotion)
    {
        $data = $request->validate([
            'sectionId' => ['required', 'integer'],
            'termId' => ['required', 'integer'],
            'examTypeId' => ['required', 'integer'],
        ]);
        $schoolId = (int) Auth::user()->school_id;
        $back = redirect()->route('admin.marks.filter', [
            'class' => $data['sectionId'], 'term' => $data['termId'], 'examType' => $data['examTypeId'],
        ]);

        try {
            $result = $promotion->promote($schoolId, (int) $data['sectionId'], (int) $data['termId'], (int) $data['examTypeId']);
        } catch (\Illuminate\Validation\ValidationException $refused) {
            return $back->with('failmessage', collect($refused->errors())->flatten()->first());
        }

        return $back->with($result->moved() > 0 ? 'successmessage' : 'failmessage', $result->summary());
    }

    public function demoteStudent()
    {
        //
    }
}
