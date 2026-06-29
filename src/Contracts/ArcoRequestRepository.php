<?php

namespace Webrek\Arco\Contracts;

use Carbon\CarbonImmutable;
use Webrek\Arco\ArcoRequest;

/**
 * Persistence for ARCO requests. Implement this for any storage; the Laravel
 * bridge ships an Eloquent implementation.
 */
interface ArcoRequestRepository
{
    public function save(ArcoRequest $request): void;

    public function find(string $id): ?ArcoRequest;

    /**
     * Open requests (pending or in progress), soonest deadline first.
     *
     * @return list<ArcoRequest>
     */
    public function open(): array;

    /**
     * Open requests whose deadline has passed at $now, soonest deadline first.
     *
     * @return list<ArcoRequest>
     */
    public function overdue(CarbonImmutable $now): array;
}
