<?php

namespace Webrek\Arco\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Webrek\Arco\ArcoRight;
use Webrek\Arco\Events\ArcoRequestReceived;
use Webrek\Arco\Events\ArcoRequestResolved;
use Webrek\Arco\Laravel\Facades\Arco;
use Webrek\Arco\RequestStatus;
use Webrek\Arco\Tests\Support\User;
use Webrek\Arco\Tests\TestCase;

class EloquentArcoTest extends TestCase
{
    public function test_receiving_persists_through_eloquent_and_fires_an_event(): void
    {
        Event::fake([ArcoRequestReceived::class]);

        $request = Arco::receive(ArcoRight::Acceso, 'titular@example.com', ['received_at' => '2026-06-01']);

        $this->assertDatabaseHas('arco_requests', [
            'id' => $request->id,
            'right' => 'acceso',
            'status' => 'pending',
            'subject_email' => 'titular@example.com',
        ]);

        Event::assertDispatched(ArcoRequestReceived::class);
    }

    public function test_round_trips_an_eloquent_subject(): void
    {
        $user = User::create(['email' => 'u@example.com']);

        $request = Arco::receive(ArcoRight::Cancelacion, $user);
        $reloaded = Arco::find($request->id);

        $this->assertSame((string) $user->getKey(), $reloaded->subject->id);
        $this->assertSame($user->getMorphClass(), $reloaded->subject->type);
    }

    public function test_completing_persists_the_resolution(): void
    {
        Event::fake([ArcoRequestResolved::class]);

        $request = Arco::receive(ArcoRight::Rectificacion, 'a@example.com');
        Arco::complete($request, 'Datos corregidos.');

        $this->assertDatabaseHas('arco_requests', [
            'id' => $request->id,
            'status' => 'completed',
            'resolution' => 'Datos corregidos.',
        ]);

        $this->assertSame(RequestStatus::Completed, Arco::find($request->id)->status());
        Event::assertDispatched(ArcoRequestResolved::class);
    }

    public function test_pending_and_overdue_queries(): void
    {
        Arco::receive(ArcoRight::Acceso, 'old@example.com', ['received_at' => Carbon::now()->subMonths(2)]);
        Arco::receive(ArcoRight::Acceso, 'new@example.com');

        $this->assertCount(2, Arco::pending());
        $this->assertCount(1, Arco::overdue());
    }
}
