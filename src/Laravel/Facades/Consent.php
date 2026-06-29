<?php

namespace Webrek\Arco\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Webrek\Arco\Laravel\ConsentManager;

/**
 * @method static \Webrek\Arco\ConsentRecord grant(\Illuminate\Database\Eloquent\Model|string $subject, string $purpose, array<string, mixed> $meta = [])
 * @method static \Webrek\Arco\ConsentRecord revoke(\Illuminate\Database\Eloquent\Model|string $subject, string $purpose, array<string, mixed> $meta = [])
 * @method static bool granted(\Illuminate\Database\Eloquent\Model|string $subject, string $purpose)
 * @method static list<\Webrek\Arco\ConsentRecord> history(\Illuminate\Database\Eloquent\Model|string $subject, string $purpose)
 *
 * @see ConsentManager
 */
class Consent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'arco.consent';
    }
}
