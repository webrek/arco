<?php

namespace Webrek\Arco\Laravel;

use Illuminate\Contracts\Events\Dispatcher;
use Webrek\Arco\Contracts\EventDispatcher;

/**
 * Forwards core events to Laravel's event dispatcher.
 */
final class LaravelEventDispatcher implements EventDispatcher
{
    public function __construct(private readonly Dispatcher $events) {}

    public function dispatch(object $event): void
    {
        $this->events->dispatch($event);
    }
}
