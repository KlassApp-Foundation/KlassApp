<?php

namespace Tests\Unit\Marks;

use App\Services\Marks\MarkSheetCount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The five states of the marks entry sheet, with the handoff's own figures (53 learners).
 */
class MarkSheetCountTest extends TestCase
{
    /** @return list<array{state: string, mark?: float|int}> */
    private static function rows(array $savedMarks, int $noMark = 0, int $notSavedYet = 0, int $above = 0, int $notEntered = 0): array
    {
        $rows = [];
        foreach ($savedMarks as $mark) {
            $rows[] = ['state' => MarkSheetCount::SAVED, 'mark' => $mark];
        }
        foreach ([[MarkSheetCount::NO_MARK, $noMark], [MarkSheetCount::NOT_SAVED_YET, $notSavedYet], [MarkSheetCount::ABOVE_100, $above], [MarkSheetCount::NOT_ENTERED, $notEntered]] as [$state, $n]) {
            for ($i = 0; $i < $n; $i++) {
                $rows[] = ['state' => $state, 'mark' => 88];
            }
        }

        return $rows;
    }

    /** Marks that add up to $total over $n learners. */
    private static function marksSumming(int $n, int $total): array
    {
        $base = intdiv($total, $n);
        $marks = array_fill(0, $n, $base);
        $marks[0] += $total - $base * $n;

        return $marks;
    }

    public static function handoffStates(): array
    {
        return [
            'empty' => [self::rows([], 0, 0, 0, 53), '53 not entered (count as 0) · Total 0 · Average 0 across 53'],
            'typing' => [self::rows(self::marksSumming(5, 373), 1, 1, 0, 46), '5 saved · 1 no mark · 1 not saved yet · 46 not entered (count as 0) · Total 373 · Average 7 across 53'],
            'error' => [self::rows(self::marksSumming(50, 3465), 2, 0, 1), '50 saved · 2 no mark · 1 above 100 · Total 3,465 · Average 65 across 53'],
            'saved' => [self::rows(self::marksSumming(51, 3522), 2), '51 saved · 2 no mark · Total 3,522 · Average 66 across 53'],
            'offline' => [self::rows(self::marksSumming(48, 3338), 2, 3), '48 saved · 2 no mark · 3 not saved yet · Total 3,338 · Average 63 across 53'],
        ];
    }

    #[DataProvider('handoffStates')]
    public function test_the_status_line_matches_the_handoff_for_each_state(array $rows, string $expected): void
    {
        $count = MarkSheetCount::count($rows);

        $this->assertSame(53, $count['learners']);
        $this->assertSame(53, $count['saved'] + $count['no_mark'] + $count['not_saved_yet'] + $count['above_100'] + $count['not_entered'], 'every learner is in exactly one group');
        $this->assertSame($expected, MarkSheetCount::statusLine($count));
    }

    public function test_total_counts_saved_marks_only_and_average_divides_by_every_learner(): void
    {
        // A typed-but-unsaved 88, an above-100 mark and a dash add nothing; the divisor stays 4.
        $count = MarkSheetCount::count([
            ['state' => MarkSheetCount::SAVED, 'mark' => 70],
            ['state' => MarkSheetCount::NOT_SAVED_YET, 'mark' => 88],
            ['state' => MarkSheetCount::ABOVE_100, 'mark' => 157],
            ['state' => MarkSheetCount::NO_MARK],
        ]);

        $this->assertSame(70.0, $count['total']);
        $this->assertSame(18, $count['average'], '70 / 4 = 17.5, rounded half up once');
        $this->assertSame('Total 70 · Average 18 across 4 learners', MarkSheetCount::figures($count));
    }

    public function test_the_average_is_the_same_before_and_after_submit(): void
    {
        // At submit nothing that was not entered gains a value: it stays 0, so the figure does not move.
        $before = MarkSheetCount::count(self::rows(self::marksSumming(5, 373), 1, 0, 0, 47));
        $after = MarkSheetCount::count(self::rows(self::marksSumming(5, 373), 48));

        $this->assertSame($before['average'], $after['average']);
        $this->assertSame($before['total'], $after['total']);
    }

    public function test_a_half_mark_total_keeps_one_decimal(): void
    {
        $count = MarkSheetCount::count([['state' => MarkSheetCount::SAVED, 'mark' => 70.5], ['state' => MarkSheetCount::SAVED, 'mark' => 1000]]);

        $this->assertSame('Total 1,070.5 · Average 535 across 2 learners', MarkSheetCount::figures($count));
    }
}
