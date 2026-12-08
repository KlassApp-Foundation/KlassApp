<?php

namespace App\Http\Controllers\Admin\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicTermRequest;
use App\Http\Requests\UpdateAcademicTermRequest;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Helpers\SiteHelper;
use App\Models\Standard;
use App\Services\Setup\CurrentTermService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AcademicTermController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * The year the page works on: ?year= when it is one of the school's years, else the current year
     * (academic_years.status = 1, SiteHelper::getAcademicYear), never a description text.
     */
    private function chosenYear(Request $request): ?AcademicYear
    {
        $schoolId = (int) Auth::user()->school_id;
        if ($request->filled('year')) {
            return AcademicYear::query()->where('school_id', $schoolId)->whereKey((int) $request->input('year'))->firstOrFail();
        }

        return SiteHelper::getAcademicYear($schoolId);
    }

    /**
     * Term names to offer: the pattern the school already uses (Term I or Term 1), three of them,
     * without the names this year already has (standing rule 17: prefilled, still editable).
     *
     * @return list<string>
     */
    private function suggestedNames(?AcademicYear $year, ?AcademicTerm $editing = null): array
    {
        $schoolId = (int) Auth::user()->school_id;
        $existing = AcademicTerm::query()->where('school_id', $schoolId)->pluck('name')->map(fn ($name) => trim((string) $name));
        $roman = $existing->contains(fn ($name) => (bool) preg_match('/^Term\s+I{1,3}$/i', $name));
        $names = $roman ? ['Term I', 'Term II', 'Term III'] : ['Term 1', 'Term 2', 'Term 3'];

        $taken = $year === null ? collect() : AcademicTerm::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $year->id)
            ->when($editing !== null, fn ($query) => $query->whereKeyNot($editing->id))
            ->pluck('name')
            ->map(fn ($name) => strtolower(trim((string) $name)));

        $offered = array_values(array_filter($names, fn ($name) => ! $taken->contains(strtolower($name))));
        if ($editing !== null && ! in_array($editing->name, $offered, true)) {
            array_unshift($offered, (string) $editing->name);
        }

        return $offered;
    }

    private function formData(Request $request, ?AcademicTerm $editing = null): array
    {
        $schoolId = (int) Auth::user()->school_id;
        $year = $editing !== null
            ? AcademicYear::query()->where('school_id', $schoolId)->whereKey($editing->academic_year_id)->first()
            : $this->chosenYear($request);

        return [
            'terms' => $this->suggestedNames($year, $editing),
            'years' => AcademicYear::query()->where('school_id', $schoolId)->orderByDesc('start_date')->get(),
            'yr' => $year?->id,
        ];
    }

    public function index(Request $request)
    {
        $school_id = (int) Auth::user()->school_id;
        $academic_year = $this->chosenYear($request);

        $terms = $academic_year === null ? collect() : AcademicTerm::query()
            ->where('school_id', $school_id)
            ->where('academic_year_id', $academic_year->id)
            ->orderByRaw('starts_on is null')
            ->orderBy('starts_on')
            ->orderBy('id')
            ->get();

        return view("admin.school.term.index", compact("academic_year", "terms"));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        return view("admin.school.term.create-term", $this->formData($request));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AcademicTermRequest $request)
    {
        $validated = $request->validated();
        // "Make current" is the only way a term becomes current; a new term is next, or last when it has ended.
        $ended = ! empty($validated['ends_on']) && \Illuminate\Support\Carbon::parse($validated['ends_on'])->endOfDay()->isPast();
        $term = AcademicTerm::create($validated + ['status' => $ended ? 'last' : 'next']);

        return redirect()->route("admin.academic-term", ['year' => $term->academic_year_id])
            ->with("successmessage", "{$term->name} added.");
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, AcademicTerm $term)
    {
        abort_unless((int) $term->school_id === (int) Auth::user()->school_id, 404);

        return view("admin.school.term.create-term", array_merge(
            $this->formData($request, $term),
            ["new_term" => $term]
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAcademicTermRequest $request, string $term)
    {
        //
        $school_id = Auth::user()->school_id;
        $validated = $request->validated();
        AcademicTerm::where("id", $term)->where("school_id", $school_id)->update($validated);
        return redirect()->route("admin.academic-term")
                         ->with("successmessage", "Updated Academic Term of id $term !");
    }

    /** Asks "make this the current term?" before anything changes. */
    public function confirmCurrent(string $termId, CurrentTermService $service)
    {
        $plan = $service->plan((int) Auth::user()->school_id, (int) $termId);
        abort_unless($plan['found'], 404);

        return view('admin.school.term.make-current', ['term' => $plan['term'], 'demote' => $plan['demote'], 'alreadyCurrent' => $plan['already_current']]);
    }

    public function makeCurrent(Request $request, string $termId, CurrentTermService $service)
    {
        $request->validate(['confirm' => ['accepted']]);

        $plan = $service->apply((int) Auth::user()->school_id, (int) $termId, (int) Auth::id(), 'screen');
        abort_if($plan === null, 404);

        $message = $plan['already_current']
            ? $plan['term']->name.' is already the current term.'
            : $plan['term']->name.' is now the current term.';

        return redirect()->route('admin.academic-term')->with('successmessage', $message);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $termId)
    {
        //
        // dd($termId);
        $school_id = Auth::user()->school_id;
        AcademicTerm::where("school_id", $school_id)->where("id", $termId)->delete();
        return redirect()->route("admin.academic-term")->with("successmessage", "Academic Term Deleted!");
    }
}
