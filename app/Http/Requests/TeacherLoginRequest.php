<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use App\Models\School;
use App\Models\User;
use Hash;

class TeacherLoginRequest extends FormRequest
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
        $this->user = User::findBySubmittedPhone((string) $this->input('email'), 'Uganda', 5);

        Validator::extend('check_school', function ($attribute, $value, $parameters, $validator) 
        {
            $user = $this->user;
            $school = School::IsActive($user->school_id)->exists();

            if($school == FALSE)
            { 
                return FALSE;
            }
            else
            {
                return TRUE;
            }      
        });

        Validator::extend('check_status', function ($attribute, $value, $parameters, $validator) 
        {
            $user = $this->user;
            if ($user!=null) 
            {
                if ($user->status == 'active') 
                {
                    return true;
                }
                else
                {
                    return false;
                }
            }
        });

        Validator::extend('check_exit', function ($attribute, $value, $parameters, $validator) 
        {    
            $user = $this->user;
            if ($user!=null) 
            {
                if ($user->status == 'exit') 
                {
                    return false;
                }
                else
                {
                    return true;
                }
            }
        });

        // The password is checked first, and an unknown number costs the same one hash check, so
        // the reply and its timing say nothing about whether the number has an account. The
        // account's state (school, exited, suspended) is only told after the password matched.
        Validator::extend('check_password', function ($attribute, $value, $parameters, $validator)
        {
            static $unusable = null;
            $unusable ??= Hash::make(\Illuminate\Support\Str::random(40));
            $plain = (string) request('password');
            $usable = $this->user !== null && $plain !== '' && ! \App\Support\PendingPassword::isUnset($this->user);
            $matches = Hash::check($plain, $usable ? (string) $this->user->password : $unusable);

            return $usable && $matches;
        });

        Validator::extend('check_usergroup_id', function ($attribute, $value, $parameters, $validator) 
        {
            $user = $this->user;
            if ($user!=null) 
            {
                if ($user->usergroup_id == 5) 
                {
                    return true;
                }
                return false;
            }
        });

        Validator::extend('check_device_id', function ($attribute, $value, $parameters, $validator) 
        {
            if ($user!=null) 
            {
                if ($this->user->device_id == null) 
                {
                    return true;
                }
                return false;
            }
        });

        $rules =
        [
             'email'     => 'bail|required|check_password|check_school|check_exit|check_status|check_usergroup_id',
            'password'  => 'required',
            //'device_id' =>'required|check_device_id',
        ];

        return $rules;
    }

    public function messages()
    {
        $messages =
        [
            'email.check_school'            =>  'Contact School for more Details',
            'email.check_status'            =>  'User Account Suspended. Please Contact School',
            'email.check_exit'              =>  'You have exited this school',
            'email.check_password'          =>  "That phone number and password don't match.",
            'email.check_usergroup_id'      =>  'Invalid Usergroup',
            'password.required'             =>  'Password is required',
            'device_id.check_device_id'     =>  'Your account is currently logged onto another device. Please log out of the other device or contact your administrator ',
        ];

        return $messages;
    }
}