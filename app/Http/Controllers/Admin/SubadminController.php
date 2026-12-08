<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\SchoolDashboardFigures;
use Illuminate\Support\Facades\Auth;

class SubadminController extends Controller
{
    /**
     * Head teacher (SchoolSubadmin) dashboard: the school dashboard (Ledger handoff section 9, D1-HT).
     */
    public function index()
    {
        try {
            $figures = app(SchoolDashboardFigures::class)->forSchool((int) Auth::user()->school_id);
        } catch (\Throwable $e) {
            report($e);
            $figures = null; // the page shows its error state
        }

        // The dashboard always shows the current year and term (board D1-HT): no year picker.
        return view('admin.subadmin.dashboard', ['figures' => $figures, 'navShowAcademicYear' => false]);
    }
}
