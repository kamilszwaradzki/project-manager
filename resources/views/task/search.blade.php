<x-app-layout>
    <x-slot name="title">
        {{ $search->query !== '' ? $search->query.' – ' : '' }}Szukaj zadań
    </x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Zadania
        </h2>
    </x-slot>

    @php
        $statusLabels = ['todo' => 'Do zrobienia', 'in-progress' => 'W trakcie', 'review' => 'Do weryfikacji', 'done' => 'Zrobione'];
        $statusClasses = [
            'todo' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200',
            'in-progress' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
            'review' => 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
            'done' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        ];
        // Link z dopisanym/podmienionym tagiem w zapytaniu
        $withTag = fn (string $tag) => route('tasks.search', array_filter([
            'q' => trim($search->query.' #'.(str_contains($tag, ' ') ? '"'.$tag.'"' : $tag)),
        ] + array_diff_key($filters, ['q' => 1, 'sort' => 1])));
    @endphp

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Formularz wyszukiwania --}}
            <form method="GET" action="{{ route('tasks.search') }}"
                  class="bg-white dark:bg-gray-800 shadow-md rounded-xl p-5 space-y-4">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                    </svg>
                    <input type="search" name="q" value="{{ $search->query }}" autofocus
                           placeholder='Szukaj w tytułach, opisach, tagach i komentarzach… np. upload #security "testy IDOR"'
                           class="w-full pl-10 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <select name="project" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                        <option value="">Wszystkie projekty</option>
                        @foreach ($projects as $p)
                            <option value="{{ $p->id }}" @selected(($filters['project'] ?? null) == $p->id)>{{ $p->title }}</option>
                        @endforeach
                    </select>
                    <select name="status" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                        <option value="">Każdy status</option>
                        @foreach ($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="priority" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                        <option value="">Każdy priorytet</option>
                        @foreach (\App\Enums\TaskPriority::cases() as $p)
                            <option value="{{ $p->value }}" @selected(($filters['priority'] ?? null) === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                    <select name="sort" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                        <option value="relevance" @selected($filters['sort'] === 'relevance')>Sortuj: trafność</option>
                        <option value="due" @selected($filters['sort'] === 'due')>Sortuj: termin</option>
                        <option value="updated" @selected($filters['sort'] === 'updated')>Sortuj: ostatnio zmienione</option>
                        <option value="created" @selected($filters['sort'] === 'created')>Sortuj: najnowsze</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">
                        Szukaj
                    </button>
                    @if ($search->query !== '' || array_filter(array_diff_key($filters, ['sort' => 1])))
                        <a href="{{ route('tasks.search') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:underline">Wyczyść</a>
                    @endif
                </div>

                @if ($popularTags)
                    <div class="flex flex-wrap items-center gap-1.5 text-sm">
                        <span class="text-gray-500 dark:text-gray-400 mr-1">Popularne tagi:</span>
                        @foreach ($popularTags as $tag => $count)
                            <a href="{{ $withTag($tag) }}"
                               class="px-2 py-0.5 rounded border border-purple-300 dark:border-purple-700 text-purple-700 dark:text-purple-300 hover:bg-purple-50 dark:hover:bg-purple-900/30">
                                {{ $tag }} <span class="text-xs opacity-60">{{ $count }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </form>

            {{-- Wyniki --}}
            <div class="flex items-baseline justify-between text-sm text-gray-600 dark:text-gray-400">
                <span>
                    Znaleziono: <strong class="text-gray-900 dark:text-white">{{ $tasks->total() }}</strong>
                    {{ $tasks->total() === 1 ? 'zadanie' : 'zadań' }}
                </span>
                @if ($search->tags)
                    <span>Tagi: {{ implode(', ', array_map(fn ($t) => '#'.$t, $search->tags)) }}</span>
                @endif
            </div>

            <div class="space-y-3 [&_mark]:bg-yellow-200 [&_mark]:rounded-sm [&_mark]:px-0.5 dark:[&_mark]:bg-yellow-600/60 dark:[&_mark]:text-white">
                @forelse ($tasks as $task)
                    <div class="bg-white dark:bg-gray-800 shadow-sm hover:shadow-md transition-shadow rounded-xl p-5 border-l-4 {{ $task->priority->color() }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('projects.show', [$task->project_id, 'task' => $task->id]) }}"
                                   class="text-lg font-semibold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400">
                                    {{ $search->highlight($task->title) }}
                                </a>
                                <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    <a href="{{ route('projects.show', $task->project_id) }}" class="hover:underline">{{ $task->project?->title }}</a>
                                    · utworzone {{ $task->created_at?->format('d.m.Y') }}
                                    @if ($task->matched_comments)
                                        · trafienia w komentarzach: {{ $task->matched_comments }}
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('projects.show', [$task->project_id, 'task' => $task->id, 'edit' => 1]) }}"
                                   class="text-sm text-amber-600 dark:text-amber-400 hover:underline">Edytuj</a>
                            </div>
                        </div>

                        @if ($task->description)
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $search->snippet($task->description) }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-0.5 rounded-full font-medium {{ $statusClasses[$task->status->value] ?? '' }}">
                                {{ $statusLabels[$task->status->value] ?? $task->status->value }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full font-medium {{ $task->priority->color() }}">{{ $task->priority->label() }}</span>
                            @if ($task->due_date)
                                <span class="px-2.5 py-0.5 rounded-full {{ $task->due_date->isPast() && $task->status->value !== 'done' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                    Termin: {{ $task->due_date->format('d.m.Y') }}
                                </span>
                            @endif
                            @foreach ($task->tagsList() as $tag)
                                <a href="{{ $withTag($tag) }}" title="Zawęź do tagu {{ $tag }}"
                                   class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 font-medium hover:underline">{{ $search->highlight($tag) }}</a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-10 text-center text-gray-500 dark:text-gray-400">
                        Brak zadań pasujących do wyszukiwania.
                        @if ($search->query !== '')
                            <p class="mt-2 text-sm">Spróbuj krótszego słowa albo usuń któryś filtr. Polskie znaki nie mają znaczenia („lodz” = „łódź”).</p>
                        @endif
                    </div>
                @endforelse
            </div>

            <div>
                {{ $tasks->links() }}
            </div>

            <details class="text-sm text-gray-500 dark:text-gray-400">
                <summary class="cursor-pointer">Jak szukać?</summary>
                <ul class="mt-2 ml-5 list-disc space-y-1">
                    <li>Kilka słów: zadanie musi zawierać wszystkie (w tytule, opisie, tagach lub komentarzach).</li>
                    <li><code>"dokładna fraza"</code> – w cudzysłowie.</li>
                    <li><code>#tag</code> – tylko zadania z tym tagiem, np. <code>#t3 #security</code>.</li>
                    <li>Wielkość liter i polskie znaki nie mają znaczenia.</li>
                </ul>
            </details>
        </div>
    </div>
</x-app-layout>
