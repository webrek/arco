<?php

namespace Webrek\Arco\Laravel\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Webrek\Arco\ConsentRecord;
use Webrek\Arco\Laravel\Facades\Consent;
use Webrek\Arco\Laravel\Models\ArcoRequestModel;
use Webrek\Arco\Laravel\Models\ConsentRecordModel;

/**
 * Add to the model that represents a data subject (typically User) for its ARCO
 * requests and consent records, and for grant/revoke helpers.
 */
trait HasDataRights
{
    /**
     * @return MorphMany<ArcoRequestModel, $this>
     */
    public function arcoRequests(): MorphMany
    {
        return $this->morphMany(ArcoRequestModel::class, 'subject');
    }

    /**
     * @return MorphMany<ConsentRecordModel, $this>
     */
    public function consentRecords(): MorphMany
    {
        return $this->morphMany(ConsentRecordModel::class, 'subject');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function grantConsent(string $purpose, array $meta = []): ConsentRecord
    {
        return Consent::grant($this, $purpose, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function revokeConsent(string $purpose, array $meta = []): ConsentRecord
    {
        return Consent::revoke($this, $purpose, $meta);
    }

    public function hasConsentedTo(string $purpose): bool
    {
        return Consent::granted($this, $purpose);
    }
}
