<?php

namespace Webrek\Arco\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Arco\Support\Uuid;

class UuidTest extends TestCase
{
    public function test_it_generates_a_version_4_uuid(): void
    {
        $uuid = Uuid::v4();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $uuid,
        );
    }

    public function test_it_generates_distinct_values(): void
    {
        $this->assertNotSame(Uuid::v4(), Uuid::v4());
    }
}
