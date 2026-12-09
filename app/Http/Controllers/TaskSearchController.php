<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Support\TaskSearch;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class TaskSearchController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:200',
            'project' => 'nullable|integer',
            'status' => 'nullable|in:todo,in-progress,review,done',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'sort' => 'nullable|in:relevance,due,updated,created',
        ]);

        $search = new TaskSearch($validated['q'] ?? '');
        $sort = $validated['sort'] ?? 'relevance';

        $tasks = Task::query()
            ->with(['project:id,title', 'comments:id,task_id,body'])
            ->when($validated['project'] ?? null, fn ($q, $id) => $q->where('project_id', $id))
            ->when($validated['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($validated['priority'] ?? null, fn ($q, $p) => $q->where('priority', $p))
            ->get();

        $tasks = $search->filter($tasks);

        $tasks = match (true) {
            $sort === 'due' => $tasks->sortBy(fn (Task $t) => $t->due_date?->format('Y-m-d') ?? '9999-99-99')->values(),
            $sort === 'updated' => $tasks->sortByDesc('updated_at')->values(),
            $sort === 'created' || ($sort === 'relevance' && $search->isEmpty()) => $tasks->sortByDesc('id')->values(),
            default => $tasks, // trafność – już posortowane
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $tasks->forPage($page, self::PER_PAGE)->values(),
            $tasks->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('task.search', [
            'tasks' => $paginator,
            'search' => $search,
            'filters' => $validated + ['sort' => $sort],
            'projects' => Project::orderBy('title')->get(['id', 'title']),
            'popularTags' => array_slice(Task::allTags(), 0, 15, true),
        ]);
    }
}
