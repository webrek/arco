<?php

namespace Webrek\Arco\Laravel\Console;

use Illuminate\Console\Command;
use Webrek\Arco\ArcoRequest;
use Webrek\Arco\Contracts\Clock;
use Webrek\Arco\Laravel\ArcoManager;

class PendingRequestsCommand extends Command
{
    protected $signature = 'arco:pending {--overdue : Only show requests past their deadline}';

    protected $description = 'List open ARCO requests and their legal deadline';

    public function handle(ArcoManager $arco, Clock $clock): int
    {
        $requests = $this->option('overdue') ? $arco->overdue() : $arco->pending();

        if ($requests === []) {
            $this->components->info('No open ARCO requests.');

            return self::SUCCESS;
        }

        $now = $clock->now();

        $rows = array_map(fn (ArcoRequest $request): array => [
            $request->right->label(),
            $this->subjectLabel($request),
            $request->status()->label(),
            $request->dueAt->format('Y-m-d'),
            $request->isOverdue($now) ? 'VENCIDA' : $request->dueAt->diffForHumans($now, ['parts' => 1]),
        ], $requests);

        $this->table(['Derecho', 'Titular', 'Estado', 'Vence', 'Plazo'], $rows);

        return self::SUCCESS;
    }

    private function subjectLabel(ArcoRequest $request): string
    {
        return $request->subject->email
            ?? $request->subjectName
            ?? $request->subject->id
            ?? '—';
    }
}
