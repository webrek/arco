<?php

namespace Webrek\Arco\Events;

use Webrek\Arco\ConsentRecord;

class ConsentGranted
{
    public function __construct(public readonly ConsentRecord $record) {}
}
