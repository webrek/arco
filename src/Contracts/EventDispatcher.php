<?php

namespace Webrek\Arco\Contracts;

/**
 * Minimal event sink. The core dispatches plain event objects through this; the
 * Laravel bridge forwards them to the framework's dispatcher, and a host with no
 * dispatcher simply gets the null implementation.
 */
interface EventDispatcher
{
    public function dispatch(object $event): void;
}
