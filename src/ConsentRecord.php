<?php

namespace Webrek\Arco;

use Carbon\CarbonImmutable;

/**
 * One immutable consent event — a grant or a revocation — with the metadata
 * that serves as proof.
 */
final class ConsentRecord
{
    public function __construct(
        public readonly string $id,
        public readonly Subject $subject,
        public readonly string $purpose,
        public readonly bool $granted,
        public readonly CarbonImmutable $occurredAt,
        public readonly ?string $privacyVersion = null,
        public readonly ?string $source = null,
        public readonly ?string $ip = null,
        public readonly ?string $userAgent = null,
    ) {}
}
