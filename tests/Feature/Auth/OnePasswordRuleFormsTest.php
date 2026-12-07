<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\RegisterRequest;
use App\Livewire\Superadmin\Academics\AdminForm;
use App\Livewire\Superadmin\ChangePassword;
use App\Models\Plan;
use App\Models\User;
use App\Models\EarlyAccessRequest;
use App\Services\SchoolInviteService;
use App\Services\Superadmin\CoAdminService;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Register, the school invite claim and the superadmin password forms use the one
 * password rule (Password::defaults(): at least 8 characters and not in a known breach).
 */
class OnePasswordRuleFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->upsert([
            ['id' => 1, 'name' => 'siteadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'coadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
    }

    private function everyPasswordIsBreached(): void
    {
        $this->app->instance(UncompromisedVerifier::class, new class implements UncompromisedVerifier
        {
            public function verify($data)
            {
                return false;
            }
        });
    }

    private function superadmin(): User
    {
        return User::factory()->create(['usergroup_id' => 1, 'password' => Hash::make('current-pass-1')]);
    }

    public function test_register_refuses_a_breached_password(): void
    {
        $this->everyPasswordIsBreached();

        $rules = ['password' => (new RegisterRequest)->rules()['password']];
        $data = ['password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1'];

        $this->assertTrue(Validator::make($data, $rules)->fails());
    }

    public function test_the_school_invite_claim_refuses_a_breached_password(): void
    {
        $this->everyPasswordIsBreached();
        Plan::create(['name' => 'growth', 'display_name' => 'Growth', 'cycle' => 30, 'amount' => 35, 'is_active' => 1, 'order' => 2]);
        $request = EarlyAccessRequest::create([
            'school_name' => 'Rule Test Primary', 'contact_name' => 'Test Contact', 'contact_role' => 'Head Teacher',
            'email' => 'rule-claim@school.test', 'phone' => '0701234567', 'country' => 'Uganda',
            'approx_students' => 100, 'consented_at' => now(),
        ]);
        ['token' => $token] = SchoolInviteService::issue($request, $this->superadmin());

        $this->post(route('school-invite.claim', $token), [
            'name' => 'Test Contact', 'phone' => '0701234567',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'rule-claim@school.test']);
    }

    public function test_a_new_co_admin_needs_at_least_eight_characters(): void
    {
        $this->actingAs($this->superadmin());

        $this->expectException(ValidationException::class);
        app(CoAdminService::class)->create(['name' => 'Co Admin', 'email' => 'co@admin.test', 'password' => 'short7x']);
    }

    public function test_a_co_admin_password_change_refuses_a_breached_password(): void
    {
        $this->actingAs($this->superadmin());
        $co = app(CoAdminService::class)->create(['name' => 'Co Admin', 'email' => 'co2@admin.test', 'password' => 'long-enough-1']);
        $this->everyPasswordIsBreached();

        $this->expectException(ValidationException::class);
        app(CoAdminService::class)->update((int) $co->id, ['name' => 'Co Admin', 'email' => 'co2@admin.test', 'password' => 'long-enough-2']);
    }

    public function test_the_superadmin_change_password_needs_at_least_eight_characters(): void
    {
        $user = $this->superadmin();

        Livewire::actingAs($user)
            ->test(ChangePassword::class)
            ->set('old_password', 'current-pass-1')
            ->set('new_password', 'short7x')
            ->set('confirm_password', 'short7x')
            ->call('submitPassword')
            ->assertHasErrors(['new_password']);

        $this->assertTrue(Hash::check('current-pass-1', $user->fresh()->password));
    }

    public function test_a_new_school_admin_refuses_a_breached_password(): void
    {
        $this->everyPasswordIsBreached();

        Livewire::actingAs($this->superadmin())
            ->test(AdminForm::class, ['id' => 1])
            ->set('segment', 'create')
            ->set('usergroup', 3)
            ->set('name', 'School Admin')
            ->set('email', 'school-admin@rule.test')
            ->set('mobile', '+256700000123')
            ->set('password', 'long-enough-1')
            ->set('confirm_password', 'long-enough-1')
            ->call('submitAdmin')
            ->assertHasErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'school-admin@rule.test']);
    }
}
