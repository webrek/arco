<?php

namespace Webrek\Arco\Tests\Support;

use Webrek\Arco\ConsentRecord;
use Webrek\Arco\Contracts\ConsentRepository;
use Webrek\Arco\Subject;

final class ArrayConsentRepository implements ConsentRepository
{
    /** @var list<ConsentRecord> */
    private array $items = [];

    public function save(ConsentRecord $record): void
    {
        $this->items[] = $record;
    }

    public function latest(Subject $subject, string $purpose): ?ConsentRecord
    {
        return $this->history($subject, $purpose)[0] ?? null;
    }

    public function history(Subject $subject, string $purpose): array
    {
        $matches = array_values(array_filter(
            $this->items,
            fn (ConsentRecord $r): bool => $this->matches($r, $subject, $purpose),
        ));

        usort($matches, fn (ConsentRecord $a, ConsentRecord $b): int => $b->occurredAt <=> $a->occurredAt);

        return $matches;
    }

    private function matches(ConsentRecord $record, Subject $subject, string $purpose): bool
    {
        if ($record->purpose !== $purpose) {
            return false;
        }

        if ($subject->isStored()) {
            return $record->subject->type === $subject->type && $record->subject->id === $subject->id;
        }

        return $record->subject->type === null && $record->subject->email === $subject->email;
    }
}
