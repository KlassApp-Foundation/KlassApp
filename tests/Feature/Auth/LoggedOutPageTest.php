<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** After logging out, the person sees "You've logged out" once, with a way to log in again. */
class LoggedOutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_logging_out_shows_the_logged_out_page(): void
    {
        DB::table('usergroups')->upsert([['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()]], 'id');
        $user = User::factory()->create(['usergroup_id' => 5]);

        $this->actingAs($user)->post('/logout')->assertRedirect(route('logged-out'));
        $this->assertGuest();

        $this->get(route('logged-out'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee("You've logged out")
            ->assertSee('You can close this tab. To keep working, log in again.')
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_the_logged_out_page_shows_only_right_after_logging_out(): void
    {
        $this->get(route('logged-out'))->assertRedirect(route('login'));
    }
}
