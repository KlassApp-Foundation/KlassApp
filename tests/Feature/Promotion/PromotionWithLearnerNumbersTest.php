<?php

namespace Tests\Feature\Promotion;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicYear;
use App\Models\ParentLinkRequest;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\DemoSchoolCommsGuard;
use App\Services\Students\LearnerNumbers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Demo\Concerns\BuildsFollowAlongSchools;
use Tests\Support\ReleasedExam;
use Tests\Support\SyntheticClass;
use Tests\TestCase;

/**
 * Promotion copies a learner's class row into next year. The KLS number, LIN and SchoolPay number
 * are unique, so they live on the learner (users.registration_number, userprofiles.LIN and
 * userprofiles.school_pay_number), not on the class row: before the move, promoting any learner
 * with one of them crashed on the copied unique value. These learners have all three.
 */
class PromotionWithLearnerNumbersTest extends TestCase
{
    use BuildsFollowAlongSchools;
    use RefreshDatabase;

    private SyntheticClass $class;

    private int $typeId;

    /** @var array<int, array{kls: ?string, lin: ?string, pay: ?string}> */
    private array $before = [];

    private bool $relaxed;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class]);
        DB::table('usergroups')->insertOrIgnore([['id' => 3, 'name' => 'SchoolAdmin', 'created_at' => now(), 'updated_at' => now()]]);
        $this->class = SyntheticClass::build(['counting_sets' => [0, 1], 'learners' => 6]);
        Userprofile::create(['user_id' => $this->class->admin->id, 'school_id' => $this->class->school->id, 'usergroup_id' => 3, 'status' => 'active']);
        $this->typeId = (int) reset($this->class->exams[1])->exam_type_id;
        $p6 = Section::create(['school_id' => $this->class->school->id, 'name' => 'P.6', 'status' => 1]);
        StandardLink::create([
            'school_id' => $this->class->school->id, 'academic_year_id' => $this->class->year->id, 'standard_id' => $this->class->standard->id,
            'section_id' => $p6->id, 'stream' => 'A', 'status' => 1,
        ]);
        AcademicYear::create([
            'school_id' => $this->class->school->id, 'name' => '2027', 'description' => 'Next year',
            'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'status' => 2,
        ]);
        ReleasedExam::release(reset($this->class->exams[1]));

        $n = 0;
        foreach ($this->class->learners as $learner) {
            $n++;
            LearnerNumbers::store($learner, ['lin' => sprintf('UGTEST%08d', $n), 'school_pay' => sprintf('70010%05d', $n)]);
            $this->before[$learner->id] = $this->numbers($learner);
        }
    }

    /** @return array{kls: ?string, lin: ?string, pay: ?string} */
    private function numbers(User $learner): array
    {
        $learner = User::query()->with('userprofile')->findOrFail($learner->id);

        return ['kls' => LearnerNumbers::kls($learner), 'lin' => LearnerNumbers::lin($learner), 'pay' => LearnerNumbers::schoolPay($learner)];
    }

    private function promote()
    {
        return $this->actingAs($this->class->admin)->post('/admin/promotion', [
            'sectionId' => $this->class->section->id, 'termId' => $this->class->term->id, 'examTypeId' => $this->typeId,
        ]);
    }

    public function test_promotion_succeeds_for_learners_with_a_kls_number_a_lin_and_a_schoolpay_number(): void
    {
        $count = count($this->class->learners);
        foreach ($this->before as $numbers) {
            $this->assertNotNull($numbers['kls']);
            $this->assertNotNull($numbers['lin']);
            $this->assertNotNull($numbers['pay']);
        }

        $this->promote()->assertSessionHasNoErrors()
            ->assertSessionHas('successmessage', fn ($m) => str_contains($m, "{$count} learners promoted to P.6 for 2027."));

        $next = AcademicYear::query()->where('school_id', $this->class->school->id)->where('name', '2027')->value('id');
        $this->assertSame($count, StudentAcademic::query()->where('academic_year_id', $next)->count());
        $this->assertSame($count, StudentAcademic::query()->where('academic_year_id', $this->class->year->id)->count(), 'this year\'s rows stay');
        foreach (['klassapp_student_id', 'lin', 'std_school_pay_number'] as $column) {
            $this->assertFalse(Schema::hasColumn('student_academics', $column), "next year's row has no {$column}: the number is on the learner");
        }
    }

    public function test_every_number_is_unchanged_after_promotion(): void
    {
        $this->promote()->assertSessionHasNoErrors();

        foreach ($this->class->learners as $learner) {
            $this->assertSame($this->before[$learner->id], $this->numbers($learner));
            $this->assertSame($learner->id, LearnerNumbers::learnerByKls($this->before[$learner->id]['kls'])?->id);
            $this->assertSame($learner->id, LearnerNumbers::learnerByLin($this->before[$learner->id]['lin'])?->id);
            $this->assertSame($learner->id, LearnerNumbers::learnerBySchoolPay($this->before[$learner->id]['pay'])?->id);
        }
    }

    private function whatsapp(string $phone, string $text)
    {
        config([
            'services.whatsapp.verify_signature' => false,
            'services.whatsapp.replies_enabled' => true,
            'services.whatsapp.demo_only_recipients' => false,
        ]);
        DemoSchoolCommsGuard::flushCache();
        Cache::flush();
        if (! isset($this->relaxed)) {
            $this->relaxDeliveryLog(); // the test schema's status CHECK refuses inbound rows, as in the other WhatsApp tests
            $this->relaxed = true;
        }
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.out']]], 200)]);
        $wa = ltrim($phone, '+');

        return $this->call('POST', '/api/whatsapp/inbound', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['entry' => [['changes' => [['value' => [
            'contacts' => [['profile' => ['name' => 'Guardian'], 'wa_id' => $wa]],
            'messages' => [['from' => $wa, 'id' => 'wamid.in.'.uniqid(), 'type' => 'text', 'text' => ['body' => $text]]],
        ]]]]]]));
    }

    public function test_a_parent_sending_the_kls_number_or_the_schoolpay_code_on_whatsapp_still_finds_the_learner(): void
    {
        $this->promote()->assertSessionHasNoErrors();
        [$first, $second] = array_values($this->class->learners);

        $this->whatsapp('+256700910001', $this->before[$first->id]['kls'])->assertOk();
        $this->assertSame($first->id, (int) ParentLinkRequest::query()->where('phone', '+256700910001')->value('suggested_student_id'));

        $this->whatsapp('+256700910002', $this->before[$second->id]['pay'])->assertOk();
        // A SchoolPay code links the number straight away (no request) to the learner's school, and says so.
        $linked = \App\Models\WhatsAppUser::query()->where('phone', '+256700910002')->firstOrFail();
        $this->assertSame((int) $this->class->school->id, (int) $linked->school_id);
        $reply = (string) DB::table('message_delivery_log')->where('phone', 'like', '%700910002')->latest('id')->value('content_preview');
        $this->assertStringContainsString('has been linked to', $reply);
        $this->assertStringContainsString((string) $this->class->school->name, $reply);
    }

    public function test_the_schoolpay_webhook_still_finds_the_learner_by_payment_code(): void
    {
        $this->promote()->assertSessionHasNoErrors();
        $learner = array_values($this->class->learners)[0];
        $this->class->school->forceFill(['school_pay_webhook_enabled' => false])->save();

        $found = $this->postJson('/api/schoolpay/webhook', ['payment' => [
            'studentPaymentCode' => $this->before[$learner->id]['pay'], 'schoolpayReceiptNumber' => 'RCPT-LN-1', 'amount' => '1000',
        ]]);
        $unknown = $this->postJson('/api/schoolpay/webhook', ['payment' => [
            'studentPaymentCode' => '7009999999', 'schoolpayReceiptNumber' => 'RCPT-LN-2', 'amount' => '1000',
        ]]);

        $found->assertOk();
        $this->assertStringContainsString('webhook not enabled', $found->getContent(), 'the code found the learner and so the school');
        $this->assertStringContainsString('not enrolled', $unknown->getContent());
    }
}
