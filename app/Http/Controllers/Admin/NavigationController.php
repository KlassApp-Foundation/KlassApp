<?php
/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */
namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AcademicYear;
use App\Helpers\SiteHelper;

class NavigationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function list()
    {
       	$school_id = Auth::user()->school_id;

        $academic_year = AcademicYear::where('school_id',$school_id)->orderBy('name','ASC')->get();
       
        $current_year = SiteHelper::getAcademicYear($school_id);

        $array = [];

        $array['academiclist'] = $academic_year;

        $array['current_year'] = $current_year;

        return response()->json($array);
    }

    /**
     * The top-bar switch: the signed-in person views another year. It is kept in their session only,
     * so nobody else's year changes. The school's current year is set in Settings (updateStatus).
     */
    public function index(Request $request)
    {
        $school_id = Auth::user()->school_id;
        $year = AcademicYear::where('school_id', $school_id)
            ->where('id', (int) $request->input('academic_year_id'))
            ->firstOrFail();

        $current = SiteHelper::schoolCurrentYear($school_id);
        if ($current && (int) $current->id === (int) $year->id) {
            $request->session()->forget(SiteHelper::viewingYearKey($school_id));
        } else {
            $request->session()->put(SiteHelper::viewingYearKey($school_id), (int) $year->id);
        }

        return response()->json(['viewing_year' => $year->only(['id', 'name'])]);
    }
}
