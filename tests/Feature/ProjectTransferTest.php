<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function jsonUpload(mixed $data, string $name = 'import.json'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, is_string($data) ? $data : json_encode($data));
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create(['user_id' => $this->user->id, 'title' => 'Mój projekt']);
});

test('project can be exported to json', function () {
    $this->project->tasks()->create([
        'title' => 'Zadanie A', 'status' => 'review', 'priority' => 'high',
        'tags' => 'a,b', 'due_date' => '2026-12-07',
    ]);

    $response = $this->actingAs($this->user)->get(route('projects.export', $this->project));

    $response->assertOk()->assertDownload('moj-projekt.json');
    $data = json_decode($response->streamedContent(), true);
    expect($data['project']['title'])->toBe('Mój projekt')
        ->and($data['tasks'])->toHaveCount(1)
        ->and($data['tasks'][0])->toMatchArray([
            'title' => 'Zadanie A', 'status' => 'review', 'priority' => 'high',
            'tags' => 'a,b', 'due_date' => '2026-12-07',
        ]);
});

test('exported project can be imported back as a new project', function () {
    $this->project->tasks()->create(['title' => 'Zadanie A', 'status' => 'done', 'priority' => 'low']);
    $export = $this->actingAs($this->user)->get(route('projects.export', $this->project))->streamedContent();

    $response = $this->post(route('projects.import'), ['file' => jsonUpload($export)]);

    $imported = Project::latest('id')->first();
    $response->assertRedirect(route('projects.show', $imported));
    expect($imported->id)->not->toBe($this->project->id)
        ->and($imported->title)->toBe('Mój projekt')
        ->and($imported->user_id)->toBe($this->user->id)
        ->and($imported->tasks()->first()->status->value)->toBe('done');
});

test('plain task list creates a project named after the file', function () {
    $this->actingAs($this->user)->post(route('projects.import'), [
        'file' => jsonUpload([['title' => 'X']], 'freightflow-tasks.json'),
    ]);

    $imported = Project::latest('id')->first();
    expect($imported->title)->toBe('freightflow-tasks')
        ->and($imported->status->value)->toBe('not-started')
        ->and($imported->tasks)->toHaveCount(1);
});

test('tasks can be imported into an existing project skipping duplicate titles', function () {
    $this->project->tasks()->create(['title' => 'Istniejące']);

    $response = $this->actingAs($this->user)->post(route('projects.tasks.import', $this->project), [
        'file' => jsonUpload([
            ['title' => 'Istniejące'],
            ['title' => 'Nowe', 'priority' => 'urgent', 'tags' => ' x , y, x ', 'due_date' => '2027-01-04'],
            ['title' => 'Nowe'],
        ]),
    ]);

    $response->assertRedirect(route('projects.show', $this->project))
        ->assertSessionHas('imported', 1)
        ->assertSessionHas('skipped', 2);

    $task = $this->project->tasks()->where('title', 'Nowe')->sole();
    expect($task->priority->value)->toBe('urgent')
        ->and($task->status->value)->toBe('todo')
        ->and($task->tags)->toBe('x,y')
        ->and($task->due_date->format('Y-m-d'))->toBe('2027-01-04');
});

test('invalid task rejects the whole import', function () {
    $response = $this->actingAs($this->user)->post(route('projects.tasks.import', $this->project), [
        'file' => jsonUpload([['title' => 'OK'], ['title' => 'Zły', 'status' => 'bogus']]),
    ]);

    $response->assertSessionHasErrors(['file' => 'Zadanie #2: The selected tasks.1.status is invalid.']);
    expect(Task::count())->toBe(0);
});

test('malformed json is rejected', function () {
    $this->actingAs($this->user)
        ->post(route('projects.import'), ['file' => jsonUpload('{nope')])
        ->assertSessionHasErrors('file');

    expect(Project::count())->toBe(1);
});

test('unknown fields like project_id are ignored', function () {
    $other = Project::factory()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)->post(route('projects.tasks.import', $this->project), [
        'file' => jsonUpload([['title' => 'T', 'project_id' => $other->id, 'id' => 999]]),
    ]);

    expect($this->project->tasks()->count())->toBe(1)
        ->and($other->tasks()->count())->toBe(0);
});

test('guests cannot export or import', function () {
    $this->get(route('projects.export', $this->project))->assertRedirect(route('login'));
    $this->post(route('projects.import'), ['file' => jsonUpload([])])->assertRedirect(route('login'));
});
