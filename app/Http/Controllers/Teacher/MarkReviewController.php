<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Academics\Exam;
use App\Models\User;
use App\Services\ExamAuthorization;
use App\Services\Marks\MarkReviewSheet;
use Illuminate\Support\Facades\Auth;

/**
 * The class teacher's review of one submitted subject (Ledger handoff, section 5).
 * Approve and send back post to ExamMarksSubmissionController, the one implementation both roles use.
 */
class MarkReviewController extends Controller
{
    public function show(Exam $exam, MarkReviewSheet $sheet, ExamAuthorization $authorization)
    {
        $viewer = Auth::user();
        abort_unless($viewer instanceof User, 403);
        // Another school's exam does not exist for this teacher (rule 41).
        abort_if((int) $exam->school_id !== (int) $viewer->school_id, 404);
        abort_unless($authorization->isClassTeacherForExam($viewer, $exam), 403, 'You can only review marks for the class you head.');

        return view('teacher.marks.review', ['exam' => $exam] + $sheet->build($exam, $viewer));
    }
}
