<?php

namespace Webrek\Arco;

use Carbon\CarbonImmutable;
use Webrek\Arco\Clock\SystemClock;
use Webrek\Arco\Contracts\Clock;
use Webrek\Arco\Contracts\ConsentRepository;
use Webrek\Arco\Contracts\EventDispatcher;
use Webrek\Arco\Events\ConsentGranted;
use Webrek\Arco\Events\ConsentRevoked;
use Webrek\Arco\Events\NullDispatcher;
use Webrek\Arco\Support\Uuid;

/**
 * An append-only consent ledger. Grants and revocations are recorded as
 * separate immutable events; the latest for a (subject, purpose) is the current
 * state and the full history stays as evidence.
 */
final class ConsentService
{
    public function __construct(
        private readonly ConsentRepository $consents,
        private readonly Clock $clock = new SystemClock,
        private readonly EventDispatcher $events = new NullDispatcher,
    ) {}

    /**
     * @param  array<string, mixed>  $meta  privacy_version, source, ip, user_agent, occurred_at
     */
    public function grant(Subject $subject, string $purpose, array $meta = []): ConsentRecord
    {
        $record = $this->record($subject, $purpose, true, $meta);
        $this->events->dispatch(new ConsentGranted($record));

        return $record;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function revoke(Subject $subject, string $purpose, array $meta = []): ConsentRecord
    {
        $record = $this->record($subject, $purpose, false, $meta);
        $this->events->dispatch(new ConsentRevoked($record));

        return $record;
    }

    public function granted(Subject $subject, string $purpose): bool
    {
        $latest = $this->consents->latest($subject, $purpose);

        return $latest !== null && $latest->granted;
    }

    /**
     * @return list<ConsentRecord>
     */
    public function history(Subject $subject, string $purpose): array
    {
        return $this->consents->history($subject, $purpose);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function record(Subject $subject, string $purpose, bool $granted, array $meta): ConsentRecord
    {
        $record = new ConsentRecord(
            id: Uuid::v4(),
            subject: $subject,
            purpose: $purpose,
            granted: $granted,
            occurredAt: isset($meta['occurred_at']) ? CarbonImmutable::parse($meta['occurred_at']) : $this->clock->now(),
            privacyVersion: $meta['privacy_version'] ?? null,
            source: $meta['source'] ?? null,
            ip: $meta['ip'] ?? null,
            userAgent: $meta['user_agent'] ?? null,
        );

        $this->consents->save($record);

        return $record;
    }
}
