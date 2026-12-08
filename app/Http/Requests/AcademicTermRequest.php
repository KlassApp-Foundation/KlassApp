<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicTermRequest extends FormRequest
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
            // The form's year, else the current year (status 1), never a description text.
            "academic_year_id" => $this->filled("academic_year_id")
                ? (int) $this->input("academic_year_id")
                : \App\Helpers\SiteHelper::getAcademicYear(auth()->user()->school_id)?->id,
          ]);
       }
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['starts_on' => 'start date', 'ends_on' => 'end date', 'academic_year_id' => 'academic year'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['ends_on.after_or_equal' => 'The end date must be on or after the start date.'];
    }

    public function rules(): array
    {
        return [
            "name" => [
                "required",
                "string",
                "max:255",
                // A name is unique within one year: 2027 has its own Term I.
                Rule::unique("academic_terms")->where(fn ($query) => $query
                    ->where("school_id", auth()->user()->school_id)
                    ->where("academic_year_id", $this->input("academic_year_id"))),
            ],
            "school_id" => "required|exists:schools,id",
            "academic_year_id" => [
                "required",
                Rule::exists("academic_years", "id")->where(fn ($query) => $query->where("school_id", auth()->user()->school_id)),
            ],
            "starts_on"  =>"nullable|date",
            "ends_on"    =>"nullable|date|after_or_equal:starts_on"
        ];
    }
}
