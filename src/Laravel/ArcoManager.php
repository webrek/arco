<?php

namespace Webrek\Arco\Laravel;

use Illuminate\Database\Eloquent\Model;
use Webrek\Arco\ArcoRequest;
use Webrek\Arco\ArcoRight;
use Webrek\Arco\ArcoService;
use Webrek\Arco\Subject;

/**
 * The Laravel-facing entry point. Wraps the framework-agnostic
 * {@see ArcoService}, accepting an Eloquent model or an email where the core
 * expects a {@see Subject}.
 */
class ArcoManager
{
    public function __construct(private readonly ArcoService $service) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function receive(ArcoRight $right, Model|string|null $subject = null, array $attributes = []): ArcoRequest
    {
        return $this->service->receive($right, $this->toSubject($subject), $attributes);
    }

    public function markInProgress(ArcoRequest $request): ArcoRequest
    {
        return $this->service->markInProgress($request);
    }

    public function complete(ArcoRequest $request, ?string $resolution = null): ArcoRequest
    {
        return $this->service->complete($request, $resolution);
    }

    public function reject(ArcoRequest $request, ?string $resolution = null): ArcoRequest
    {
        return $this->service->reject($request, $resolution);
    }

    public function find(string $id): ?ArcoRequest
    {
        return $this->service->find($id);
    }

    /**
     * @return list<ArcoRequest>
     */
    public function pending(): array
    {
        return $this->service->pending();
    }

    /**
     * @return list<ArcoRequest>
     */
    public function overdue(): array
    {
        return $this->service->overdue();
    }

    private function toSubject(Model|string|null $subject): ?Subject
    {
        if ($subject instanceof Model) {
            return Subject::model($subject->getMorphClass(), $subject->getKey());
        }

        if (is_string($subject)) {
            return Subject::email($subject);
        }

        return null;
    }
}
