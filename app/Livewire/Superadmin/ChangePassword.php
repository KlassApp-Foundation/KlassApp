<?php

namespace App\Livewire\Superadmin;

use Livewire\Component;
use App\Models\User;
use Hash;
use Auth;
use App\Traits\LogActivity;
use App\Traits\Common;
use Jantinnerezo\LivewireAlert\LivewireAlert;

class ChangePassword extends Component
{	
	use LogActivity, Common;

	use LivewireAlert;

	public $old_password;

	public $new_password;

	public $confirm_password;

	protected function rules(): array
	{
		return [
			'old_password' => 'required',
			'new_password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults()],
			'confirm_password' => 'required|same:new_password',
		];
	}

	public function submitPassword()
	{	
		$this->validate();

		$user = User::find(Auth::id());
        $hashedPassword = $user->password;

        if (!Hash::check($this->old_password, $hashedPassword))
		{
			$this->addError('old_password','Old Password is wrong');
            return false;
		}

        if($hashedPassword!='')
        { 
            // Same service as every other role: this device stays signed in, others are signed out.
            app(\App\Services\AccountPasswordService::class)->change(Auth::user(), (string) $this->new_password);

            $this->alert('success', 'Password changed successfully');       
        } 
        else
        {
        	$this->alert('error', 'Failed to change password. Try again');    
        }

        $this->old_password = '';
        $this->new_password = '';
        $this->confirm_password = '';

        return back();
	}

    public function render()
    {
        return view('livewire.superadmin.change-password');
    }
}
