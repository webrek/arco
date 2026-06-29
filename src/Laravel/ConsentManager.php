<?php

namespace Webrek\Arco\Laravel;

use Illuminate\Database\Eloquent\Model;
use Webrek\Arco\ConsentRecord;
use Webrek\Arco\ConsentService;
use Webrek\Arco\Subject;

/**
 * The Laravel-facing consent ledger. Wraps the framework-agnostic
 * {@see ConsentService}, accepting an Eloquent model or an email as the subject.
 */
class ConsentManager
{
    public function __construct(private readonly ConsentService $service) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function grant(Model|string $subject, string $purpose, array $meta = []): ConsentRecord
    {
        return $this->service->grant($this->toSubject($subject), $purpose, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function revoke(Model|string $subject, string $purpose, array $meta = []): ConsentRecord
    {
        return $this->service->revoke($this->toSubject($subject), $purpose, $meta);
    }

    public function granted(Model|string $subject, string $purpose): bool
    {
        return $this->service->granted($this->toSubject($subject), $purpose);
    }

    /**
     * @return list<ConsentRecord>
     */
    public function history(Model|string $subject, string $purpose): array
    {
        return $this->service->history($this->toSubject($subject), $purpose);
    }

    private function toSubject(Model|string $subject): Subject
    {
        return $subject instanceof Model
            ? Subject::model($subject->getMorphClass(), $subject->getKey())
            : Subject::email($subject);
    }
}
