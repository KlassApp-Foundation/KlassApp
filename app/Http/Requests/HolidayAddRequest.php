<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Helpers\SiteHelper;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;

class HolidayAddRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = ['count' => 'required|integer|min:1|max:100'];

        for($i=0 ; $i<Request('count') ; $i++)
        {  
            Validator::extend('check_date',function($attribute,$value,$parameters,$validator)
            { 
                $school_id = Auth::user()->school_id;
                $academic_year = SiteHelper::getAcademicYear($school_id);
                if ($academic_year === null) {
                    return false;
                }

                if( $value >= date('Y-m-d',strtotime($academic_year->start_date)) && ( $value <= date('Y-m-d',strtotime($academic_year->end_date)) ) )
                {
                    return true;
                }
                return false;
            });

            Validator::extend('check_title',function($attribute,$value,$parameters,$validator)
            {
                return preg_match('/^[A-Za-z_~\-!@#\$%\^&*.,:(\)\s]+$/', $value);
            });

            $rules['date'.$i]   =   'required|check_date';
            $rules['title'.$i]  =   'required|check_title';
        }

        return $rules;
    }

    public function messages()
    {
        $messages = ['count.*' => 'Add at least one holiday.'];
        for($i=0 ; $i < Request('count') ; $i++)
        {
            $messages['date'.$i.'.required']     =   'Date is required';
            $messages['date'.$i.'.check_date']   =   $this->dateRangeMessage();

            $messages['title'.$i.'.required']    =   'Title is required';
            $messages['title'.$i.'.check_title'] =   'Use letters and simple punctuation in the title.';
        }

        return $messages;
    }

    private function dateRangeMessage(): string
    {
        $year = SiteHelper::getAcademicYear((int) Auth::user()->school_id);
        if ($year === null) {
            return 'Set up the academic year before adding holidays.';
        }

        return 'Choose a date in this academic year ('.date('d M Y', strtotime($year->start_date)).' to '.date('d M Y', strtotime($year->end_date)).').';
    }

    /**
     * The form treats every answer as a success and reloads the page (axios validateStatus is
     * null), so the reason is also kept for the reloaded page: nothing was saved, row by row.
     */
    protected function failedValidation(ValidatorContract $validator)
    {
        $lines = [];
        foreach ($validator->errors()->messages() as $field => $messages) {
            $row = preg_match('/\d+$/', $field, $m) === 1 ? (int) $m[0] + 1 : 0;
            $lines[$row][] = $messages[0];
        }
        ksort($lines);
        $text = collect($lines)->map(fn ($messages, $row) => ($row > 0 ? 'Row '.$row.': ' : '').implode(' ', array_unique($messages)))->implode(' ');
        session()->flash('failmessage', 'Nothing was saved. '.$text);

        parent::failedValidation($validator);
    }
}
