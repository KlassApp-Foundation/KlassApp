<?php

namespace Tests\Feature\Auth;

use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Web log in takes an email or a phone number, nothing else. A phone number without a country
 * code is read with the school's country. When one phone number and password match accounts in
 * more than one school, the person chooses the school after the password is right.
 */
class LogInWithEmailOrPhoneTest extends TestCase
{
    use RefreshDatabase;

    private const FAILED = "Those details don't match our records.";

    private School $uganda;

    private School $kenya;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->uganda = $this->school('Hill Primary', 'Uganda', '0000000301');
        $this->kenya = $this->school('Lake Academy', 'Kenya', '0000000302');
    }

    private function school(string $name, string $country, string $phone): School
    {
        return School::create([
            'name' => $name, 'slug' => str($name)->slug()->value(), 'email' => str($name)->slug()->value().'@phone-login.test',
            'phone' => $phone, 'status' => 1, 'registration_country' => $country, 'toshi_enabled' => 0,
        ]);
    }

    private function account(School $school, string $email, ?string $mobile, string $password = 'right-password', int $group = 5): User
    {
        $user = User::create([
            'school_id' => $school->id, 'usergroup_id' => $group, 'name' => 'Phone Person', 'email' => $email,
            'password' => bcrypt($password), 'status' => 'active', 'email_verified' => 1,
        ]);
        $user->forceFill(['mobile_no' => $mobile])->saveQuietly();
        Userprofile::create([
            'user_id' => $user->id, 'school_id' => $school->id, 'usergroup_id' => $group,
            'firstname' => 'Phone', 'lastname' => 'Person', 'status' => 'active',
        ]);

        return $user->fresh();
    }

    /** @return array<string, string> */
    private function errors(): array
    {
        return collect(session('errors')?->getBag('default')->toArray() ?? [])->map(fn ($m) => $m[0])->all();
    }

    public function test_an_email_logs_in(): void
    {
        $user = $this->account($this->uganda, 'teacher@phone-login.test', '0772000001');

        $this->post('/login', ['email' => 'teacher@phone-login.test', 'password' => 'right-password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_local_phone_number_is_read_with_the_schools_country(): void
    {
        $ugandan = $this->account($this->uganda, 'ug@phone-login.test', '+256772000002');
        $kenyan = $this->account($this->kenya, 'ke@phone-login.test', '+254722000003');

        $this->post('/login', ['email' => '0772 000 002', 'password' => 'right-password'])->assertRedirect();
        $this->assertAuthenticatedAs($ugandan);
        $this->post('/logout');

        $this->post('/login', ['email' => '0722000003', 'password' => 'right-password'])->assertRedirect();
        $this->assertAuthenticatedAs($kenyan);
    }

    public function test_a_phone_number_with_its_country_code_logs_in(): void
    {
        $kenyan = $this->account($this->kenya, 'ke@phone-login.test', '0722000004');

        $this->post('/login', ['email' => '+254 722 000 004', 'password' => 'right-password'])->assertRedirect();
        $this->assertAuthenticatedAs($kenyan);
    }

    public function test_a_wrong_password_for_a_phone_number_gives_the_one_message(): void
    {
        $this->account($this->uganda, 'ug@phone-login.test', '0772000005');

        $this->post('/login', ['email' => '0772000005', 'password' => 'wrong-password']);
        $this->assertGuest();
        $this->assertSame(['email' => self::FAILED], $this->errors());
    }

    public function test_a_registration_number_no_longer_logs_in(): void
    {
        $user = $this->account($this->uganda, 'pupil@phone-login.test', null);
        $user->forceFill(['registration_number' => 'KLS1234567'])->saveQuietly();

        $this->post('/login', ['email' => 'KLS1234567', 'password' => 'right-password']);
        $this->assertGuest();
        $this->assertSame(['email' => self::FAILED], $this->errors());
    }

    public function test_a_number_used_at_two_schools_asks_which_school_only_after_the_right_password(): void
    {
        $this->account($this->uganda, 'one@phone-login.test', '+256772000006');
        $this->account($this->uganda, 'two@phone-login.test', '+256772000006');

        // Wrong password: the same message as any other failure, and no school is named.
        $this->post('/login', ['email' => '0772000006', 'password' => 'wrong-password'])->assertRedirect();
        $this->assertGuest();
        $this->assertSame(['email' => self::FAILED], $this->errors());
        $this->get('/login/school')->assertRedirect(route('login'));

        $this->post('/login', ['email' => '0772000006', 'password' => 'right-password'])
            ->assertRedirect(route('login.choose-school'));
        $this->assertGuest();
    }

    public function test_the_chosen_school_is_the_account_that_logs_in(): void
    {
        $other = School::create([
            'name' => 'River College', 'slug' => 'river-college', 'email' => 'river@phone-login.test',
            'phone' => '0000000303', 'status' => 1, 'registration_country' => 'Uganda', 'toshi_enabled' => 0,
        ]);
        $first = $this->account($this->uganda, 'one@phone-login.test', '+256772000007');
        $second = $this->account($other, 'two@phone-login.test', '0772000007', 'right-password', 7);
        $this->account($other, 'three@phone-login.test', '0772000007', 'another-password');

        $this->post('/login', ['email' => '+256772000007', 'password' => 'right-password'])
            ->assertRedirect(route('login.choose-school'));

        $page = $this->get('/login/school')->assertOk();
        $page->assertSee('Choose your school')->assertSee('Hill Primary')->assertSee('River College');
        $page->assertDontSee('three@phone-login.test');
        $this->assertSame(2, substr_count($page->getContent(), 'name="account"'), 'only the accounts whose password matched');

        $this->post('/login/school', ['account' => $second->id])->assertRedirect();
        $this->assertAuthenticatedAs($second);
        $this->assertNotSame($first->id, auth()->id());
    }

    public function test_a_choice_outside_the_list_or_after_ten_minutes_goes_back_to_log_in(): void
    {
        $this->account($this->uganda, 'one@phone-login.test', '+256772000008');
        $this->account($this->uganda, 'two@phone-login.test', '+256772000008');
        $stranger = $this->account($this->kenya, 'stranger@phone-login.test', '0722000008');

        $this->post('/login', ['email' => '0772000008', 'password' => 'right-password']);
        $this->post('/login/school', ['account' => $stranger->id])->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', ['email' => '0772000008', 'password' => 'right-password']);
        $this->travel(11)->minutes();
        $this->get('/login/school')->assertRedirect(route('login'));
        $this->post('/login/school', ['account' => User::where('email', 'one@phone-login.test')->value('id')])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_log_in_form_asks_for_an_email_or_phone_number(): void
    {
        $page = $this->get('/login')->assertOk();
        $page->assertSee('Email or phone number')
            ->assertSee('Use the email or phone number your school has for you.')
            ->assertSee('autocomplete="username"', false);
    }
}
