<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tasks = Task::with('project')->latest()->paginate(15);
        return view('task.index', compact('tasks'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Project $project)
    {
        return view('task.form', [
            'project' => $project,
            'task'    => new Task(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Project $project)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'required|in:low,medium,high,urgent',
            'status'      => 'required|in:todo,in-progress,review,done',
            'tags'        => 'nullable|string|max:255',
            'due_date'    => 'nullable|date|after_or_equal:today',
        ]);

        $validated['tags'] = Task::normalizeTags($validated['tags'] ?? null);

        $project->tasks()->create($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Zadanie zostało dodane!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Project $project, Task $task)
    {
        // Opcjonalna walidacja: czy task należy do projektu
        abort_unless($task->project_id === $project->id, 404);

        return view('task.form', compact('project', 'task'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Project $project, Task $task)
    {
        abort_unless($task->project_id === $project->id, 404);

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'required|in:low,medium,high,urgent',
            'status'      => 'required|in:todo,in-progress,review,done',
            'tags'        => 'nullable|string|max:255',
            'due_date'    => $this->dueDateRules($request, $task),
        ]);

        $validated['tags'] = Task::normalizeTags($validated['tags'] ?? null);

        $task->update($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Zadanie zostało zaktualizowane!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project, Task $task)
    {
        abort_unless($task->project_id === $project->id, 404);

        $task->delete();

        return redirect()->route('projects.show', $project)
            ->with('success', 'Zadanie usunięte.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        $validated = $request->validate([
            'status' => 'required|in:todo,in-progress,review,done',
        ]);

        $task->update(['status' => $validated['status']]);

        return response()->json(['success' => true]);
    }

    public function details(Task $task)
    {
        return response()->json($this->detailsPayload($task));
    }

    /** Szybka edycja z podglądu zadania (modal na tablicy). */
    public function quickUpdate(Request $request, Task $task)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'required|in:low,medium,high,urgent',
            'status'      => 'required|in:todo,in-progress,review,done',
            'tags'        => 'nullable|string|max:255',
            'due_date'    => $this->dueDateRules($request, $task),
        ]);

        $validated['tags'] = Task::normalizeTags($validated['tags'] ?? null);

        $task->update($validated);

        return response()->json($this->detailsPayload($task->fresh()));
    }

    private function detailsPayload(Task $task): array
    {
        $task->loadMissing(['comments.user', 'project:id,title']);

        return [
            'id'          => $task->id,
            'project'     => ['id' => $task->project_id, 'title' => $task->project?->title],
            'title'       => $task->title,
            'description' => $task->description,
            'priority'    => $task->priority,
            'status'      => $task->status,
            'tags'        => array_values($task->tagsList()),
            'due_date'    => $task->due_date?->format('Y-m-d'),
            'comments'    => $task->comments->map(function ($c) {
                return [
                    'id'         => $c->id,
                    'body'       => $c->body,
                    'created_at' => $c->created_at->diffForHumans(),
                    'user'       => ['name' => $c->user->name ?? 'Użytkownik'],
                ];
            }),
        ];
    }

    /** Termin nie może być w przeszłości – chyba że się nie zmienia (edycja zaległego zadania). */
    private function dueDateRules(Request $request, ?Task $task): string
    {
        $unchanged = $task?->due_date && $request->input('due_date') === $task->due_date->format('Y-m-d');

        return $unchanged ? 'nullable|date' : 'nullable|date|after_or_equal:today';
    }
}
