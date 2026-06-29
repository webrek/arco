<?php

namespace Webrek\Arco\Contracts;

use Webrek\Arco\ConsentRecord;
use Webrek\Arco\Subject;

/**
 * Append-only storage for consent events.
 */
interface ConsentRepository
{
    public function save(ConsentRecord $record): void;

    public function latest(Subject $subject, string $purpose): ?ConsentRecord;

    /**
     * Every event for a (subject, purpose), newest first.
     *
     * @return list<ConsentRecord>
     */
    public function history(Subject $subject, string $purpose): array;
}
