<?php

namespace Tests\Feature\Reports;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\ReportGeneration;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ReleasedExam;
use Tests\Support\SyntheticClass;
use Tests\TestCase;

/**
 * The Report cards page says report cards are built from released marks only. A class and term with
 * nothing released gives no card: the learner card, the whole-class PDF and the class zip are refused
 * with a message. Once a set is released, the card prints.
 */
class ReportCardsNeedReleasedMarksTest extends TestCase
{
    use RefreshDatabase;

    private SyntheticClass $class;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class]);
        $this->class = SyntheticClass::build(['learners' => 3, 'counting_sets' => [1]]);
        DB::table('usergroups')->insertOrIgnore([
            ['id' => 3, 'name' => 'SchoolAdmin', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $this->class->school->id, 'status' => 'active']);
        Userprofile::create(['user_id' => $this->admin->id, 'school_id' => $this->class->school->id, 'usergroup_id' => 3, 'status' => 'active']);
    }

    /** @return array<string, string> */
    private function urls(): array
    {
        $link = $this->class->link->id;
        $learner = array_values($this->class->learners)[0]->id;

        return [
            'learner card preview' => "/admin/reports/cards/{$link}/student/{$learner}/preview",
            'learner card download' => "/admin/reports/cards/{$link}/student/{$learner}/download",
            'whole-class pdf' => "/admin/reports/cards/merged/{$link}",
            'class zip' => "/admin/reports/cards/download/{$link}",
        ];
    }

    public function test_a_term_with_nothing_released_gives_no_report_card(): void
    {
        foreach ($this->urls() as $name => $url) {
            $response = $this->actingAs($this->admin)->from('/admin/reports/cards')->get($url);
            $this->assertNotSame('application/pdf', $response->headers->get('Content-Type'), "{$name} must not print unreleased marks");
            $response->assertRedirect('/admin/reports/cards');
            $response->assertSessionHas('failmessage', 'No marks are released for this class and term yet. Report cards are built from released marks only.');
        }
        $this->assertSame(0, ReportGeneration::query()->count(), 'no class zip is queued');
    }

    public function test_a_refusal_opened_directly_lands_on_the_report_cards_page_and_does_not_loop(): void
    {
        foreach ($this->urls() as $name => $url) {
            // Opened from the address bar: no referrer. The second open has the same URL as the session's
            // previous page, which is where a back() redirect would send it again.
            foreach ([1, 2] as $open) {
                $response = $this->actingAs($this->admin)->get($url);
                $response->assertRedirect('/admin/reports/cards');
                $this->assertNotSame(url($url), $response->headers->get('Location'), "{$name} open {$open} redirects to itself");
                $response->assertSessionHas('failmessage', 'No marks are released for this class and term yet. Report cards are built from released marks only.');
            }
        }
    }

    public function test_the_card_prints_once_a_set_is_released(): void
    {
        foreach ($this->class->exams as $perSubject) {
            ReleasedExam::release(reset($perSubject));
        }

        $urls = $this->urls();
        $this->actingAs($this->admin)->get($urls['learner card download'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
