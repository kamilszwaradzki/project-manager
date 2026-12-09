<?php

use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskSearch;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->project = Project::factory()->create(['user_id' => $this->user->id, 'title' => 'FreightFlow']);
});

function makeTask(Project $project, array $attrs): Task
{
    return $project->tasks()->create($attrs + ['status' => 'todo', 'priority' => 'medium']);
}

// --- szybka edycja z podglądu ---

test('task can be edited from the preview modal', function () {
    $task = makeTask($this->project, ['title' => 'Stary', 'tags' => 'a']);

    $this->patchJson(route('tasks.quick-update', $task), [
        'title' => 'Nowy tytuł',
        'description' => "Linia 1\nLinia 2",
        'priority' => 'urgent',
        'status' => 'review',
        'tags' => ' backend, security ,backend',
        'due_date' => now()->addDay()->format('Y-m-d'),
    ])
        ->assertOk()
        ->assertJson([
            'title' => 'Nowy tytuł',
            'status' => 'review',
            'priority' => 'urgent',
            'tags' => ['backend', 'security'],
            'project' => ['title' => 'FreightFlow'],
        ]);

    expect($task->fresh()->tags)->toBe('backend,security')
        ->and(Activity::where('type', 'task.status_changed')->where('task_id', $task->id)->exists())->toBeTrue();
});

test('quick edit returns validation errors as json', function () {
    $task = makeTask($this->project, ['title' => 'X']);

    $this->patchJson(route('tasks.quick-update', $task), ['title' => '', 'priority' => 'bogus', 'status' => 'todo'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'priority']);
});

test('overdue task can be edited without moving its due date', function () {
    $task = makeTask($this->project, ['title' => 'Zaległe', 'due_date' => '2026-01-10']);
    $payload = ['title' => 'Zaległe!', 'priority' => 'high', 'status' => 'todo'];

    $this->patchJson(route('tasks.quick-update', $task), $payload + ['due_date' => '2026-01-10'])->assertOk();
    $this->patchJson(route('tasks.quick-update', $task), $payload + ['due_date' => '2026-01-09'])
        ->assertStatus(422)->assertJsonValidationErrors('due_date');

    // pełny formularz edycji ma tę samą regułę
    $this->put(route('projects.tasks.update', [$this->project, $task]), $payload + ['due_date' => '2026-01-10'])
        ->assertSessionHasNoErrors();
});

test('details include tags as a list', function () {
    $task = makeTask($this->project, ['title' => 'T', 'tags' => 'x,y']);

    $this->getJson(route('tasks.details', $task))->assertOk()->assertJsonPath('tags', ['x', 'y']);
});

// --- tagi ---

test('all tags are counted and sorted by popularity', function () {
    makeTask($this->project, ['title' => 'A', 'tags' => 'backend,security']);
    makeTask($this->project, ['title' => 'B', 'tags' => 'security,Ąbc']);
    makeTask($this->project, ['title' => 'C', 'tags' => 'security']);
    makeTask($this->project, ['title' => 'D']);

    expect(Task::allTags())->toBe(['security' => 3, 'backend' => 1, 'Ąbc' => 1]);
});

test('task form renders the tag picker with suggestions', function () {
    $task = makeTask($this->project, ['title' => 'A', 'tags' => 'backend,security']);

    $this->get(route('projects.tasks.edit', [$this->project, $task]))
        ->assertOk()
        ->assertSee('tagInput(', false)
        ->assertSee('name="tags"', false)
        ->assertSee('security', false);
});

test('project page renders the editable modal', function () {
    makeTask($this->project, ['title' => 'A', 'tags' => 'backend']);

    $this->get(route('projects.show', [$this->project, 'task' => 1]))
        ->assertOk()
        ->assertSee('startEdit()', false)
        ->assertSee('id="kanban-search"', false)
        ->assertSee('x-modelable="tags"', false);
});

// --- wyszukiwarka ---

test('search matches title, description, tags and comments ignoring case and diacritics', function () {
    $title = makeTask($this->project, ['title' => 'Upload POD do Łodzi']);
    $desc = makeTask($this->project, ['title' => 'Inne', 'description' => 'Limit 10 MB, allow-lista MIME']);
    $tag = makeTask($this->project, ['title' => 'Trzecie', 'tags' => 'bezpieczeństwo']);
    $comment = makeTask($this->project, ['title' => 'Czwarte']);
    $comment->comments()->create(['body' => 'Pamiętaj o UPLOADZIE', 'user_id' => $this->user->id]);
    makeTask($this->project, ['title' => 'Nic wspólnego']);

    $ids = fn (string $q) => $this->get(route('tasks.search', ['q' => $q]))->viewData('tasks')->pluck('id')->all();

    expect($ids('lodzi'))->toBe([$title->id])
        ->and($ids('mime'))->toBe([$desc->id])
        ->and($ids('BEZPIECZENSTWO'))->toBe([$tag->id])
        ->and($ids('upload'))->toBe([$title->id, $comment->id]) // tytuł wyżej niż komentarz
        ->and($ids('upload pod'))->toBe([$title->id])            // wszystkie słowa muszą pasować
        ->and($ids('"allow-lista mime"'))->toBe([$desc->id])
        ->and($ids('"mime allow"'))->toBe([]);
});

test('hashtag filters by exact tag and combines with filters', function () {
    $a = makeTask($this->project, ['title' => 'A', 'tags' => 't3,security', 'status' => 'done']);
    $b = makeTask($this->project, ['title' => 'B', 'tags' => 't3']);
    makeTask($this->project, ['title' => 'C', 'tags' => 't33']);
    $other = Project::factory()->create(['user_id' => $this->user->id]);
    makeTask($other, ['title' => 'D', 'tags' => 't3']);

    $ids = fn (array $p) => $this->get(route('tasks.search', $p))->viewData('tasks')->pluck('id')->sort()->values()->all();

    expect($ids(['q' => '#t3', 'project' => $this->project->id]))->toBe([$a->id, $b->id])
        ->and($ids(['q' => '#T3 #security']))->toBe([$a->id])
        ->and($ids(['q' => '#t3', 'status' => 'todo', 'project' => $this->project->id]))->toBe([$b->id]);
});

test('search page highlights matches and escapes html', function () {
    makeTask($this->project, ['title' => '<script>alert(1)</script> Łódź', 'description' => 'opis z łodzią']);

    $this->get(route('tasks.search', ['q' => 'lodz']))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; <mark>Łódź</mark>', false)
        ->assertSee('opis z <mark>łodz</mark>ią', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('empty search lists newest tasks with pagination', function () {
    foreach (range(1, 30) as $i) {
        makeTask($this->project, ['title' => "Zadanie $i"]);
    }

    $page = $this->get(route('tasks.search'))->assertOk()->viewData('tasks');
    expect($page->total())->toBe(30)
        ->and($page->count())->toBe(25)
        ->and($page->first()->title)->toBe('Zadanie 30');
});

test('snippet centres on the first match', function () {
    $search = new TaskSearch('igła');
    $text = str_repeat('siano ', 40).'tutaj IGŁA w stogu'.str_repeat(' siano', 40);

    expect((string) $search->snippet($text))
        ->toStartWith('…')->toEndWith('…')->toContain('<mark>IGŁA</mark>');
});

test('guests cannot search or quick edit', function () {
    $task = makeTask($this->project, ['title' => 'A']);
    auth()->logout();

    $this->get(route('tasks.search'))->assertRedirect(route('login'));
    $this->patchJson(route('tasks.quick-update', $task), ['title' => 'x'])->assertUnauthorized();
});
