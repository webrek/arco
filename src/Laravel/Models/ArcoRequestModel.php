<?php

namespace Webrek\Arco\Laravel\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Webrek\Arco\ArcoRequest;

/**
 * Eloquent storage row for an ARCO request. The domain logic lives in
 * {@see ArcoRequest}; this is just the table mapping.
 *
 * @property string $id
 * @property string|null $subject_type
 * @property int|string|null $subject_id
 * @property string|null $subject_name
 * @property string|null $subject_email
 * @property string $right
 * @property string $status
 * @property string|null $details
 * @property CarbonInterface $received_at
 * @property CarbonInterface $due_at
 * @property CarbonInterface|null $responded_at
 * @property string|null $resolution
 */
class ArcoRequestModel extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'received_at' => 'datetime',
        'due_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return $this->table ?? config('arco.tables.requests', 'arco_requests');
    }

    public function getConnectionName(): ?string
    {
        return $this->connection ?? config('arco.connection');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
