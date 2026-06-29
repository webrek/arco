<?php

namespace Webrek\Arco\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Business-day arithmetic for legal deadlines: skips weekends and a configured
 * list of holidays. Depends only on nesbot/carbon.
 */
final class BusinessDays
{
    /**
     * The date that is $days business days after $start.
     *
     * @param  list<string>  $holidays  dates as 'Y-m-d'
     */
    public static function add(CarbonInterface $start, int $days, array $holidays = []): CarbonImmutable
    {
        $date = CarbonImmutable::instance($start)->startOfDay();
        $holidays = array_flip($holidays);

        while ($days > 0) {
            $date = $date->addDay();

            if (! $date->isWeekend() && ! isset($holidays[$date->format('Y-m-d')])) {
                $days--;
            }
        }

        return $date;
    }
}
