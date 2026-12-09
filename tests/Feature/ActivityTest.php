<?php

use App\Models\Activity;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->project = Project::factory()->create(['user_id' => $this->user->id, 'title' => 'Projekt A']);
});

test('task lifecycle is logged', function () {
    $task = $this->project->tasks()->create(['title' => 'Zadanie'])->fresh();
    $task->update(['status' => 'done']);
    $task->update(['title' => 'Zadanie 2', 'priority' => 'high']);
    $task->comments()->create(['body' => 'hej', 'user_id' => $this->user->id]);
    $task->delete();

    $log = Activity::orderBy('id')->get();
    expect($log->pluck('type')->all())->toBe([
        'project.created', 'task.created', 'task.status_changed', 'task.updated', 'comment.created', 'task.deleted',
    ])
        ->and($log[2]->meta)->toBe(['from' => 'todo', 'to' => 'done'])
        ->and($log[3]->meta['fields'])->toEqualCanonicalizing(['title', 'priority'])
        ->and($log[5]->task_id)->toBeNull()
        ->and($log[5]->task_title)->toBe('Zadanie 2')
        ->and($log->every(fn ($a) => $a->user_id === $this->user->id))->toBeTrue();
});

test('status change via kanban endpoint is logged', function () {
    $task = $this->project->tasks()->create(['title' => 'K']);

    $this->patchJson(route('tasks.update-status', $task), ['status' => 'review'])->assertOk();

    expect(Activity::where('type', 'task.status_changed')->sole()->meta)->toBe(['from' => 'todo', 'to' => 'review']);
});

test('import is logged as a single event', function () {
    $file = UploadedFile::fake()->createWithContent('t.json', json_encode([['title' => 'A'], ['title' => 'B']]));

    $this->post(route('projects.tasks.import', $this->project), ['file' => $file]);

    expect(Activity::where('type', 'task.created')->count())->toBe(0)
        ->and(Activity::where('type', 'tasks.imported')->sole()->meta)->toBe(['count' => 2]);
});

test('heatmap groups by local day and shows the selected day', function () {
    // 23:30 UTC 30 listopada = 00:30 1 grudnia w Warszawie
    Carbon::setTestNow('2026-12-01 12:00:00');
    Activity::query()->delete(); // bez wpisu project.created z beforeEach (data zależna od dnia uruchomienia)
    Activity::create(['type' => 'task.created', 'task_title' => 'Nocne zadanie', 'project_id' => $this->project->id,
        'project_title' => 'Projekt A', 'created_at' => '2026-11-30 23:30:00']);

    $response = $this->get(route('activity.index', ['day' => '2026-12-01']));

    $response->assertOk()
        ->assertSee('Nocne zadanie')
        ->assertSee('00:30')
        ->assertSee('Wtorek, 1 grudnia 2026');

    $weeks = $response->viewData('weeks');
    $cells = collect($weeks)->flatten(1)->keyBy(fn ($c) => $c['date']->format('Y-m-d'));
    expect($cells['2026-12-01']['count'])->toBe(1)
        ->and($cells['2026-11-30']['count'])->toBe(0)
        ->and($cells['2026-12-01']['level'])->toBe(4);

    Carbon::setTestNow();
});

test('heatmap can be filtered by project and year', function () {
    $other = Project::factory()->create(['user_id' => $this->user->id]);
    Activity::create(['type' => 'task.created', 'project_id' => $other->id, 'created_at' => '2025-06-10 10:00:00']);

    $this->get(route('activity.index', ['year' => 2025, 'project' => $this->project->id]))
        ->assertOk()
        ->assertViewHas('stats', fn ($s) => $s['total'] === 0);

    $this->get(route('activity.index', ['year' => 2025]))
        ->assertOk()
        ->assertViewHas('stats', fn ($s) => $s['total'] === 1 && $s['bestDay']->format('Y-m-d') === '2025-06-10');
});

test('streaks are computed', function () {
    Carbon::setTestNow('2026-12-01 12:00:00');
    Activity::query()->delete();
    foreach (['2026-11-29', '2026-11-30', '2026-12-01', '2026-11-20', '2026-11-21', '2026-11-22', '2026-11-23'] as $d) {
        Activity::create(['type' => 'task.created', 'created_at' => "$d 10:00:00"]);
    }

    $this->get(route('activity.index'))
        ->assertViewHas('stats', fn ($s) => $s['currentStreak'] === 3 && $s['longestStreak'] === 4 && $s['activeDays'] === 7);

    Carbon::setTestNow();
});

test('guests are redirected', function () {
    auth()->logout();
    $this->get(route('activity.index'))->assertRedirect(route('login'));
});
