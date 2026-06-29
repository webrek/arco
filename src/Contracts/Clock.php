<?php

namespace Webrek\Arco\Contracts;

use Carbon\CarbonImmutable;

/**
 * Supplies the current time, so deadlines and timestamps are testable.
 */
interface Clock
{
    public function now(): CarbonImmutable;
}
