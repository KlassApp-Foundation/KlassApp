<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUgSubjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function prepareForValidation():void
    {
        if(auth()->check()){
            $merge = ["school_id" => auth()->user()->school_id];
            if ($this->filled("section_id")) {
                $merge["standard_id"] = $this->bandForClass($this->input("section_id"));
            }
            $this->merge($merge);
        }
    }

    /**
     * The class's grade band (standard_id) comes from its stream, never from the browser: the current
     * year's stream when there is one, else its latest. Scoped to the signed-in school.
     */
    private function bandForClass(mixed $sectionId): ?int
    {
        if (! is_numeric($sectionId)) {
            return null;
        }
        $schoolId = (int) auth()->user()->school_id;
        $yearId = \App\Helpers\SiteHelper::getAcademicYear($schoolId)?->id;

        $link = \App\Models\StandardLink::query()
            ->where('school_id', $schoolId)
            ->where('section_id', (int) $sectionId)
            ->orderByRaw('academic_year_id = ? desc', [(int) $yearId])
            ->orderByDesc('academic_year_id')
            ->orderBy('id')
            ->first();

        return $link?->standard_id !== null ? (int) $link->standard_id : null;
    }
    public function rules(): array
    {
        $subjectId = $this->route("subject");
        return [
            'name'  => [
                "sometimes",
                "string",
                "max:255",
                "min:2",
                Rule::unique("subjects")
                      ->ignore($subjectId)
                      ->where(fn ($query) => $query
                          ->where("school_id", auth()->user()->school_id)
                          ->where("section_id", $this->input("section_id", \App\Models\Subject::query()
                              ->where("school_id", auth()->user()->school_id)->whereKey($subjectId)->value("section_id")))
                          ->whereNull("deleted_at"))
            ],
            'school_id'        => 'sometimes|nullable|exists:schools,id',
            'standard_id'      => 'sometimes|nullable|exists:standards,id',
            'section_id'       => ['sometimes', 'nullable', Rule::exists('sections', 'id')->where(fn ($query) => $query->where('school_id', auth()->user()->school_id))],
            // 'name'             => 'required|string|max:255',
            'code'             => 'nullable|string|max:255', // nullable if whole-class exam
            'type'             => 'nullable|in:core,elective',
            'status'           => 'nullable|boolean',
        ];
    }
}
