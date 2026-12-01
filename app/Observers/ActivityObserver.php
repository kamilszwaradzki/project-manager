<?php

namespace App\Observers;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;

/** Zapisuje zdarzenia do dziennika aktywności (kalendarz/heatmapa). */
class ActivityObserver
{
    private const IGNORED_TASK_FIELDS = ['updated_at', 'created_at', 'status'];

    public function created(Project|Task|Comment $model): void
    {
        match (true) {
            $model instanceof Project => Activity::forProject($model, 'project.created'),
            $model instanceof Task => Activity::forTask($model, 'task.created'),
            $model instanceof Comment => $model->task && Activity::forTask($model->task, 'comment.created'),
        };
    }

    public function updated(Project|Task|Comment $model): void
    {
        if (! $model instanceof Task) {
            return;
        }

        if ($model->wasChanged('status')) {
            Activity::forTask($model, 'task.status_changed', [
                'from' => $model->getRawOriginal('status'),
                'to' => $model->status->value,
            ]);
        }

        $fields = array_values(array_diff(array_keys($model->getChanges()), self::IGNORED_TASK_FIELDS));
        if ($fields) {
            Activity::forTask($model, 'task.updated', ['fields' => $fields]);
        }
    }

    public function deleted(Project|Task|Comment $model): void
    {
        match (true) {
            $model instanceof Project => Activity::forProject($model, 'project.deleted'),
            $model instanceof Task => Activity::forTask($model, 'task.deleted'),
            default => null,
        };
    }
}
