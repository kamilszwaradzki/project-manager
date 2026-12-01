<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export/import projektów i zadań w formacie JSON.
 *
 * Format eksportu:  {"format": 1, "project": {...}, "tasks": [{...}, ...]}
 * Import przyjmuje ten format albo samą tablicę zadań: [{...}, ...]
 */
class ProjectTransferController extends Controller
{
    private const MAX_TASKS = 1000;

    private const TASK_FIELDS = ['title', 'description', 'status', 'priority', 'tags', 'due_date'];

    public function export(Project $project): StreamedResponse
    {
        $data = [
            'format' => 1,
            'exported_at' => now()->toIso8601String(),
            'project' => $project->only(['title', 'description']) + ['status' => $project->status->value],
            'tasks' => $project->tasks()->orderBy('id')->get()->map(fn (Task $task) => [
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status?->value,
                'priority' => $task->priority?->value,
                'tags' => $task->tags,
                'due_date' => $task->due_date?->format('Y-m-d'),
            ])->all(),
        ];

        $filename = (Str::slug($project->title) ?: 'project-'.$project->id).'.json';

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $filename,
            ['Content-Type' => 'application/json'],
        );
    }

    /** Tworzy nowy projekt z pliku. */
    public function import(Request $request): RedirectResponse
    {
        [$projectData, $tasks] = $this->parseUpload($request);

        $projectData = Validator::make($projectData ?? [], [
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:not-started,in-progress,cancelled,completed,on-hold',
        ])->validate();

        $project = DB::transaction(function () use ($request, $projectData, $tasks) {
            $project = Project::create([
                'title' => $projectData['title']
                    ?? pathinfo($request->file('file')->getClientOriginalName(), PATHINFO_FILENAME),
                'description' => $projectData['description'] ?? null,
                'status' => $projectData['status'] ?? 'not-started',
                'user_id' => $request->user()->id,
            ]);

            $this->createTasks($project, $tasks);

            return $project;
        });

        return redirect()->route('projects.show', $project)
            ->with('status', 'project-imported')
            ->with('imported', count($tasks));
    }

    /** Dodaje zadania z pliku do istniejącego projektu, pomijając tytuły, które już w nim są. */
    public function importTasks(Request $request, Project $project): RedirectResponse
    {
        [, $tasks] = $this->parseUpload($request);

        $existing = $project->tasks()->pluck('title')->all();
        $new = [];
        foreach ($tasks as $task) {
            if (! in_array($task['title'], $existing, true)) {
                $new[] = $task;
                $existing[] = $task['title'];
            }
        }

        DB::transaction(fn () => $this->createTasks($project, $new));

        return redirect()->route('projects.show', $project)
            ->with('status', 'tasks-imported')
            ->with('imported', count($new))
            ->with('skipped', count($tasks) - count($new));
    }

    /** Tworzy zadania bez pojedynczych wpisów w dzienniku – import to jedno zdarzenie. */
    private function createTasks(Project $project, array $tasks): void
    {
        if (! $tasks) {
            return;
        }

        Task::withoutEvents(function () use ($project, $tasks) {
            foreach ($tasks as $task) {
                $project->tasks()->create($task);
            }
        });

        Activity::forProject($project, 'tasks.imported', ['count' => count($tasks)]);
    }

    /**
     * @return array{0: array|null, 1: list<array>}
     *
     * @throws ValidationException
     */
    private function parseUpload(Request $request): array
    {
        $request->validate([
            'file' => 'required|file|max:2048|extensions:json',
        ]);

        $data = $this->decode($request->file('file'));

        if (array_is_list($data)) {
            $projectData = null;
            $tasks = $data;
        } elseif (isset($data['tasks']) && is_array($data['tasks'])) {
            $projectData = is_array($data['project'] ?? null) ? $data['project'] : null;
            $tasks = $data['tasks'];
        } else {
            throw ValidationException::withMessages(['file' => 'Plik musi zawierać tablicę zadań albo obiekt z kluczem "tasks".']);
        }

        if (count($tasks) > self::MAX_TASKS) {
            throw ValidationException::withMessages(['file' => 'Maksymalnie '.self::MAX_TASKS.' zadań w jednym pliku.']);
        }

        $validator = Validator::make(['tasks' => $tasks], [
            'tasks' => 'array',
            'tasks.*' => 'array',
            'tasks.*.title' => 'required|string|max:255',
            'tasks.*.description' => 'nullable|string',
            'tasks.*.status' => 'nullable|in:todo,in-progress,review,done',
            'tasks.*.priority' => 'nullable|in:low,medium,high,urgent',
            'tasks.*.tags' => 'nullable|string|max:255',
            'tasks.*.due_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            $first = $validator->errors()->keys()[0];
            $index = (int) explode('.', $first)[1];
            throw ValidationException::withMessages([
                'file' => sprintf('Zadanie #%d: %s', $index + 1, $validator->errors()->first($first)),
            ]);
        }

        $tasks = array_map(function (array $task) {
            $task = array_intersect_key($task, array_flip(self::TASK_FIELDS));
            $task['status'] ??= 'todo';
            $task['priority'] ??= 'medium';
            $task['tags'] = Task::normalizeTags($task['tags'] ?? null);

            return $task;
        }, $tasks);

        return [$projectData, $tasks];
    }

    private function decode(UploadedFile $file): array
    {
        try {
            $data = json_decode((string) file_get_contents($file->getRealPath()), true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['file' => 'Plik nie jest poprawnym JSON-em.']);
        }

        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => 'Plik nie jest poprawnym JSON-em.']);
        }

        return $data;
    }
}
