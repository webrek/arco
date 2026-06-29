<?php

namespace Webrek\Arco;

use Carbon\CarbonImmutable;

/**
 * A data-subject request to exercise an ARCO right. A plain domain entity: it
 * carries its own lifecycle behaviour but knows nothing about how it is stored.
 */
final class ArcoRequest
{
    public function __construct(
        public readonly string $id,
        public readonly Subject $subject,
        public readonly ArcoRight $right,
        private RequestStatus $status,
        public readonly CarbonImmutable $receivedAt,
        public readonly CarbonImmutable $dueAt,
        public readonly ?string $details = null,
        public readonly ?string $subjectName = null,
        private ?CarbonImmutable $respondedAt = null,
        private ?string $resolution = null,
    ) {}

    public function status(): RequestStatus
    {
        return $this->status;
    }

    public function respondedAt(): ?CarbonImmutable
    {
        return $this->respondedAt;
    }

    public function resolution(): ?string
    {
        return $this->resolution;
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isOverdue(CarbonImmutable $now): bool
    {
        return $this->isOpen() && $now->greaterThan($this->dueAt);
    }

    public function markInProgress(): void
    {
        $this->status = RequestStatus::InProgress;
    }

    public function complete(CarbonImmutable $at, ?string $resolution = null): void
    {
        $this->resolve(RequestStatus::Completed, $at, $resolution);
    }

    public function reject(CarbonImmutable $at, ?string $resolution = null): void
    {
        $this->resolve(RequestStatus::Rejected, $at, $resolution);
    }

    private function resolve(RequestStatus $status, CarbonImmutable $at, ?string $resolution): void
    {
        $this->status = $status;
        $this->respondedAt = $at;
        $this->resolution = $resolution;
    }
}
