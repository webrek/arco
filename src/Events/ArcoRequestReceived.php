<?php

namespace Webrek\Arco\Events;

use Webrek\Arco\ArcoRequest;

class ArcoRequestReceived
{
    public function __construct(public readonly ArcoRequest $request) {}
}
