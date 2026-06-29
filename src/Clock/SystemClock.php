<?php

namespace Webrek\Arco\Clock;

use Carbon\CarbonImmutable;
use Webrek\Arco\Contracts\Clock;

final class SystemClock implements Clock
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }
}
