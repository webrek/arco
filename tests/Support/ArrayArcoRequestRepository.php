<?php

namespace Webrek\Arco\Tests\Support;

use Carbon\CarbonImmutable;
use Webrek\Arco\ArcoRequest;
use Webrek\Arco\Contracts\ArcoRequestRepository;

/**
 * In-memory repository used by the pure-core tests — proof the domain runs with
 * no framework behind it.
 */
final class ArrayArcoRequestRepository implements ArcoRequestRepository
{
    /** @var array<string, ArcoRequest> */
    private array $items = [];

    public function save(ArcoRequest $request): void
    {
        $this->items[$request->id] = $request;
    }

    public function find(string $id): ?ArcoRequest
    {
        return $this->items[$id] ?? null;
    }

    public function open(): array
    {
        $open = array_values(array_filter($this->items, fn (ArcoRequest $r): bool => $r->isOpen()));
        usort($open, fn (ArcoRequest $a, ArcoRequest $b): int => $a->dueAt <=> $b->dueAt);

        return $open;
    }

    public function overdue(CarbonImmutable $now): array
    {
        return array_values(array_filter($this->open(), fn (ArcoRequest $r): bool => $r->isOverdue($now)));
    }
}
