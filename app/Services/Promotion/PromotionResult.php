<?php

namespace App\Services\Promotion;

/** What one class promotion did: real counts, and every learner it could not move with the reason. */
class PromotionResult
{
    public int $promoted = 0;

    public int $repeated = 0;

    /** @var list<array{name: string, reason: string}> */
    public array $notMoved = [];

    public function __construct(
        public readonly string $className,
        public readonly ?string $nextClassName,
        public readonly string $nextYearName,
    ) {
    }

    public function promoted(): void
    {
        $this->promoted++;
    }

    public function repeated(): void
    {
        $this->repeated++;
    }

    public function notMoved(string $name, string $reason): void
    {
        $this->notMoved[] = ['name' => $name, 'reason' => $reason];
    }

    public function moved(): int
    {
        return $this->promoted + $this->repeated;
    }

    /** The sentence the admin sees after promoting. */
    public function summary(): string
    {
        if ($this->moved() === 0 && $this->notMoved === []) {
            return "No learners are left in {$this->className} to promote. They may already be in {$this->nextYearName}.";
        }

        $parts = [];
        if ($this->promoted > 0 || $this->repeated === 0 && $this->notMoved === []) {
            $parts[] = $this->promoted === 1
                ? "1 learner promoted to {$this->nextClassName} for {$this->nextYearName}."
                : "{$this->promoted} learners promoted to {$this->nextClassName} for {$this->nextYearName}.";
        }
        if ($this->repeated > 0) {
            $parts[] = ($this->repeated === 1 ? '1 learner repeats ' : "{$this->repeated} learners repeat ")."{$this->className} in {$this->nextYearName} (below the promotion rule).";
        }
        foreach (collect($this->notMoved)->groupBy('reason') as $reason => $rows) {
            $names = $rows->pluck('name');
            $shown = $names->take(5)->implode(', ').($names->count() > 5 ? ' and '.($names->count() - 5).' more' : '');
            $parts[] = ($names->count() === 1 ? '1 learner was not moved' : $names->count().' learners were not moved')." ({$shown}): {$reason}.";
        }
        if ($this->moved() > 0) {
            $parts[] = "Moved learners are in {$this->nextYearName} classes.";
        }

        return implode(' ', $parts);
    }
}
