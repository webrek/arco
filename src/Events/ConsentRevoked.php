<?php

namespace Webrek\Arco\Events;

use Webrek\Arco\ConsentRecord;

class ConsentRevoked
{
    public function __construct(public readonly ConsentRecord $record) {}
}
