<?php

namespace Webrek\Arco\Laravel\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Eloquent storage row for a consent event.
 *
 * @property string $id
 * @property string|null $subject_type
 * @property int|string|null $subject_id
 * @property string|null $subject_email
 * @property string $purpose
 * @property bool $granted
 * @property int $sequence
 * @property string|null $privacy_version
 * @property string|null $source
 * @property string|null $ip
 * @property string|null $user_agent
 * @property CarbonInterface $occurred_at
 */
class ConsentRecordModel extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'granted' => 'boolean',
        'sequence' => 'integer',
        'occurred_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return $this->table ?? config('arco.tables.consents', 'consent_records');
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
