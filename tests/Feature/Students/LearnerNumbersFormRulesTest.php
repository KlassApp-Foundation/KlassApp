<?php

namespace Tests\Feature\Students;

use App\Http\Requests\UserProfileAddRequest;
use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\Students\LearnerNumbers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * A LIN is unique everywhere and a SchoolPay number within a school (keys on userprofiles), so the
 * student form answers a taken number with an error instead of a database error.
 */
class LearnerNumbersFormRulesTest extends TestCase
{
    use RefreshDatabase;

    private function school(string $name): School
    {
        return School::create(['name' => $name, 'slug' => 'ln-'.uniqid(), 'email' => uniqid().'@example.test']);
    }

    private function learner(School $school): User
    {
        $user = User::factory()->create(['school_id' => $school->id, 'usergroup_id' => 6]);
        Userprofile::create(['user_id' => $user->id, 'school_id' => $school->id, 'usergroup_id' => 6, 'firstname' => 'Learner', 'status' => 'active']);

        return $user;
    }

    private function errors(array $input): array
    {
        $rules = Arr::only((new UserProfileAddRequest)->rules(), ['lin', 'std_school_pay_number']);

        return Validator::make($input, $rules)->errors()->toArray();
    }

    public function test_a_taken_lin_or_schoolpay_number_is_an_error_on_the_student_form(): void
    {
        $school = $this->school('Form School');
        $other = $this->school('Other School');
        LearnerNumbers::store($this->learner($school), ['lin' => 'UGTEST00000001', 'school_pay' => '7001000001']);
        LearnerNumbers::store($this->learner($other), ['school_pay' => '7001000002']);
        $admin = User::factory()->create(['school_id' => $school->id, 'usergroup_id' => 3]);
        $this->actingAs($admin);

        $errors = $this->errors(['lin' => 'ugtest00000001', 'std_school_pay_number' => '7001000001']);
        $this->assertSame(['That LIN belongs to another learner.'], $errors['lin'] ?? null);
        $this->assertSame(['That SchoolPay number belongs to another learner in this school.'], $errors['std_school_pay_number'] ?? null);

        $this->assertSame([], $this->errors(['lin' => 'UGTEST00000009', 'std_school_pay_number' => '7001000002']), 'another school may use the same SchoolPay number');
    }
}
