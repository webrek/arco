<?php

namespace Webrek\Arco\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Webrek\Arco\ArcoRight;
use Webrek\Arco\ArcoService;
use Webrek\Arco\Events\ArcoRequestReceived;
use Webrek\Arco\Events\ArcoRequestResolved;
use Webrek\Arco\RequestStatus;
use Webrek\Arco\Subject;
use Webrek\Arco\Support\BusinessDays;
use Webrek\Arco\Tests\Support\ArrayArcoRequestRepository;
use Webrek\Arco\Tests\Support\CollectingDispatcher;
use Webrek\Arco\Tests\Support\FixedClock;

/**
 * Exercises the domain with no framework: an in-memory repository, a fixed
 * clock and a collecting dispatcher.
 */
class CoreArcoServiceTest extends TestCase
{
    private function service(string $now = '2026-06-01 09:00:00', array $holidays = []): array
    {
        $repo = new ArrayArcoRequestRepository;
        $events = new CollectingDispatcher;
        $service = new ArcoService($repo, new FixedClock(CarbonImmutable::parse($now)), 20, $holidays, $events);

        return [$service, $repo, $events];
    }

    public function test_receiving_sets_the_deadline_and_dispatches(): void
    {
        [$service, $repo, $events] = $this->service('2026-06-01 09:00:00');

        $request = $service->receive(ArcoRight::Acceso, Subject::email('a@example.com'));

        $this->assertSame(RequestStatus::Pending, $request->status());
        $this->assertSame(
            BusinessDays::add(CarbonImmutable::parse('2026-06-01 09:00:00'), 20)->toDateString(),
            $request->dueAt->toDateString(),
        );
        $this->assertNotNull($repo->find($request->id));
        $this->assertTrue($events->has(ArcoRequestReceived::class));
    }

    public function test_completing_a_request_resolves_and_dispatches(): void
    {
        [$service, , $events] = $this->service();

        $request = $service->receive(ArcoRight::Rectificacion, Subject::email('a@example.com'));
        $service->markInProgress($request);
        $this->assertSame(RequestStatus::InProgress, $request->status());

        $service->complete($request, 'Hecho.');

        $this->assertSame(RequestStatus::Completed, $request->status());
        $this->assertSame('Hecho.', $request->resolution());
        $this->assertNotNull($request->respondedAt());
        $this->assertTrue($events->has(ArcoRequestResolved::class));
    }

    public function test_overdue_and_pending_queries(): void
    {
        [$service] = $this->service('2026-06-30 09:00:00');

        $service->receive(ArcoRight::Acceso, Subject::email('old@example.com'), ['received_at' => '2026-05-01']);
        $service->receive(ArcoRight::Acceso, Subject::email('new@example.com'), ['received_at' => '2026-06-29']);

        $this->assertCount(2, $service->pending());
        $this->assertCount(1, $service->overdue());
    }

    public function test_an_anonymous_subject_is_allowed(): void
    {
        [$service] = $this->service();

        $request = $service->receive(ArcoRight::Oposicion);

        $this->assertTrue($request->subject->isAnonymous());
    }
}
