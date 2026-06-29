<?php

namespace Webrek\Arco\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Webrek\Arco\Laravel\ArcoManager;

/**
 * @method static \Webrek\Arco\ArcoRequest receive(\Webrek\Arco\ArcoRight $right, \Illuminate\Database\Eloquent\Model|string|null $subject = null, array<string, mixed> $attributes = [])
 * @method static \Webrek\Arco\ArcoRequest markInProgress(\Webrek\Arco\ArcoRequest $request)
 * @method static \Webrek\Arco\ArcoRequest complete(\Webrek\Arco\ArcoRequest $request, ?string $resolution = null)
 * @method static \Webrek\Arco\ArcoRequest reject(\Webrek\Arco\ArcoRequest $request, ?string $resolution = null)
 * @method static \Webrek\Arco\ArcoRequest|null find(string $id)
 * @method static list<\Webrek\Arco\ArcoRequest> pending()
 * @method static list<\Webrek\Arco\ArcoRequest> overdue()
 *
 * @see ArcoManager
 */
class Arco extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'arco';
    }
}
