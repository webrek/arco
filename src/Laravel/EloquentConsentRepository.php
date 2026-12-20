<?php

namespace Webrek\Arco\Laravel;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;
use Webrek\Arco\ConsentRecord;
use Webrek\Arco\Contracts\ConsentRepository;
use Webrek\Arco\Laravel\Models\ConsentRecordModel;
use Webrek\Arco\Subject;

class EloquentConsentRepository implements ConsentRepository
{
    public function save(ConsentRecord $record): void
    {
        $model = new ConsentRecordModel;

        $model->id = $record->id;
        $model->subject_type = $record->subject->type;
        $model->subject_id = $record->subject->id;
        $model->subject_email = $record->subject->email;
        $model->purpose = $record->purpose;
        $model->granted = $record->granted;
        $model->privacy_version = $record->privacyVersion;
        $model->source = $record->source;
        $model->ip = $record->ip;
        $model->user_agent = $record->userAgent;
        $model->occurred_at = $record->occurredAt;

        $connection = $model->getConnection();

        $connection->transaction(function () use ($model, $connection): void {
            // Updating the single counter row takes a write lock until the
            // record commits, giving concurrent writers a persisted order.
            $counter = $connection->table((string) config('arco.tables.consent_sequence', 'consent_record_sequence'))
                ->where('id', 1);

            if ($counter->increment('value') !== 1) {
                throw new RuntimeException('The consent sequence is missing. Run the ARCO upgrade migration.');
            }

            $model->sequence = (int) $counter->value('value');

            if (! $model->save()) {
                throw new RuntimeException('The consent event was not saved.');
            }
        });
    }

    public function latest(Subject $subject, string $purpose): ?ConsentRecord
    {
        $model = $this->scope($subject, $purpose)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->orderByDesc('sequence')
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function history(Subject $subject, string $purpose): array
    {
        return $this->scope($subject, $purpose)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->orderByDesc('sequence')
            ->get()
            ->map(fn (ConsentRecordModel $model): ConsentRecord => $this->toEntity($model))
            ->all();
    }

    /**
     * @return Builder<ConsentRecordModel>
     */
    private function scope(Subject $subject, string $purpose): Builder
    {
        $query = ConsentRecordModel::query()->where('purpose', $purpose);

        if ($subject->isStored()) {
            return $query->where('subject_type', $subject->type)->where('subject_id', $subject->id);
        }

        return $query->whereNull('subject_id')->where('subject_email', $subject->email);
    }

    private function toEntity(ConsentRecordModel $model): ConsentRecord
    {
        $subject = $model->subject_type !== null && $model->subject_id !== null
            ? Subject::model($model->subject_type, $model->subject_id)
            : Subject::email((string) $model->subject_email);

        return new ConsentRecord(
            id: $model->id,
            subject: $subject,
            purpose: $model->purpose,
            granted: $model->granted,
            occurredAt: CarbonImmutable::instance($model->occurred_at),
            privacyVersion: $model->privacy_version,
            source: $model->source,
            ip: $model->ip,
            userAgent: $model->user_agent,
        );
    }
}
