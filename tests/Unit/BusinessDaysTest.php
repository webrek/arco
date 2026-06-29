<?php

namespace Webrek\Arco\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Webrek\Arco\Support\BusinessDays;

class BusinessDaysTest extends TestCase
{
    private function aFriday(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-06-01')->next(CarbonImmutable::FRIDAY);
    }

    public function test_it_skips_the_weekend(): void
    {
        $monday = BusinessDays::add($this->aFriday(), 1);

        $this->assertTrue($monday->isMonday());
        $this->assertSame(3, (int) abs($monday->diffInDays($this->aFriday())));
    }

    public function test_a_weekend_start_lands_on_monday(): void
    {
        $saturday = CarbonImmutable::parse('2026-06-01')->next(CarbonImmutable::SATURDAY);

        $this->assertTrue(BusinessDays::add($saturday, 1)->isMonday());
    }

    public function test_consecutive_weekdays_are_not_skipped(): void
    {
        $monday = CarbonImmutable::parse('2026-06-01')->next(CarbonImmutable::MONDAY);

        $this->assertTrue(BusinessDays::add($monday, 1)->isTuesday());
        $this->assertTrue(BusinessDays::add($monday, 4)->isFriday());
        $this->assertTrue(BusinessDays::add($monday, 5)->isMonday());
    }

    public function test_a_holiday_is_skipped(): void
    {
        $monday = CarbonImmutable::parse('2026-06-01')->next(CarbonImmutable::MONDAY);
        $tuesday = $monday->addDay()->toDateString();

        $this->assertTrue(BusinessDays::add($monday, 2)->isWednesday());
        $this->assertTrue(BusinessDays::add($monday, 2, [$tuesday])->isThursday());
    }

    public function test_twenty_business_days_is_four_weeks(): void
    {
        $monday = CarbonImmutable::parse('2026-06-01')->next(CarbonImmutable::MONDAY);

        $this->assertSame(28, (int) abs(BusinessDays::add($monday, 20)->diffInDays($monday)));
    }
}
