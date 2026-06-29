<?php

namespace Webrek\Arco\Laravel;

use Carbon\CarbonImmutable;
use Webrek\Arco\ArcoRequest;
use Webrek\Arco\ArcoRight;
use Webrek\Arco\Contracts\ArcoRequestRepository;
use Webrek\Arco\Laravel\Models\ArcoRequestModel;
use Webrek\Arco\RequestStatus;
use Webrek\Arco\Subject;

class EloquentArcoRequestRepository implements ArcoRequestRepository
{
    private const OPEN = ['pending', 'in_progress'];

    public function save(ArcoRequest $request): void
    {
        $model = ArcoRequestModel::query()->find($request->id) ?? new ArcoRequestModel;

        $model->id = $request->id;
        $model->subject_type = $request->subject->type;
        $model->subject_id = $request->subject->id;
        $model->subject_email = $request->subject->email;
        $model->subject_name = $request->subjectName;
        $model->right = $request->right->value;
        $model->status = $request->status()->value;
        $model->details = $request->details;
        $model->received_at = $request->receivedAt;
        $model->due_at = $request->dueAt;
        $model->responded_at = $request->respondedAt();
        $model->resolution = $request->resolution();

        $model->save();
    }

    public function find(string $id): ?ArcoRequest
    {
        $model = ArcoRequestModel::query()->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function open(): array
    {
        return $this->mapped(ArcoRequestModel::query()->whereIn('status', self::OPEN)->orderBy('due_at')->get()->all());
    }

    public function overdue(CarbonImmutable $now): array
    {
        return $this->mapped(
            ArcoRequestModel::query()
                ->whereIn('status', self::OPEN)
                ->where('due_at', '<', $now)
                ->orderBy('due_at')
                ->get()
                ->all(),
        );
    }

    /**
     * @param  list<ArcoRequestModel>  $models
     * @return list<ArcoRequest>
     */
    private function mapped(array $models): array
    {
        return array_map(fn (ArcoRequestModel $model): ArcoRequest => $this->toEntity($model), $models);
    }

    private function toEntity(ArcoRequestModel $model): ArcoRequest
    {
        return new ArcoRequest(
            id: $model->id,
            subject: $this->subject($model),
            right: ArcoRight::from($model->right),
            status: RequestStatus::from($model->status),
            receivedAt: CarbonImmutable::instance($model->received_at),
            dueAt: CarbonImmutable::instance($model->due_at),
            details: $model->details,
            subjectName: $model->subject_name,
            respondedAt: $model->responded_at ? CarbonImmutable::instance($model->responded_at) : null,
            resolution: $model->resolution,
        );
    }

    private function subject(ArcoRequestModel $model): Subject
    {
        if ($model->subject_type !== null && $model->subject_id !== null) {
            return Subject::model($model->subject_type, $model->subject_id);
        }

        if ($model->subject_email !== null) {
            return Subject::email($model->subject_email);
        }

        return Subject::anonymous();
    }
}
