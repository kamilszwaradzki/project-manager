<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'project_id', 'task_id', 'type', 'project_title', 'task_title', 'meta', 'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public static function forTask(Task $task, string $type, array $meta = []): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'project_id' => $task->project_id,
            'task_id' => $task->exists ? $task->id : null,
            'type' => $type,
            'project_title' => $task->project?->title,
            'task_title' => $task->title,
            'meta' => $meta ?: null,
        ]);
    }

    public static function forProject(Project $project, string $type, array $meta = []): self
    {
        return static::create([
            'user_id' => auth()->id() ?? $project->user_id,
            'project_id' => $project->exists ? $project->id : null,
            'type' => $type,
            'project_title' => $project->title,
            'meta' => $meta ?: null,
        ]);
    }

    public function label(): string
    {
        $statusNames = ['todo' => 'Do zrobienia', 'in-progress' => 'W trakcie', 'review' => 'Review', 'done' => 'Zrobione'];

        return match ($this->type) {
            'project.created' => 'Utworzono projekt',
            'project.deleted' => 'Usunięto projekt',
            'task.created' => 'Dodano zadanie',
            'task.updated' => 'Edytowano zadanie',
            'task.deleted' => 'Usunięto zadanie',
            'task.status_changed' => 'Status → '.($statusNames[$this->meta['to'] ?? ''] ?? ($this->meta['to'] ?? '?')),
            'comment.created' => 'Dodano komentarz',
            'tasks.imported' => 'Zaimportowano zadania ('.($this->meta['count'] ?? 0).')',
            default => $this->type,
        };
    }

    /** Kolor kropki na osi czasu (hex, bo app/ nie jest skanowane przez Tailwinda). */
    public function color(): string
    {
        return match (true) {
            $this->type === 'task.status_changed' && ($this->meta['to'] ?? null) === 'done' => '#22c55e',
            str_starts_with($this->type, 'comment') => '#0ea5e9',
            str_ends_with($this->type, 'deleted') => '#ef4444',
            str_starts_with($this->type, 'project') || $this->type === 'tasks.imported' => '#6366f1',
            default => '#f59e0b',
        };
    }
}
