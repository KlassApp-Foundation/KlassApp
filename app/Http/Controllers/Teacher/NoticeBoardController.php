<?php
/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */
namespace App\Http\Controllers\Teacher;

use App\Http\Resources\Teacher\Notice as NoticeResource;
use App\Http\Resources\StandardLink as StandardLinkResource;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\StandardLink;
use App\Models\Teacherlink;
use App\Models\NoticeBoard;
use App\Helpers\SiteHelper;

class NoticeBoardController extends Controller
{

    /**
     * The notices a teacher may read: the school's whole-school notices and those of the classes the
     * teacher leads or teaches, in the current academic year. Current notices only, unless
     * showExpired is set; narrowed by standardLink_id (one of those classes) and search (title).
     */
    public function list(Request $request)
    {
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $classes = $this->classIds($school_id, $academic_year->id);
        $today = date('Y-m-d');

        $notices = NoticeBoard::where('school_id', $school_id)
            ->where('academic_year_id', $academic_year->id)
            ->where(function ($q) use ($classes) {
                $q->whereNull('standardLink_id')->orWhereIn('standardLink_id', $classes);
            })
            ->where(function ($q) use ($request, $today) {
                $q->where(function ($current) use ($today) {
                    $current->where('status', 1)->where('expire_date', '>=', $today);
                });
                if ($request->showExpired == 'true') {
                    $q->orWhere(function ($expired) use ($today) {
                        $expired->where('status', 0)->where('expire_date', '<=', $today);
                    });
                }
            });

        if ($request->filled('standardLink_id')) {
            $notices->where('standardLink_id', in_array((int) $request->standardLink_id, $classes, true) ? (int) $request->standardLink_id : 0);
        }
        if ($request->filled('search')) {
            $notices->where('title', 'like', '%'.$request->search.'%');
        }

        return NoticeResource::collection($notices->orderByDesc('publish_date')->get());
    }

    /**
     * The class filter on the Notices page: the classes the teacher leads or teaches.
     */
    public function classes()
    {
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $links = StandardLink::where('school_id', $school_id)
            ->whereIn('id', $this->classIds($school_id, $academic_year->id))
            ->with('section')
            ->get();

        return ['standardLinklist' => StandardLinkResource::collection($links)];
    }

    /**
     * @return array<int, int>
     */
    private function classIds(int $school_id, int $academic_year_id): array
    {
        $led = StandardLink::where('school_id', $school_id)
            ->where('academic_year_id', $academic_year_id)
            ->where('class_teacher_id', Auth::id())
            ->pluck('id');
        $taught = Teacherlink::where('school_id', $school_id)
            ->where('academic_year_id', $academic_year_id)
            ->where('teacher_id', Auth::id())
            ->pluck('standardLink_id');

        return $led->merge($taught)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    public function index()
    {
        $query = \Request::getQueryString();

        return view('/teacher/noticeboard/index' ,['query' => $query]);
    }
}
