<?php

namespace Webrek\Arco\Events;

use Webrek\Arco\ArcoRequest;

class ArcoRequestResolved
{
    public function __construct(public readonly ArcoRequest $request) {}
}
