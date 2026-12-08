<?php

namespace Tests\Feature\Auth;

use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A failed log in gives one message until the password is right: an unknown address, a wrong
 * password and a wrong password for a suspended, exited or closed-school account read the same,
 * and each costs one password check. Only after the right password does the person learn why the
 * account cannot log in. Web log in and the parent and teacher app log ins.
 */
class LogInErrorsAreConsistentTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_WEB = "Those details don't match our records.";

    private const GENERIC_APP = "That phone number and password don't match.";

    private School $open;

    private School $closed;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->open = $this->school('open', 1);
        $this->closed = $this->school('closed', 0);
    }

    private function school(string $slug, int $status): School
    {
        return School::create([
            'name' => "Consistent {$slug}", 'slug' => "consistent-{$slug}", 'email' => "{$slug}@consistent.test",
            'phone' => $status ? '0000000201' : '0000000202', 'status' => $status, 'registration_country' => 'Uganda', 'toshi_enabled' => 0,
        ]);
    }

    private function account(string $email, string $profileStatus, ?School $school = null, int $group = 5, string $mobile = '0711000001'): User
    {
        $school ??= $this->open;
        $userStatus = $profileStatus === 'inactive' ? 'inactive' : $profileStatus;
        $user = User::create([
            'school_id' => $school->id, 'usergroup_id' => $group, 'name' => 'Consistent Person', 'email' => $email,
            'password' => bcrypt('right-password'), 'status' => $userStatus, 'email_verified' => 1,
        ]);
        $user->forceFill(['mobile_no' => $mobile, 'status' => $userStatus])->saveQuietly();
        Userprofile::create([
            'user_id' => $user->id, 'school_id' => $school->id, 'usergroup_id' => $group,
            'firstname' => 'Consistent', 'lastname' => 'Person', 'status' => $profileStatus,
        ]);

        return $user->fresh();
    }

    /** @return array<string, string> every error message of the failed web log in */
    private function webErrors(string $email, string $password): array
    {
        $response = $this->post('/login', ['email' => $email, 'password' => $password]);
        $this->assertGuest();

        return collect(session('errors')?->getBag('default')->toArray() ?? [])->map(fn ($m) => $m[0])->all();
    }

    public function test_web_log_in_gives_one_message_for_every_wrong_password(): void
    {
        $this->account('suspended@consistent.test', 'inactive');
        $this->account('exited@consistent.test', 'exit');
        $this->account('closed@consistent.test', 'active', $this->closed);
        $this->account('fine@consistent.test', 'active');

        foreach (['nobody@consistent.test', 'fine@consistent.test', 'suspended@consistent.test', 'exited@consistent.test', 'closed@consistent.test'] as $email) {
            $this->assertSame(['email' => self::GENERIC_WEB], $this->webErrors($email, 'wrong-password'), $email);
        }
    }

    public function test_web_log_in_tells_the_account_state_after_the_right_password(): void
    {
        $this->account('suspended@consistent.test', 'inactive');
        $this->account('exited@consistent.test', 'exit');
        $this->account('closed@consistent.test', 'active', $this->closed);

        $this->assertSame(['email' => 'You are suspended by site admin'], $this->webErrors('suspended@consistent.test', 'right-password'));
        $this->assertSame(['email' => 'You have exited this school'], $this->webErrors('exited@consistent.test', 'right-password'));
        $this->assertSame(['password' => 'Invalid Credentials.You are not in this school'], $this->webErrors('closed@consistent.test', 'right-password'));
    }

    public function test_web_log_in_checks_a_password_once_for_an_unknown_address(): void
    {
        $checks = 0;
        $real = $this->app['hash'];
        $counting = \Mockery::mock($real);
        $counting->shouldReceive('check')->andReturnUsing(function (...$args) use ($real, &$checks) {
            $checks++;

            return $real->check(...$args);
        });
        Hash::swap($counting);

        $this->assertSame(['email' => self::GENERIC_WEB], $this->webErrors('nobody@consistent.test', 'wrong-password'));
        $this->assertSame(1, $checks, 'an unknown address costs one password check, like a wrong password');
    }

    public function test_web_log_in_still_works_with_the_right_password(): void
    {
        $user = $this->account('fine@consistent.test', 'active');

        $this->post('/login', ['email' => 'fine@consistent.test', 'password' => 'right-password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    /** @return array{0: int, 1: string} status and first error of the app log in */
    private function appLogin(string $path, string $phone, string $password): array
    {
        $response = $this->postJson($path, ['email' => $phone, 'password' => $password, 'device_id' => 'consistent-device']);

        return [$response->status(), (string) ($response->json('errors.email.0') ?? $response->json('message'))];
    }

    public function test_parent_app_log_in_gives_one_message_until_the_password_is_right(): void
    {
        $this->account('p-suspended@consistent.test', 'inactive', null, 7, '0711000011');
        $this->account('p-exited@consistent.test', 'exit', null, 7, '0711000012');

        foreach (['0711000099', '0711000011', '0711000012'] as $phone) {
            $this->assertSame([422, self::GENERIC_APP], $this->appLogin('/api/parent/login', $phone, 'wrong-password'), $phone);
        }

        $this->assertSame([422, 'User Account Suspended. Please Contact School'], $this->appLogin('/api/parent/login', '0711000011', 'right-password'));
        $this->assertSame([422, 'You have exited this school'], $this->appLogin('/api/parent/login', '0711000012', 'right-password'));
    }

    public function test_teacher_app_log_in_gives_one_message_until_the_password_is_right(): void
    {
        $this->account('t-suspended@consistent.test', 'inactive', null, 5, '0711000021');
        $this->account('t-closed@consistent.test', 'active', $this->closed, 5, '0711000022');

        foreach (['0711000098', '0711000021', '0711000022'] as $phone) {
            $this->assertSame([422, self::GENERIC_APP], $this->appLogin('/api/teacher/login', $phone, 'wrong-password'), $phone);
        }

        $this->assertSame([422, 'User Account Suspended. Please Contact School'], $this->appLogin('/api/teacher/login', '0711000021', 'right-password'));
        $this->assertSame([422, 'Contact School for more Details'], $this->appLogin('/api/teacher/login', '0711000022', 'right-password'));
    }
}
