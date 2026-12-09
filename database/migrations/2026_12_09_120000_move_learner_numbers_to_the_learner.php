<?php

/**
 * SPDX-License-Identifier: MIT
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A learner's KLS number, LIN and SchoolPay number move from the year's class row
 * (student_academics) to the learner, so promotion can copy a class row into the next year:
 * - KLS number: users.registration_number (already holds it), now unique across all schools;
 * - LIN: userprofiles.LIN, unique;
 * - SchoolPay number: userprofiles.school_pay_number (new), unique within a school.
 * The three columns are then dropped from student_academics.
 *
 * Before anything changes, the copy is checked: when one learner's rows (or the row and the
 * learner) hold different values, or two learners would hold the same number, the migration stops
 * with counts per number and changes nothing. MySQL commits DDL implicitly, so every ALTER runs
 * outside the copy transaction, and every step checks first, so the migration is safe to run again
 * after a stop. Take a database backup before running it.
 */
return new class extends Migration
{
    private const SA = 'student_academics';

    public function up(): void
    {
        $saHasNumbers = Schema::hasColumn(self::SA, 'klassapp_student_id');
        $plan = ['values' => [], 'conflicts' => ['kls' => 0, 'lin' => 0, 'pay' => 0]];

        if ($saHasNumbers) {
            $plan = $this->plan();
            $this->stopOnConflicts($plan);
        }

        if (! Schema::hasColumn('userprofiles', 'school_pay_number')) {
            Schema::table('userprofiles', function (Blueprint $table) {
                $table->string('school_pay_number', 64)->nullable()->after('LIN');
            });
        }

        DB::transaction(function () use ($saHasNumbers, $plan) {
            // A blank number is no number: the new unique keys allow many NULLs, not many ''.
            DB::table('users')->where('registration_number', '')->update(['registration_number' => null]);
            DB::table('userprofiles')->where('LIN', '')->update(['LIN' => null]);
            if ($saHasNumbers) {
                $this->copy($plan);
            }
            $this->stopOnDuplicates();
        });

        if (! Schema::hasIndex('users', 'users_registration_number_unique')) {
            Schema::table('users', fn (Blueprint $t) => $t->unique('registration_number', 'users_registration_number_unique'));
        }
        if (! Schema::hasIndex('userprofiles', 'userprofiles_lin_unique')) {
            Schema::table('userprofiles', fn (Blueprint $t) => $t->unique('LIN', 'userprofiles_lin_unique'));
        }
        if (! Schema::hasIndex('userprofiles', 'userprofiles_school_pay_number_unique')) {
            Schema::table('userprofiles', fn (Blueprint $t) => $t->unique(['school_id', 'school_pay_number'], 'userprofiles_school_pay_number_unique'));
        }

        // The school_id foreign key may be using the (school_id, std_school_pay_number) key as its
        // index: give school_id its own index before that key is dropped.
        if (! Schema::hasIndex(self::SA, 'student_academics_school_id_index')) {
            Schema::table(self::SA, fn (Blueprint $t) => $t->index('school_id', 'student_academics_school_id_index'));
        }
        foreach ([
            'student_academics_school_id_std_school_pay_number_unique' => 'dropUnique',
            'student_academics_lin_unique' => 'dropUnique',
            'student_academics_klassapp_student_id_unique' => 'dropUnique',
            'student_academics_klassapp_student_id_index' => 'dropIndex',
        ] as $index => $drop) {
            if (Schema::hasIndex(self::SA, $index)) {
                Schema::table(self::SA, fn (Blueprint $t) => $t->{$drop}($index));
            }
        }
        foreach (['klassapp_student_id', 'lin', 'std_school_pay_number'] as $column) {
            if (Schema::hasColumn(self::SA, $column)) {
                Schema::table(self::SA, fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }

    public function down(): void
    {
        foreach (['lin', 'std_school_pay_number', 'klassapp_student_id'] as $column) {
            if (! Schema::hasColumn(self::SA, $column)) {
                Schema::table(self::SA, fn (Blueprint $t) => $t->string($column, $column === 'klassapp_student_id' ? 20 : 255)->nullable());
            }
        }

        // Each learner's numbers go back on their newest class row only, because the columns are
        // unique there.
        DB::transaction(function () {
            $newest = DB::table(self::SA)->whereNull('deleted_at')->groupBy('user_id')->selectRaw('user_id, MAX(id) as id')->pluck('id', 'user_id');
            DB::table('users')->join(self::SA, 'users.id', '=', self::SA.'.user_id')
                ->leftJoin('userprofiles', 'userprofiles.user_id', '=', 'users.id')
                ->select('users.id', 'users.registration_number', 'userprofiles.LIN', 'userprofiles.school_pay_number')
                ->distinct()->orderBy('users.id')
                ->chunk(500, function ($learners) use ($newest) {
                    foreach ($learners as $l) {
                        $rowId = $newest[$l->id] ?? null;
                        if ($rowId === null) {
                            continue;
                        }
                        DB::table(self::SA)->where('id', $rowId)->update([
                            'klassapp_student_id' => $this->clean($l->registration_number),
                            'lin' => $this->clean($l->LIN),
                            'std_school_pay_number' => $this->clean($l->school_pay_number),
                        ]);
                    }
                });
        });

        if (! Schema::hasIndex(self::SA, 'student_academics_lin_unique')) {
            Schema::table(self::SA, fn (Blueprint $t) => $t->unique('lin', 'student_academics_lin_unique'));
        }
        if (! Schema::hasIndex(self::SA, 'student_academics_school_id_std_school_pay_number_unique')) {
            Schema::table(self::SA, fn (Blueprint $t) => $t->unique(['school_id', 'std_school_pay_number'], 'student_academics_school_id_std_school_pay_number_unique'));
        }
        if (! Schema::hasIndex(self::SA, 'student_academics_klassapp_student_id_unique')) {
            Schema::table(self::SA, fn (Blueprint $t) => $t->unique('klassapp_student_id', 'student_academics_klassapp_student_id_unique'));
        }
        if (! Schema::hasIndex(self::SA, 'student_academics_klassapp_student_id_index')) {
            Schema::table(self::SA, fn (Blueprint $t) => $t->index('klassapp_student_id', 'student_academics_klassapp_student_id_index'));
        }
        if (Schema::hasIndex(self::SA, 'student_academics_school_id_index')) {
            Schema::table(self::SA, fn (Blueprint $t) => $t->dropIndex('student_academics_school_id_index'));
        }

        // MySQL lets the userprofiles.school_id foreign key use the (school_id, school_pay_number)
        // key and drops its own index: give school_id an index of its own before that key goes.
        if (Schema::hasIndex('userprofiles', 'userprofiles_school_pay_number_unique') && ! $this->otherIndexLeadsWith('userprofiles', 'school_id', 'userprofiles_school_pay_number_unique')) {
            Schema::table('userprofiles', fn (Blueprint $t) => $t->index('school_id', 'userprofiles_school_id_index'));
        }
        foreach (['userprofiles_school_pay_number_unique', 'userprofiles_lin_unique'] as $index) {
            if (Schema::hasIndex('userprofiles', $index)) {
                Schema::table('userprofiles', fn (Blueprint $t) => $t->dropUnique($index));
            }
        }
        if (Schema::hasColumn('userprofiles', 'school_pay_number')) {
            Schema::table('userprofiles', fn (Blueprint $t) => $t->dropColumn('school_pay_number'));
        }
        if (Schema::hasIndex('users', 'users_registration_number_unique')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropUnique('users_registration_number_unique'));
        }
    }

    /**
     * For each learner with a number on any class row (deleted rows too): the one value per number,
     * or the conflicts.
     *
     * @return array{values: array<int, array{kls: ?string, lin: ?string, pay: ?string}>, conflicts: array{kls: int, lin: int, pay: int}}
     */
    private function plan(): array
    {
        $values = [];
        $seen = [];
        DB::table(self::SA)
            ->where(fn ($q) => $q->whereNotNull('klassapp_student_id')->orWhereNotNull('lin')->orWhereNotNull('std_school_pay_number'))
            ->select('id', 'user_id', 'klassapp_student_id', 'lin', 'std_school_pay_number')
            ->orderBy('id')
            ->chunk(1000, function ($rows) use (&$seen) {
                foreach ($rows as $r) {
                    foreach (['kls' => strtoupper((string) $r->klassapp_student_id), 'lin' => strtoupper((string) $r->lin), 'pay' => (string) $r->std_school_pay_number] as $key => $value) {
                        $value = $this->clean($value);
                        if ($value !== null) {
                            $seen[(int) $r->user_id][$key][$value] = true;
                        }
                    }
                }
            });

        $conflicts = ['kls' => 0, 'lin' => 0, 'pay' => 0];
        $current = DB::table('users')->leftJoin('userprofiles', 'userprofiles.user_id', '=', 'users.id')
            ->whereIn('users.id', array_keys($seen))
            ->select(array_merge(['users.id', 'users.registration_number', 'userprofiles.LIN'],
                Schema::hasColumn('userprofiles', 'school_pay_number') ? ['userprofiles.school_pay_number'] : []))
            ->get()->keyBy('id');

        foreach ($seen as $userId => $numbers) {
            $have = $current->get($userId);
            $row = ['kls' => null, 'lin' => null, 'pay' => null];
            foreach (['kls' => 'registration_number', 'lin' => 'LIN', 'pay' => 'school_pay_number'] as $key => $column) {
                $found = array_keys($numbers[$key] ?? []);
                $existing = $have === null ? null : $this->clean($key === 'pay' ? ($have->{$column} ?? null) : strtoupper((string) ($have->{$column} ?? '')));
                if ($existing !== null) {
                    $found = array_values(array_unique(array_merge([$existing], $found)));
                }
                if (count($found) > 1) {
                    $conflicts[$key]++;
                } elseif (count($found) === 1) {
                    $row[$key] = $found[0];
                }
            }
            $values[$userId] = $row;
        }

        return ['values' => $values, 'conflicts' => $conflicts];
    }

    /** @param array{conflicts: array{kls: int, lin: int, pay: int}} $plan */
    private function stopOnConflicts(array $plan): void
    {
        $c = $plan['conflicts'];
        if (array_sum($c) > 0) {
            throw new RuntimeException(sprintf(
                'Learner numbers disagree between a learner\'s rows, so nothing was changed. Learners with more than one KLS number: %d; more than one LIN: %d; more than one SchoolPay number: %d.',
                $c['kls'], $c['lin'], $c['pay'],
            ));
        }
    }

    /** @param array{values: array<int, array{kls: ?string, lin: ?string, pay: ?string}>} $plan */
    private function copy(array $plan): void
    {
        foreach ($plan['values'] as $userId => $v) {
            if ($v['kls'] !== null) {
                DB::table('users')->where('id', $userId)->update(['registration_number' => $v['kls']]);
            }
            if ($v['lin'] === null && $v['pay'] === null) {
                continue;
            }
            $profile = DB::table('userprofiles')->where('user_id', $userId)->orderByRaw('deleted_at IS NULL DESC')->orderByDesc('id')->first();
            $set = array_filter(['LIN' => $v['lin'], 'school_pay_number' => $v['pay']], fn ($x) => $x !== null);
            if ($profile !== null) {
                DB::table('userprofiles')->where('id', $profile->id)->update($set);
            } else {
                $user = DB::table('users')->where('id', $userId)->first(['school_id', 'usergroup_id']);
                DB::table('userprofiles')->insert($set + [
                    'user_id' => $userId, 'school_id' => $user->school_id, 'usergroup_id' => $user->usergroup_id ?: 6,
                    'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    /** Two learners would share a number that must be unique: stop with counts. */
    private function stopOnDuplicates(): void
    {
        $kls = DB::table('users')->whereNotNull('registration_number')
            ->groupBy('registration_number')->havingRaw('COUNT(*) > 1')->select('registration_number')->get()->count();
        $lin = DB::table('userprofiles')->whereNotNull('LIN')
            ->groupBy('LIN')->havingRaw('COUNT(*) > 1')->select('LIN')->get()->count();
        $pay = Schema::hasColumn('userprofiles', 'school_pay_number')
            ? DB::table('userprofiles')->whereNotNull('school_pay_number')->groupBy('school_id', 'school_pay_number')->havingRaw('COUNT(*) > 1')->select('school_id', 'school_pay_number')->get()->count()
            : 0;
        if ($kls + $lin + $pay > 0) {
            throw new RuntimeException(sprintf(
                'Two learners would share a number, so the copy was undone. KLS numbers held by more than one learner: %d; LINs: %d; SchoolPay numbers within a school: %d.',
                $kls, $lin, $pay,
            ));
        }
    }

    /** Whether an index other than $except starts with $column. */
    private function otherIndexLeadsWith(string $table, string $column, string $except): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['name'] !== $except && ($index['columns'][0] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
};
