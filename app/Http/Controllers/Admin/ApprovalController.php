<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\LessonPlan;
use App\Models\ParentLinkRequest;
use App\Models\Task;
use App\Models\TeacherLeaveApplication;
use App\Services\Approvals\ApprovalDecisionService;
use App\Services\Approvals\ApprovalInbox;
use App\States\Approval\Pending;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovalController extends Controller
{
    public function __construct(
        protected ApprovalDecisionService $decisions,
    ) {}

    public function inbox(Request $request)
    {
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $school = $user->school;
        $show = ApprovalInbox::showKey($request->query('show'));

        $approvals = Approval::with(['approvable', 'requester', 'reviewer'])
            ->where('state', Pending::class)
            ->whereHas('approvable', function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $rows = $approvals->map(fn (Approval $approval) => ApprovalInbox::rowFor($approval));

        // Board order: link and change requests first, then the staff types.
        $rows = $rows->sortBy(fn (array $row) => $row['sort_group'])->values();

        $open = null;
        if ($request->filled('approval')) {
            $openApproval = $approvals->firstWhere('id', (int) $request->query('approval'));
            if ($openApproval !== null) {
                $open = ApprovalInbox::detailFor($openApproval, $request->boolean('decline'));
            }
        }

        $counts = ApprovalInbox::countsFor($rows);

        return view('admin.approvals.inbox', [
            'rows'          => $show === 'all' ? $rows : $rows->where('kind', $show)->values(),
            'show'          => $show,
            'options'       => ApprovalInbox::showOptions($counts),
            'counts'        => $counts,
            'oldest'        => $approvals->min('created_at'),
            'school'        => $school,
            'open'          => $open,
        ]);
    }

    public function approve(Request $request, Approval $approval)
    {
        $approval->loadMissing('approvable');

        if ($approval->approvable instanceof ParentLinkRequest) {
            $request->validate([
                'comments' => 'nullable|string|max:1000',
                'matched_student_id' => 'required|integer|exists:users,id',
            ]);
        } else {
            $request->validate(['comments' => 'nullable|string|max:1000']);
        }

        // The decision itself is shared with the WhatsApp link request cards.
        $decision = $this->decisions->approve(
            $approval,
            Auth::user(),
            $request->filled('matched_student_id') ? (int) $request->input('matched_student_id') : null,
            $request->comments,
        );

        return $this->backToInbox($request, $decision->ok ? 'success' : 'error', $decision->message);
    }

    public function reject(Request $request, Approval $approval)
    {
        // The dialog's JS fills `comments`; without it the reason fields carry it.
        $comments = trim((string) $request->input('comments'));
        if ($comments === '') {
            $comments = trim((string) $request->input('reason_text'));
        }
        if ($comments === '') {
            $pick = (string) $request->input('reason_pick');
            $comments = ApprovalInbox::LINK_REASONS[$pick] ?? $pick;
        }
        $request->merge(['comments' => $comments]);
        $request->validate(['comments' => 'required|string|max:1000']);

        $decision = $this->decisions->reject($approval, Auth::user(), $comments);

        return $this->backToInbox($request, $decision->ok ? 'success' : 'error', $decision->message);
    }

    /**
     * Back to the filtered inbox (never to the opened-request dialog the form
     * was posted from), with the decision surfaced as a flash toast.
     */
    private function backToInbox(Request $request, string $key, string $message)
    {
        return redirect()
            ->route('admin.approvals.inbox', ['show' => ApprovalInbox::showKey($request->input('show'))])
            ->with($key, $message);
    }
}
