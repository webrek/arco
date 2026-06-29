<?php

namespace Webrek\Arco;

use Carbon\CarbonImmutable;
use Webrek\Arco\Clock\SystemClock;
use Webrek\Arco\Contracts\ArcoRequestRepository;
use Webrek\Arco\Contracts\Clock;
use Webrek\Arco\Contracts\EventDispatcher;
use Webrek\Arco\Events\ArcoRequestReceived;
use Webrek\Arco\Events\ArcoRequestResolved;
use Webrek\Arco\Events\NullDispatcher;
use Webrek\Arco\Support\BusinessDays;
use Webrek\Arco\Support\Uuid;

/**
 * Logs ARCO requests with their legal deadline and drives their lifecycle,
 * persisting through a repository and announcing through an event dispatcher.
 *
 * @param  list<string>  $holidays
 */
final class ArcoService
{
    /**
     * @param  list<string>  $holidays  dates as 'Y-m-d' excluded from the deadline
     */
    public function __construct(
        private readonly ArcoRequestRepository $requests,
        private readonly Clock $clock = new SystemClock,
        private readonly int $responseBusinessDays = 20,
        private readonly array $holidays = [],
        private readonly EventDispatcher $events = new NullDispatcher,
    ) {}

    /**
     * @param  array{details?: string|null, subject_name?: string|null, received_at?: \DateTimeInterface|string}  $attributes
     */
    public function receive(ArcoRight $right, ?Subject $subject = null, array $attributes = []): ArcoRequest
    {
        $receivedAt = isset($attributes['received_at'])
            ? CarbonImmutable::parse($attributes['received_at'])
            : $this->clock->now();

        $request = new ArcoRequest(
            id: Uuid::v4(),
            subject: $subject ?? Subject::anonymous(),
            right: $right,
            status: RequestStatus::Pending,
            receivedAt: $receivedAt,
            dueAt: BusinessDays::add($receivedAt, $this->responseBusinessDays, $this->holidays),
            details: $attributes['details'] ?? null,
            subjectName: $attributes['subject_name'] ?? null,
        );

        $this->requests->save($request);
        $this->events->dispatch(new ArcoRequestReceived($request));

        return $request;
    }

    public function markInProgress(ArcoRequest $request): ArcoRequest
    {
        $request->markInProgress();
        $this->requests->save($request);

        return $request;
    }

    public function complete(ArcoRequest $request, ?string $resolution = null): ArcoRequest
    {
        $request->complete($this->clock->now(), $resolution);

        return $this->resolved($request);
    }

    public function reject(ArcoRequest $request, ?string $resolution = null): ArcoRequest
    {
        $request->reject($this->clock->now(), $resolution);

        return $this->resolved($request);
    }

    public function find(string $id): ?ArcoRequest
    {
        return $this->requests->find($id);
    }

    /**
     * @return list<ArcoRequest>
     */
    public function pending(): array
    {
        return $this->requests->open();
    }

    /**
     * @return list<ArcoRequest>
     */
    public function overdue(): array
    {
        return $this->requests->overdue($this->clock->now());
    }

    private function resolved(ArcoRequest $request): ArcoRequest
    {
        $this->requests->save($request);
        $this->events->dispatch(new ArcoRequestResolved($request));

        return $request;
    }
}
