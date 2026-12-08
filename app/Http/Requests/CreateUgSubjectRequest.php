<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateUgSubjectRequest extends FormRequest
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
            $this->merge([
                "school_id" => auth()->user()->school_id,
                "academic_year_id" => \App\Helpers\SiteHelper::getAcademicYear(auth()->user()->school_id)?->id,
                "standard_id" => $this->bandForClass($this->input("section_id")),
            ]);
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
        return [
            'name'  => [
                "required",
                "string",
                "max:255",
                "min:2",
                // One name per class (the database key is school, section, name): rule 5.
                Rule::unique("subjects")->where(fn ($query) => $query
                    ->where("school_id", auth()->user()->school_id)
                    ->where("section_id", $this->input("section_id"))
                    ->whereNull("deleted_at")),
            ],
            'school_id'        => 'required|exists:schools,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'section_id'       => ['required', Rule::exists('sections', 'id')->where(fn ($query) => $query->where('school_id', auth()->user()->school_id))],
            'standard_id'      => 'required|exists:standards,id',
            // 'name'             => 'required|string|max:255',
            'code'             => 'nullable|string|max:255', // nullable if whole-class exam
            'type'             => 'nullable|in:core,elective',
            'status'           => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'standard_id.required' => 'This class has no stream yet. Add a stream to the class in Classes first.',
            'name.unique' => 'This class already has a subject with that name.',
        ];
    }
}
