<?php

namespace App\Services\Marks;

use App\Services\Results\ResultsPolicy;

/**
 * The one counting rule of the marks entry sheet (Ledger handoff, section 3). Every learner is in exactly
 * one of five groups: saved (0 to 100, confirmed by the server), no mark (a dash saved on purpose), not
 * saved yet (typed, not confirmed), above 100 (invalid) and not entered. Total adds saved marks only;
 * Average is Total divided by every learner, rounded half up once. A dash, not entered, not saved yet and
 * above 100 all count as 0, so the Average is the same before and after submit.
 *
 * The sheet's script (public/js/marks-entry.js) applies the same rule while the teacher types, before
 * the server has the marks; MarkSheetCountTest and the marks-entry browser spec hold both to the same
 * handoff figures.
 */
final class MarkSheetCount
{
    public const SAVED = 'saved';

    public const NO_MARK = 'no_mark';

    public const NOT_SAVED_YET = 'not_saved_yet';

    public const ABOVE_100 = 'above_100';

    public const NOT_ENTERED = 'not_entered';

    /**
     * @param  list<array{state: string, mark?: float|int|string|null}>  $rows
     * @return array{saved: int, no_mark: int, not_saved_yet: int, above_100: int, not_entered: int, learners: int, total: float, average: int}
     */
    public static function count(array $rows): array
    {
        $counts = [self::SAVED => 0, self::NO_MARK => 0, self::NOT_SAVED_YET => 0, self::ABOVE_100 => 0, self::NOT_ENTERED => 0];
        $total = 0.0;
        foreach ($rows as $row) {
            $state = $row['state'];
            if (! array_key_exists($state, $counts)) {
                throw new \InvalidArgumentException("Unknown mark state {$state}");
            }
            $counts[$state]++;
            if ($state === self::SAVED) {
                $total += (float) ($row['mark'] ?? 0);
            }
        }
        $learners = count($rows);

        return $counts + [
            'learners' => $learners,
            'total' => $total,
            'average' => $learners > 0 ? (int) ResultsPolicy::roundTo($total / $learners) : 0,
        ];
    }

    /**
     * "51 saved · 2 no mark · Total 3,522 · Average 66 across 53". Groups with no learners are left out.
     *
     * @param  array{saved: int, no_mark: int, not_saved_yet: int, above_100: int, not_entered: int, learners: int, total: float, average: int}  $c
     */
    public static function statusLine(array $c): string
    {
        $parts = [];
        if ($c['saved'] > 0) {
            $parts[] = $c['saved'].' saved';
        }
        if ($c['no_mark'] > 0) {
            $parts[] = $c['no_mark'].' no mark';
        }
        if ($c['not_saved_yet'] > 0) {
            $parts[] = $c['not_saved_yet'].' not saved yet';
        }
        if ($c['above_100'] > 0) {
            $parts[] = $c['above_100'].' above 100';
        }
        if ($c['not_entered'] > 0) {
            $parts[] = $c['not_entered'].' not entered (count as 0)';
        }
        $parts[] = 'Total '.self::number($c['total']);
        $parts[] = 'Average '.$c['average'].' across '.$c['learners'];

        return implode(' · ', $parts);
    }

    /** "Total 3,522 · Average 66 across 53 learners" (the footer figures). */
    public static function figures(array $c): string
    {
        return 'Total '.self::number($c['total']).' · Average '.$c['average'].' across '.$c['learners'].' '.($c['learners'] === 1 ? 'learner' : 'learners');
    }

    /** Whole marks print whole; a total with a half mark keeps one decimal. */
    public static function number(float $value): string
    {
        $rounded = round($value, 1, PHP_ROUND_HALF_UP);

        return fmod($rounded, 1.0) === 0.0 ? number_format($rounded, 0) : number_format($rounded, 1);
    }
}
