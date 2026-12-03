<?php

namespace Tests\Support;

use Illuminate\Support\Carbon;

/**
 * Pins the clock for tests whose fixtures describe a fixed school calendar
 * (the 2026 academic year, Term 3 from 1 September to 18 December 2026).
 * Without it, code that reads now() falls outside those dates once the real
 * calendar moves past them, and the test fails for no reason of its own.
 * The instant is fixed and set in Kampala time (AGENTS.md rule 42).
 */
trait FixedSchoolDate
{
    public const FIXED_SCHOOL_NOW = '2026-11-16 09:00:00';

    protected function pinSchoolDate(): void
    {
        $this->travelTo(Carbon::parse(self::FIXED_SCHOOL_NOW, 'Africa/Kampala'));
    }
}
