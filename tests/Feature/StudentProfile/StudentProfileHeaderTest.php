<?php

namespace Tests\Feature\StudentProfile;

use App\Models\StudentParentLink;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\StudentProfileFixture;
use Tests\TestCase;

/**
 * The student profile header is the profile page header of boards C1 to C3, drawn by the one person
 * component (<x-ka-person size="header">): avatar, name and Learner badge, "KLS number · class", the
 * parent's phone, the status and two actions. The other actions sit on their cards.
 */
class StudentProfileHeaderTest extends TestCase
{
    use RefreshDatabase;
    use StudentProfileFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildStudentProfileFixture();
    }

    private function header(string $html): string
    {
        $start = strpos($html, 'data-testid="person-profile-header"');
        $this->assertNotFalse($start, 'the profile header is on the page');
        $open = strrpos(substr($html, 0, $start), '<article');
        $end = strpos($html, '</article>', $start);

        return substr($html, $open, $end - $open);
    }

    private function linkParent(?string $phone): void
    {
        $parent = User::factory()->create([
            'usergroup_id' => 7, 'school_id' => $this->school->id, 'name' => 'grace-okoro-'.uniqid(),
            'status' => 'active', 'mobile_no' => $phone,
        ]);
        Userprofile::create(['user_id' => $parent->id, 'usergroup_id' => 7, 'school_id' => $this->school->id, 'firstname' => 'Grace', 'lastname' => 'Okoro']);
        StudentParentLink::create(['school_id' => $this->school->id, 'parent_id' => $parent->id, 'student_id' => $this->student->id, 'status' => 1]);
    }

    public function test_the_header_follows_the_profile_board(): void
    {
        $this->linkParent('0772123456');

        $html = $this->actingAs($this->admin)->get('/admin/students/'.$this->student->id)->assertOk()->getContent();
        $header = $this->header($html);

        $this->assertStringContainsString('ka-person--header', $header);
        $this->assertMatchesRegularExpression('#<h1 class="ka-person__name">Amara Okoro</h1>\s*<span class="ka-person__role">Learner</span>#', $header);
        $this->assertMatchesRegularExpression('#KLS number <span\s+data-testid="student-kls"\s*>KLS0000431</span>#', $header);
        $this->assertStringContainsString('Parent: ', $header);
        $this->assertStringContainsString('data-testid="person-status"', $header);
        $this->assertStringContainsString('Message parent', $header);
        $this->assertStringContainsString('Edit details', $header);
        $this->assertSame(1, substr_count($header, 'ds-btn-primary'), 'one primary action');

        // The avatar colour is one of the four tokens, chosen from the person's id.
        $colour = ['#1E6FD9', '#15803D', '#B45309', '#334155'][$this->student->id % 4];
        $this->assertStringContainsString('background:'.$colour, $header);

        // The record actions live on their cards, not in the header.
        foreach (['action-payment', 'action-marks', 'action-attendance', 'open-deactivate'] as $hook) {
            $this->assertStringNotContainsString($hook, $header);
            $this->assertStringContainsString($hook, $html);
        }
    }

    /**
     * F4 (2026-12-10 live check): at 390 the profile tab row was cut at "F…" with no sign that it
     * scrolled. The profile now uses the Ledger tab row, which wraps, and its own copy is deleted.
     * The browser proof is e2e/polish/student-profile-tabs.spec.cjs.
     */
    public function test_F4_profile_tabs_are_the_ledger_tab_row_that_wraps(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/students/'.$this->student->id)->assertOk()->getContent();

        $this->assertStringContainsString('<nav class="ka-tabs" aria-label="Profile sections" data-testid="person-profile-tabs">', $html);
        $this->assertStringNotContainsString('sp-tabs', $html);
        $this->assertStringNotContainsString('.sp-tabs', (string) file_get_contents(public_path('css/student-profile.css')));
        $this->assertMatchesRegularExpression('/\.ka-tabs\{[^}]*flex-wrap:wrap/', (string) file_get_contents(public_path('css/ka-screen.css')));
    }

    public function test_a_learner_without_a_parent_phone_says_so(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/students/'.$this->student->id)->assertOk()->getContent();
        $header = $this->header($html);

        $this->assertStringContainsString('No phone number on file', $header);
        $this->assertStringContainsString('Add a parent', $header);
    }

    public function test_there_is_one_profile_header_and_the_old_one_is_gone(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/students/'.$this->student->id)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-testid="person-profile-header"'));
        foreach (['sp-top', 'sp-photo', 'sp-actions"', 'sp-sub'] as $old) {
            $this->assertStringNotContainsString($old, $html);
        }
        $css = file_get_contents(public_path('css/student-profile.css'));
        foreach (['.sp-top', '.sp-photo', '.sp-id', '.sp-body'] as $old) {
            $this->assertStringNotContainsString($old, $css);
        }
    }
}
