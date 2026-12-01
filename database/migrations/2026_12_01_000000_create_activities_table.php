<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);
            // Kopie nazw, żeby wpis miał sens także po usunięciu projektu/zadania.
            $table->string('project_title')->nullable();
            $table->string('task_title')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->index();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }

    /** Odtwarza historię z istniejących znaczników czasu (oznaczone jako meta.backfilled). */
    private function backfill(): void
    {
        $meta = json_encode(['backfilled' => true]);
        $projects = DB::table('projects')->get(['id', 'title', 'user_id', 'created_at'])->keyBy('id');
        $rows = [];

        foreach ($projects as $p) {
            $rows[] = [
                'user_id' => $p->user_id, 'project_id' => $p->id, 'task_id' => null, 'type' => 'project.created',
                'project_title' => $p->title, 'task_title' => null, 'meta' => $meta, 'created_at' => $p->created_at,
            ];
        }

        foreach (DB::table('tasks')->get(['id', 'project_id', 'title', 'status', 'created_at', 'updated_at']) as $t) {
            $p = $projects[$t->project_id] ?? null;
            $base = [
                'user_id' => $p?->user_id, 'project_id' => $t->project_id, 'task_id' => $t->id,
                'project_title' => $p?->title, 'task_title' => $t->title,
            ];
            $rows[] = $base + ['type' => 'task.created', 'meta' => $meta, 'created_at' => $t->created_at];

            if ($t->status === 'done' && $t->updated_at && $t->updated_at !== $t->created_at) {
                $rows[] = $base + [
                    'type' => 'task.status_changed',
                    'meta' => json_encode(['backfilled' => true, 'from' => null, 'to' => 'done']),
                    'created_at' => $t->updated_at,
                ];
            }
        }

        $comments = DB::table('comments')
            ->join('tasks', 'tasks.id', '=', 'comments.task_id')
            ->get(['comments.user_id', 'comments.task_id', 'comments.created_at', 'tasks.project_id', 'tasks.title']);
        foreach ($comments as $c) {
            $rows[] = [
                'user_id' => $c->user_id, 'project_id' => $c->project_id, 'task_id' => $c->task_id, 'type' => 'comment.created',
                'project_title' => $projects[$c->project_id]->title ?? null, 'task_title' => $c->title,
                'meta' => $meta, 'created_at' => $c->created_at,
            ];
        }

        $rows = array_filter($rows, fn ($r) => $r['created_at'] !== null);
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('activities')->insert($chunk);
        }
    }
};
