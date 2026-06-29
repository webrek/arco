<?php

namespace Webrek\Arco\Tests\Feature;

use Illuminate\Support\Carbon;
use Webrek\Arco\ArcoRight;
use Webrek\Arco\Laravel\Facades\Arco;
use Webrek\Arco\Tests\TestCase;

class PendingRequestsCommandTest extends TestCase
{
    public function test_it_lists_open_requests(): void
    {
        Arco::receive(ArcoRight::Acceso, 'a@example.com');

        $this->artisan('arco:pending')
            ->expectsOutputToContain('Acceso')
            ->assertSuccessful();
    }

    public function test_it_filters_to_overdue(): void
    {
        Arco::receive(ArcoRight::Acceso, 'old@example.com', ['received_at' => Carbon::now()->subMonths(2)]);

        $this->artisan('arco:pending', ['--overdue' => true])
            ->expectsOutputToContain('VENCIDA')
            ->assertSuccessful();
    }

    public function test_it_reports_when_empty(): void
    {
        $this->artisan('arco:pending')->assertSuccessful();
    }
}
