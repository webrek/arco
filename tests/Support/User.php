<?php

namespace Webrek\Arco\Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Webrek\Arco\Laravel\Concerns\HasDataRights;

class User extends Model
{
    use HasDataRights;

    protected $guarded = [];

    public $timestamps = false;
}
