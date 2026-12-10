<?php

namespace Tests\Feature\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The migration that moves the KLS number, LIN and SchoolPay number from the class rows to the
 * learner: it copies them, stops with counts (no names) when a learner's rows disagree or two
 * learners would share a number, and rolls back to the class rows.
 */
class MoveLearnerNumbersMigrationTest extends TestCase
{
    use RefreshDatabase;

    private object $migration;

    private int $school = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migration = require database_path('migrations/2026_12_09_120000_move_learner_numbers_to_the_learner.php');
        $this->migration->down();
        $this->school = (int) DB::table('schools')->insertGetId(['name' => 'Numbers School', 'slug' => 'numbers-'.uniqid(), 'email' => 'numbers@example.test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('usergroups')->insertOrIgnore([['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()]]);
    }

    private function learner(string $name, bool $profile = true): int
    {
        $id = (int) DB::table('users')->insertGetId([
            'school_id' => $this->school, 'usergroup_id' => 6, 'name' => $name, 'email' => uniqid().'@example.test',
            'password' => 'x', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($profile) {
            DB::table('userprofiles')->insert(['user_id' => $id, 'school_id' => $this->school, 'usergroup_id' => 6, 'firstname' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $id;
    }

    private function row(int $userId, int $year, array $numbers): void
    {
        DB::table('student_academics')->insert($numbers + [
            'school_id' => $this->school, 'user_id' => $userId, 'academic_year_id' => $year, 'standardLink_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_the_numbers_move_to_the_learner_and_the_columns_go(): void
    {
        $a = $this->learner('Learner A');
        $b = $this->learner('Learner B', profile: false);
        $this->row($a, 1, ['klassapp_student_id' => 'KLS0010001', 'lin' => 'ugtest00000001', 'std_school_pay_number' => '7001000001']);
        $this->row($b, 1, ['klassapp_student_id' => 'KLS0010002', 'lin' => null, 'std_school_pay_number' => '7001000002']);

        $this->migration->up();

        $this->assertSame('KLS0010001', DB::table('users')->where('id', $a)->value('registration_number'));
        $this->assertSame('UGTEST00000001', DB::table('userprofiles')->where('user_id', $a)->value('LIN'));
        $this->assertSame('7001000001', DB::table('userprofiles')->where('user_id', $a)->value('school_pay_number'));
        $this->assertSame('KLS0010002', DB::table('users')->where('id', $b)->value('registration_number'));
        $this->assertSame('7001000002', DB::table('userprofiles')->where('user_id', $b)->value('school_pay_number'), 'a learner with no profile gets one');
        foreach (['klassapp_student_id', 'lin', 'std_school_pay_number'] as $column) {
            $this->assertFalse(Schema::hasColumn('student_academics', $column));
        }
        $this->assertTrue(Schema::hasIndex('users', 'users_registration_number_unique'));
        $this->assertTrue(Schema::hasIndex('userprofiles', 'userprofiles_lin_unique'));
        $this->assertTrue(Schema::hasIndex('userprofiles', 'userprofiles_school_pay_number_unique'));
    }

    public function test_the_same_number_on_two_years_rows_is_one_number(): void
    {
        $a = $this->learner('Learner A');
        $this->row($a, 1, ['klassapp_student_id' => 'KLS0010001', 'lin' => 'UGTEST00000001', 'std_school_pay_number' => '7001000001']);
        $this->row($a, 2, ['klassapp_student_id' => null, 'lin' => null, 'std_school_pay_number' => null]);

        $this->migration->up();

        $this->assertSame('KLS0010001', DB::table('users')->where('id', $a)->value('registration_number'));
    }

    public function test_a_learner_whose_rows_disagree_stops_the_migration_with_counts_and_changes_nothing(): void
    {
        $a = $this->learner('Learner A');
        DB::table('users')->where('id', $a)->update(['registration_number' => 'KLS0010009']);
        $this->row($a, 1, ['klassapp_student_id' => 'KLS0010001', 'lin' => 'UGTEST00000001', 'std_school_pay_number' => null]);

        try {
            $this->migration->up();
            $this->fail('the migration should stop');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('more than one KLS number: 1; more than one LIN: 0; more than one SchoolPay number: 0', $e->getMessage());
            $this->assertStringNotContainsString('Learner A', $e->getMessage(), 'counts only, no names');
        }

        $this->assertTrue(Schema::hasColumn('student_academics', 'klassapp_student_id'));
        $this->assertFalse(Schema::hasColumn('userprofiles', 'school_pay_number'));
        $this->assertSame('KLS0010009', DB::table('users')->where('id', $a)->value('registration_number'));
        $this->assertNull(DB::table('userprofiles')->where('user_id', $a)->value('LIN'));
    }

    public function test_two_learners_sharing_a_number_stop_the_migration_and_the_copy_is_undone(): void
    {
        $a = $this->learner('Learner A');
        $b = $this->learner('Learner B');
        // The same SchoolPay number in two schools is allowed; twice in one school is not.
        $this->row($a, 1, ['klassapp_student_id' => 'KLS0010001', 'lin' => null, 'std_school_pay_number' => '7001000001']);
        DB::table('userprofiles')->where('user_id', $b)->update(['LIN' => 'UGTEST00000001']);
        DB::table('userprofiles')->where('user_id', $a)->update(['LIN' => 'UGTEST00000001']);

        try {
            $this->migration->up();
            $this->fail('the migration should stop');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('KLS numbers held by more than one learner: 0; LINs: 1; SchoolPay numbers within a school: 0', $e->getMessage());
        }

        $this->assertNull(DB::table('users')->where('id', $a)->value('registration_number'), 'the copy was rolled back');
        $this->assertTrue(Schema::hasColumn('student_academics', 'klassapp_student_id'));

        DB::table('userprofiles')->where('user_id', $b)->update(['LIN' => null]);
        $this->migration->up();
        $this->assertSame('KLS0010001', DB::table('users')->where('id', $a)->value('registration_number'), 'it runs again after the stop');
    }

    public function test_blank_numbers_become_none_so_the_unique_keys_hold(): void
    {
        // users already has a (school_id, registration_number) key: blanks clash across schools.
        $a = $this->learner('Learner A');
        $this->school = (int) DB::table('schools')->insertGetId(['name' => 'Second School', 'slug' => 'second-'.uniqid(), 'email' => 'second@example.test', 'created_at' => now(), 'updated_at' => now()]);
        $b = $this->learner('Learner B');
        DB::table('users')->where('id', $a)->update(['registration_number' => '']);
        DB::table('users')->where('id', $b)->update(['registration_number' => '']);
        DB::table('userprofiles')->whereIn('user_id', [$a, $b])->update(['LIN' => '']);

        $this->migration->up();

        $this->assertSame(0, DB::table('users')->where('registration_number', '')->count());
        $this->assertSame(0, DB::table('userprofiles')->where('LIN', '')->count());
    }

    public function test_rollback_puts_each_learners_numbers_on_their_newest_class_row(): void
    {
        $a = $this->learner('Learner A');
        $this->row($a, 1, ['klassapp_student_id' => 'KLS0010001', 'lin' => 'UGTEST00000001', 'std_school_pay_number' => '7001000001']);
        $this->migration->up();
        $this->row($a, 2, []); // promotion's copy, which has no numbers

        $this->migration->down();

        $rows = DB::table('student_academics')->where('user_id', $a)->orderBy('id')->get();
        $this->assertNull($rows[0]->klassapp_student_id);
        $this->assertSame(['KLS0010001', 'UGTEST00000001', '7001000001'], [$rows[1]->klassapp_student_id, $rows[1]->lin, $rows[1]->std_school_pay_number]);
        $this->assertFalse(Schema::hasColumn('userprofiles', 'school_pay_number'));

        $this->migration->up();
        $this->assertSame('KLS0010001', DB::table('users')->where('id', $a)->value('registration_number'), 'up again after down');
    }
}
