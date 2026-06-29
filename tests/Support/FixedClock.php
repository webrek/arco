<?php

namespace Webrek\Arco\Tests\Support;

use Carbon\CarbonImmutable;
use Webrek\Arco\Contracts\Clock;

final class FixedClock implements Clock
{
    public function __construct(private CarbonImmutable $now) {}

    public function now(): CarbonImmutable
    {
        return $this->now;
    }
}
