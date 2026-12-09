<x-app-layout>
    <x-slot name="title">
        {{ $project->title }}
    </x-slot>

    <x-slot name="header">

        @if (session('status') === 'project-created')
        <p
            x-data="{ show: true }"
            x-show="show"
            x-transition
            x-init="setTimeout(() => show = false, 3000)"
            class="p-4 bg-green-100 text-md text-gray-600 dark:text-gray-400"
        >Projekt został utworzony.</p>
        @endif

        @if (in_array(session('status'), ['project-imported', 'tasks-imported'], true))
        <p
            x-data="{ show: true }"
            x-show="show"
            x-transition
            x-init="setTimeout(() => show = false, 5000)"
            class="mb-4 p-4 bg-green-100 text-md text-gray-600 dark:text-gray-400"
        >Zaimportowano zadań: {{ session('imported') }}@if (session('skipped')), pominięto (już istnieją): {{ session('skipped') }}@endif.</p>
        @endif

        @error('file')
            <p class="mb-4 p-4 bg-red-100 text-red-800 text-sm rounded-lg">Import nieudany: {{ $message }}</p>
        @enderror

        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $project->title }}
            </h2>
            <div class="flex space-x-2">
                <form action="{{ route('projects.tasks.import', $project) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label title="Dodaj zadania z pliku JSON (zadania o istniejących tytułach są pomijane)"
                           class="cursor-pointer inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                        </svg>
                        Importuj zadania
                        <input type="file" name="file" accept=".json,application/json" class="hidden" onchange="this.form.submit()">
                    </label>
                </form>
                <a href="{{ route('projects.export', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 16V4m0 0l-4 4m4-4l4 4" />
                    </svg>
                    Eksportuj
                </a>
                <a href="{{ route('projects.edit', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edytuj
                </a>
                <form action="{{ route('projects.destroy', $project) }}" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" 
                            class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition"
                            onclick="return confirm('Na pewno usunąć cały projekt wraz z zadaniami?')">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Usuń
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Opis projektu jako karta informacyjna -->
            @if($project->description)
            <div class="mb-6 bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 border-l-4 border-indigo-500">
                <p class="text-gray-700 dark:text-gray-300 text-lg">{{ $project->description }}</p>
            </div>
            @endif

            <!-- Główna sekcja z zadaniami -->
            <div class="bg-white dark:bg-gray-800 shadow-md rounded-xl overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                        Zadania w projekcie
                    </h2>
                    <span class="px-3 py-1 bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200 text-sm font-medium rounded-full">
                        {{ $project->tasks->count() }} zadań
                    </span>
                </div>
                
                <div class="p-6">
                    <div class="text-center py-12 text-gray-500 dark:text-gray-400 border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-lg">
                        <div>
                            <h2 class="text-2xl font-bold mb-6 text-gray-900 dark:text-white">Tablica Kanban</h2>

                            @php
                                $allTags = $project->tasks
                                    ->flatMap(fn ($t) => $t->tagsList())
                                    ->unique()
                                    ->sort()
                                    ->values();
                            @endphp

                            <div class="mb-6 text-left space-y-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="relative w-full max-w-md">
                                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                        </svg>
                                        <input type="search" id="kanban-search" placeholder="Szukaj na tablicy: tytuł, opis, tagi…"
                                               class="w-full pl-9 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                                    </div>
                                    <a href="{{ route('tasks.search', ['project' => $project->id]) }}" id="kanban-search-all"
                                       data-base="{{ route('tasks.search', ['project' => $project->id]) }}"
                                       class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">
                                        Wyszukiwanie zaawansowane →
                                    </a>
                                    <span id="kanban-search-count" class="text-sm text-gray-500 dark:text-gray-400"></span>
                                </div>
                                @if($allTags->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-2" id="tag-filter-bar">
                                        <span class="text-base font-medium text-gray-600 dark:text-gray-300 mr-1">Filtruj po tagach:</span>
                                        @foreach($allTags as $tag)
                                            <button
                                                type="button"
                                                class="tag-filter-btn px-3.5 py-1.5 rounded-full text-sm font-medium border border-purple-300 text-purple-700 dark:text-purple-300 dark:border-purple-700 hover:bg-purple-50 dark:hover:bg-purple-900/30 transition"
                                                data-tag="{{ $tag }}">
                                                {{ $tag }}
                                            </button>
                                        @endforeach
                                        <button type="button" id="tag-filter-clear"
                                                class="px-3.5 py-1.5 rounded-full text-sm font-medium text-gray-500 dark:text-gray-400 hover:underline hidden">
                                            Wyczyść filtr
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <div class="overflow-x-auto pb-4">
                                <div class="inline-flex gap-6 min-w-full">
                                    <!-- Kolumna: To Do -->
                                    <div class="min-w-[320px] max-w-[380px] bg-gray-50 dark:bg-gray-800 rounded-xl shadow-md p-4 border border-gray-200 dark:border-gray-700 flex flex-col">
                                        <div class="flex items-center justify-between mb-4">
                                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Do zrobienia</h3>
                                            <div class="flex items-center gap-2">
                                                <span class="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm rounded-full">
                                                    {{ $project->tasks->where('status', 'todo')->count() }}
                                                </span>
                                                <a href="{{ route('projects.tasks.create', [$project, 'status' => 'todo']) }}"
                                                   title="Dodaj zadanie"
                                                   class="w-8 h-8 flex items-center justify-center rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xl font-bold leading-none">
                                                    +
                                                </a>
                                            </div>
                                        </div>

                                        <div class="kanban-column space-y-4 flex-1 min-h-[200px] overflow-y-auto" data-status="todo" id="column-todo">
                                            @forelse ($project->tasks->where('status', 'todo') as $task)
                                                <div class="task-card bg-white dark:bg-gray-900 rounded-lg shadow p-4 border-l-4 
                                                    {{ $task->priority->color() }} hover:shadow-lg transition-shadow" 
                                                    x-data=""
                                                    @click="$dispatch('open-task-modal', { taskId: '{{ $task->id }}' })"
                                                    data-task-id="{{ $task->id }}" data-tags="{{ implode(',', $task->tagsList()) }}" data-search="{{ $task->title }} {{ $task->description }} {{ implode(' ', $task->tagsList()) }}" draggable="true">
                                                    <div class="task-handle cursor-move text-gray-400 mb-2">☰</div>
                                                    @if($task->tagsList())
                                                        <div class="flex flex-wrap gap-1 mb-2">
                                                            @foreach($task->tagsList() as $tag)
                                                                <span class="px-2.5 py-1 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 text-sm font-medium">{{ $tag }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    <h4 class="font-medium text-gray-900 dark:text-white mb-1">{{ $task->title }}</h4>
                                                    <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                                                        {{ $task->description ?? 'Brak opisu' }}
                                                    </p>

                                                    <div class="flex flex-wrap gap-2 text-xs">
                                                        <span class="px-2.5 py-0.5 rounded-full font-medium
                                                            {{ $task->priority->color() }}">
                                                            {{ $task->priority->label() ?? ucfirst($task->priority ?? '—') }}
                                                        </span>

                                                        @if($task->due_date)
                                                            <span class="px-2.5 py-0.5 rounded-full 
                                                                {{ $task->due_date->isPast() ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                                                Termin: {{ $task->due_date->format('d.m.Y') }}
                                                            </span>
                                                        @endif

                                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                                                            {{ $task->assignedTo?->name ?? 'Nieprzypisane' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-center text-gray-500 dark:text-gray-400 py-8 text-sm">
                                                    Brak zadań w tej kolumnie
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    <!-- Kolumna: In Progress → analogicznie jak wyżej, tylko status 'in-progress' -->
                                    <div class="min-w-[320px] max-w-[380px] bg-gray-50 dark:bg-gray-800 rounded-xl shadow-md p-4 border border-gray-200 dark:border-gray-700 flex flex-col">
                                        <!-- ... identyczna struktura ... -->
                                        <div class="flex items-center justify-between mb-4">
                                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">W trakcie</h3>
                                            <div class="flex items-center gap-2">
                                                <span class="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm rounded-full">
                                                    {{ $project->tasks->where('status', 'in-progress')->count() }}
                                                </span>
                                                <a href="{{ route('projects.tasks.create', [$project, 'status' => 'in-progress']) }}"
                                                   title="Dodaj zadanie"
                                                   class="w-8 h-8 flex items-center justify-center rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xl font-bold leading-none">
                                                    +
                                                </a>
                                            </div>
                                        </div>

                                        <div class="kanban-column space-y-4 flex-1 min-h-[200px] overflow-y-auto" data-status="in-progress" id="column-in-progress">
                                            @forelse ($project->tasks->where('status', 'in-progress') as $task)
                                                <div class="task-card bg-white dark:bg-gray-900 rounded-lg shadow p-4 border-l-4 
                                                    {{ $task->priority->color() }} hover:shadow-lg transition-shadow" 
                                                    x-data=""
                                                    @click="$dispatch('open-task-modal', { taskId: '{{ $task->id }}' })"
                                                    data-task-id="{{ $task->id }}" data-tags="{{ implode(',', $task->tagsList()) }}" data-search="{{ $task->title }} {{ $task->description }} {{ implode(' ', $task->tagsList()) }}" draggable="true">
                                                    <div class="task-handle cursor-move text-gray-400 mb-2">☰</div>
                                                    @if($task->tagsList())
                                                        <div class="flex flex-wrap gap-1 mb-2">
                                                            @foreach($task->tagsList() as $tag)
                                                                <span class="px-2.5 py-1 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 text-sm font-medium">{{ $tag }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    <h4 class="font-medium text-gray-900 dark:text-white mb-1">{{ $task->title }}</h4>
                                                    <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                                                        {{ $task->description ?? 'Brak opisu' }}
                                                    </p>

                                                    <div class="flex flex-wrap gap-2 text-xs">
                                                        <span class="px-2.5 py-0.5 rounded-full font-medium
                                                            {{ $task->priority->color() }}">
                                                            {{ $task->priority->label() ?? ucfirst($task->priority ?? '—') }}
                                                        </span>

                                                        @if($task->due_date)
                                                            <span class="px-2.5 py-0.5 rounded-full 
                                                                {{ $task->due_date->isPast() ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                                                Termin: {{ $task->due_date->format('d.m.Y') }}
                                                            </span>
                                                        @endif

                                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                                                            {{ $task->assignedTo?->name ?? 'Nieprzypisane' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-center text-gray-500 dark:text-gray-400 py-8 text-sm">
                                                    Brak zadań w tej kolumnie
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    <!-- Kolumna: Review → analogicznie -->
                                    <div class="min-w-[320px] max-w-[380px] bg-gray-50 dark:bg-gray-800 rounded-xl shadow-md p-4 border border-gray-200 dark:border-gray-700 flex flex-col">

                                        <div class="flex items-center justify-between mb-4">
                                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Do weryfikacji</h3>
                                            <div class="flex items-center gap-2">
                                                <span class="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm rounded-full">
                                                    {{ $project->tasks->where('status', 'review')->count() }}
                                                </span>
                                                <a href="{{ route('projects.tasks.create', [$project, 'status' => 'review']) }}"
                                                   title="Dodaj zadanie"
                                                   class="w-8 h-8 flex items-center justify-center rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xl font-bold leading-none">
                                                    +
                                                </a>
                                            </div>
                                        </div>

                                        <div class="kanban-column space-y-4 flex-1 min-h-[200px] overflow-y-auto" data-status="review" id="column-review">
                                            @forelse ($project->tasks->where('status', 'review') as $task)
                                                <div class="task-card bg-white dark:bg-gray-900 rounded-lg shadow p-4 border-l-4 
                                                    {{ $task->priority->color() }} hover:shadow-lg transition-shadow" 
                                                    x-data=""
                                                    @click="$dispatch('open-task-modal', { taskId: '{{ $task->id }}' })"
                                                    data-task-id="{{ $task->id }}" data-tags="{{ implode(',', $task->tagsList()) }}" data-search="{{ $task->title }} {{ $task->description }} {{ implode(' ', $task->tagsList()) }}" draggable="true">
                                                    <div class="task-handle cursor-move text-gray-400 mb-2">☰</div>
                                                    @if($task->tagsList())
                                                        <div class="flex flex-wrap gap-1 mb-2">
                                                            @foreach($task->tagsList() as $tag)
                                                                <span class="px-2.5 py-1 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 text-sm font-medium">{{ $tag }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    <h4 class="font-medium text-gray-900 dark:text-white mb-1">{{ $task->title }}</h4>
                                                    <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                                                        {{ $task->description ?? 'Brak opisu' }}
                                                    </p>

                                                    <div class="flex flex-wrap gap-2 text-xs">
                                                        <span class="px-2.5 py-0.5 rounded-full font-medium
                                                            {{ $task->priority->color() }}">
                                                            {{ $task->priority->label() ?? ucfirst($task->priority ?? '—') }}
                                                        </span>

                                                        @if($task->due_date)
                                                            <span class="px-2.5 py-0.5 rounded-full 
                                                                {{ $task->due_date->isPast() ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                                                Termin: {{ $task->due_date->format('d.m.Y') }}
                                                            </span>
                                                        @endif

                                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                                                            {{ $task->assignedTo?->name ?? 'Nieprzypisane' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-center text-gray-500 dark:text-gray-400 py-8 text-sm">
                                                    Brak zadań w tej kolumnie
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    <!-- Kolumna: Done → analogicznie -->
                                    <div class="min-w-[320px] max-w-[380px] bg-gray-50 dark:bg-gray-800 rounded-xl shadow-md p-4 border border-gray-200 dark:border-gray-700 flex flex-col">

                                        <div class="flex items-center justify-between mb-4">
                                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Zrobione</h3>
                                            <div class="flex items-center gap-2">
                                                <span class="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm rounded-full">
                                                    {{ $project->tasks->where('status', 'done')->count() }}
                                                </span>
                                                <a href="{{ route('projects.tasks.create', [$project, 'status' => 'done']) }}"
                                                   title="Dodaj zadanie"
                                                   class="w-8 h-8 flex items-center justify-center rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xl font-bold leading-none">
                                                    +
                                                </a>
                                            </div>
                                        </div>

                                        <div class="kanban-column space-y-4 flex-1 min-h-[200px] overflow-y-auto" data-status="done" id="column-done">
                                            @forelse ($project->tasks->where('status', 'done') as $task)
                                                <div class="task-card bg-white dark:bg-gray-900 rounded-lg shadow p-4 border-l-4 
                                                    {{ $task->priority->color() }} hover:shadow-lg transition-shadow" 
                                                    x-data=""
                                                    @click="$dispatch('open-task-modal', { taskId: '{{ $task->id }}' })"
                                                    data-task-id="{{ $task->id }}" data-tags="{{ implode(',', $task->tagsList()) }}" data-search="{{ $task->title }} {{ $task->description }} {{ implode(' ', $task->tagsList()) }}" draggable="true">
                                                    <div class="task-handle cursor-move text-gray-400 mb-2">☰</div>
                                                    @if($task->tagsList())
                                                        <div class="flex flex-wrap gap-1 mb-2">
                                                            @foreach($task->tagsList() as $tag)
                                                                <span class="px-2.5 py-1 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 text-sm font-medium">{{ $tag }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    <h4 class="font-medium text-gray-900 dark:text-white mb-1">{{ $task->title }}</h4>
                                                    <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                                                        {{ $task->description ?? 'Brak opisu' }}
                                                    </p>

                                                    <div class="flex flex-wrap gap-2 text-xs">
                                                        <span class="px-2.5 py-0.5 rounded-full font-medium
                                                            {{ $task->priority->color() }}">
                                                            {{ $task->priority->label() ?? ucfirst($task->priority ?? '—') }}
                                                        </span>

                                                        @if($task->due_date)
                                                            <span class="px-2.5 py-0.5 rounded-full 
                                                                {{ $task->due_date->isPast() ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                                                Termin: {{ $task->due_date->format('d.m.Y') }}
                                                            </span>
                                                        @endif

                                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                                                            {{ $task->assignedTo?->name ?? 'Nieprzypisane' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-center text-gray-500 dark:text-gray-400 py-8 text-sm">
                                                    Brak zadań w tej kolumnie
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal: podgląd + szybka edycja zadania -->
                    <div
                        x-data="taskModal"
                        x-show="open"
                        x-cloak
                        x-transition
                        @open-task-modal.window="show($event.detail.taskId, $event.detail.edit)"
                        @keydown.escape.window="editing ? cancelEdit() : close()"
                        class="fixed inset-0 z-50 overflow-y-auto text-left"
                        aria-labelledby="task-modal-title"
                        role="dialog"
                        aria-modal="true">

                        <!-- tło przyciemnione -->
                        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" @click="editing || close()"></div>

                        <!-- okno modalne -->
                        <div class="relative min-h-screen flex items-center justify-center p-4 pointer-events-none">
                            <div class="relative pointer-events-auto bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">

                                <!-- nagłówek -->
                                <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center gap-4 sticky top-0 bg-white dark:bg-gray-800 z-10">
                                    <h2 id="task-modal-title" class="text-xl font-bold text-gray-900 dark:text-white"
                                        x-text="editing ? 'Edycja zadania' : (task ? task.title : 'Ładowanie...')"></h2>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" x-show="task && !editing && !loading" @click="startEdit()"
                                                class="inline-flex items-center px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-lg transition">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edytuj
                                        </button>
                                        <button type="button" @click="close()" aria-label="Zamknij"
                                                class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- podgląd -->
                                <div class="p-6" x-show="!loading && !editing" x-transition>
                                    <template x-if="task">
                                        <div>
                                            <template x-if="task.tags.length">
                                                <div class="flex flex-wrap gap-1.5 mb-4">
                                                    <template x-for="tag in task.tags" :key="tag">
                                                        <a :href="'{{ route('tasks.search') }}?q=' + encodeURIComponent('#' + tag)"
                                                           class="px-2.5 py-1 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 text-sm font-medium hover:underline"
                                                           x-text="tag" title="Pokaż wszystkie zadania z tym tagiem"></a>
                                                    </template>
                                                </div>
                                            </template>

                                            <p class="text-gray-700 dark:text-gray-300 mb-6 whitespace-pre-line" x-text="task.description || 'Brak opisu'"></p>

                                            <div class="flex flex-wrap gap-3 mb-6">
                                                <span x-bind:class="task.priorityClass" class="px-3 py-1 rounded-full text-sm font-medium" x-text="task.priorityLabel"></span>
                                                <span x-bind:class="task.statusClass" class="px-3 py-1 rounded-full text-sm font-medium" x-text="task.statusLabel"></span>
                                                <span x-show="task.due_date" :class="task.dueDateClass" class="px-3 py-1 rounded-full text-sm font-medium" x-text="'Termin: ' + task.due_date"></span>
                                            </div>

                                            <div class="mt-8">
                                                <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Komentarze</h3>

                                                <template x-if="task.comments && task.comments.length > 0">
                                                    <div class="space-y-4">
                                                        <template x-for="comment in task.comments" :key="comment.id">
                                                            <div class="bg-gray-50 dark:bg-gray-900 p-4 rounded-lg">
                                                                <div class="flex items-center space-x-3">
                                                                    <div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-medium">
                                                                        <span x-text="comment.user?.name?.charAt(0) || '?'"></span>
                                                                    </div>
                                                                    <div>
                                                                        <p class="font-medium text-gray-900 dark:text-gray-100" x-text="comment.user?.name || 'Użytkownik'"></p>
                                                                        <p class="text-xs text-gray-500" x-text="comment.created_at"></p>
                                                                    </div>
                                                                </div>
                                                                <p class="mt-2 text-gray-700 dark:text-gray-300 whitespace-pre-line" x-text="comment.body"></p>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <template x-if="!task.comments || task.comments.length === 0">
                                                    <p class="text-gray-500 text-sm">Brak komentarzy</p>
                                                </template>

                                                <form @submit.prevent="addComment" class="mt-6">
                                                    <textarea
                                                        x-model="newComment"
                                                        rows="3"
                                                        class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                        placeholder="Napisz komentarz..."></textarea>
                                                    <div class="mt-3 flex justify-end">
                                                        <button
                                                            type="submit"
                                                            class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50"
                                                            :disabled="!newComment.trim()">
                                                            Dodaj
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <!-- edycja -->
                                <template x-if="task && editing">
                                    <form @submit.prevent="save()" @keydown.ctrl.enter.prevent="save()" @keydown.meta.enter.prevent="save()"
                                          class="p-6 space-y-5">
                                        <div>
                                            <label for="modal-title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tytuł zadania *</label>
                                            <input type="text" id="modal-title" x-model="form.title" x-init="$nextTick(() => $el.focus())" required maxlength="255"
                                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white sm:text-sm">
                                            <p x-show="errors.title" x-text="errors.title?.[0]" class="mt-1 text-sm text-red-600"></p>
                                        </div>

                                        <div>
                                            <label for="modal-description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Opis</label>
                                            <textarea id="modal-description" x-model="form.description" rows="5"
                                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white sm:text-sm"></textarea>
                                            <p x-show="errors.description" x-text="errors.description?.[0]" class="mt-1 text-sm text-red-600"></p>
                                        </div>

                                        <div>
                                            <label for="modal-tags" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tagi</label>
                                            <x-tag-input id="modal-tags" x-modelable="tags" x-model="form.tags" />
                                            <p x-show="errors.tags" x-text="errors.tags?.[0]" class="mt-1 text-sm text-red-600"></p>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div>
                                                <label for="modal-priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Priorytet</label>
                                                <select id="modal-priority" x-model="form.priority"
                                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white sm:text-sm">
                                                    @foreach (\App\Enums\TaskPriority::cases() as $p)
                                                        <option value="{{ $p->value }}">{{ $p->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label for="modal-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                                                <select id="modal-status" x-model="form.status"
                                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white sm:text-sm">
                                                    <option value="todo">Do zrobienia</option>
                                                    <option value="in-progress">W trakcie</option>
                                                    <option value="review">Do weryfikacji</option>
                                                    <option value="done">Zrobione</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="modal-due" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Termin</label>
                                                <input type="date" id="modal-due" x-model="form.due_date"
                                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white sm:text-sm">
                                                <p x-show="errors.due_date" x-text="errors.due_date?.[0]" class="mt-1 text-sm text-red-600"></p>
                                            </div>
                                        </div>

                                        <p x-show="error" x-text="error" class="p-3 rounded-lg bg-red-100 text-red-800 text-sm"></p>

                                        <div class="flex items-center justify-between gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                                            <span class="text-xs text-gray-500 dark:text-gray-400">Ctrl+Enter zapisuje, Esc anuluje</span>
                                            <div class="flex items-center gap-3">
                                                <button type="button" @click="cancelEdit()"
                                                        class="text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200 text-sm">
                                                    Anuluj
                                                </button>
                                                <button type="submit" :disabled="saving || !form.title.trim()"
                                                        class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 disabled:opacity-50"
                                                        x-text="saving ? 'Zapisywanie…' : 'Zapisz'"></button>
                                            </div>
                                        </div>
                                    </form>
                                </template>

                                <!-- loader -->
                                <div class="p-12 text-center" x-show="loading">
                                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600 mx-auto"></div>
                                    <p class="mt-4 text-gray-600 dark:text-gray-400">Ładowanie szczegółów zadania...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                    document.addEventListener('alpine:init', () => {
    const jsonHeaders = () => ({
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    });

    Alpine.data('taskModal', () => ({
        open: false,
        task: null,
        loading: false,
        newComment: '',
        editing: false,
        saving: false,
        changed: false, // po zapisie odświeżamy tablicę przy zamknięciu
        form: {},
        errors: {},
        error: '',

        init() {
            // Link z wyszukiwarki: /projects/1?task=5 (opcjonalnie &edit=1) otwiera zadanie od razu.
            const params = new URLSearchParams(window.location.search);
            if (params.get('task')) this.show(params.get('task'), params.get('edit') === '1');
        },

        async show(taskId, edit = false) {
            this.open = true;
            this.editing = false;
            this.task = null;
            this.setUrlTask(taskId);
            await this.fetchTask(taskId);
            if (edit && this.task) this.startEdit();
        },

        close() {
            this.open = false;
            this.editing = false;
            this.setUrlTask(null);
            if (this.changed) window.location.reload();
        },

        setUrlTask(taskId) {
            const url = new URL(window.location.href);
            url.searchParams.delete('edit');
            taskId ? url.searchParams.set('task', taskId) : url.searchParams.delete('task');
            history.replaceState(null, '', url);
        },

        async fetchTask(taskId) {
            this.loading = true;
            try {
                const response = await fetch(`/tasks/${taskId}/details`, { headers: jsonHeaders() });
                if (!response.ok) throw new Error('Błąd ładowania');
                this.task = this.decorate(await response.json());
            } catch (error) {
                console.error(error);
                this.open = false;
                alert('Nie udało się załadować szczegółów zadania');
            } finally {
                this.loading = false;
            }
        },

        decorate(data) {
            return {
                ...data,
                tags: data.tags ?? [],
                priorityClass: this.getPriorityClass(data.priority),
                priorityLabel: this.getPriorityLabel(data.priority),
                statusClass: this.getStatusClass(data.status),
                statusLabel: this.getStatusLabel(data.status),
                dueDateClass: data.due_date && new Date(data.due_date) < new Date().setHours(0, 0, 0, 0)
                    ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                    : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
            };
        },

        startEdit() {
            this.form = {
                title: this.task.title,
                description: this.task.description ?? '',
                tags: [...this.task.tags],
                priority: this.task.priority,
                status: this.task.status,
                due_date: this.task.due_date ?? '',
            };
            this.errors = {};
            this.error = '';
            this.editing = true;
        },

        cancelEdit() {
            this.editing = false;
        },

        async save() {
            if (this.saving || !this.form.title.trim()) return;
            this.saving = true;
            this.errors = {};
            this.error = '';

            try {
                const response = await fetch(`/tasks/${this.task.id}`, {
                    method: 'PATCH',
                    headers: jsonHeaders(),
                    body: JSON.stringify({ ...this.form, tags: this.form.tags.join(','), due_date: this.form.due_date || null }),
                });

                if (response.status === 422) {
                    this.errors = (await response.json()).errors ?? {};
                    return;
                }
                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const comments = this.task.comments;
                this.task = this.decorate({ ...(await response.json()), comments });
                this.editing = false;
                this.changed = true;
            } catch (error) {
                console.error(error);
                this.error = 'Nie udało się zapisać zmian. Spróbuj ponownie.';
            } finally {
                this.saving = false;
            }
        },

        async addComment() {
            if (!this.newComment.trim()) return;

            try {
                const response = await fetch(`/tasks/${this.task.id}/comments`, {
                    method: 'POST',
                    headers: jsonHeaders(),
                    body: JSON.stringify({ body: this.newComment })
                });

                if (!response.ok) throw new Error('Błąd dodawania komentarza');

                this.task.comments.unshift(await response.json());
                this.newComment = '';
            } catch (error) {
                console.error(error);
                alert('Nie udało się dodać komentarza');
            }
        },

        getPriorityClass(p) {
            const map = {
                'low': 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                'medium': 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                'high': 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
                'urgent': 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
            };
            return map[p] || 'bg-gray-100 text-gray-800';
        },

        getPriorityLabel(p) {
            const map = { 'low': 'Niski', 'medium': 'Średni', 'high': 'Wysoki', 'urgent': 'Pilny' };
            return map[p] || p;
        },

        getStatusClass(s) {
            const map = {
                'todo': 'bg-gray-100 text-gray-800',
                'in-progress': 'bg-yellow-100 text-yellow-800',
                'review': 'bg-purple-100 text-purple-800',
                'done': 'bg-green-100 text-green-800'
            };
            return map[s] || 'bg-gray-100 text-gray-800';
        },

        getStatusLabel(s) {
            const map = { 'todo': 'Do zrobienia', 'in-progress': 'W trakcie', 'review': 'Do weryfikacji', 'done': 'Zrobione' };
            return map[s] || s;
        }
    }));
});
                    </script>

                    <div class="mt-10 bg-white dark:bg-gray-800 shadow rounded-xl p-6">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-semibold">Zadania</h2>
                            <a href="{{ route('projects.tasks.create', $project) }}"
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                + Nowe zadanie
                            </a>
                        </div>

                        @if($project->tasks->isEmpty())
                            <p class="text-gray-500 text-center py-8">Brak zadań w tym projekcie.</p>
                        @else
                            <div class="space-y-4">
                                @foreach($project->tasks as $task)
                                    <div class="border-l-4 pl-4 {{ $task->priority->color() }} flex justify-between items-start">
                                        <div>
                                            <h3 class="font-medium">{{ $task->title }}</h3>
                                            <p class="text-sm text-gray-600">{{ Str::limit($task->description, 80) }}</p>
                                            <div class="text-xs text-gray-500 mt-1">
                                                Priorytet: {{ $task->priority->label() ?? $task->priority }}
                                                • Status: {{ ucfirst($task->status->value) }}
                                                • Termin: {{ $task->due_date ?? '—' }}
                                            </div>
                                        </div>
                                        <div class="flex space-x-3 text-sm">
                                            <a href="{{ route('projects.tasks.edit', [$project, $task]) }}" class="text-amber-600 hover:underline">Edytuj</a>
                                            <form action="{{ route('projects.tasks.destroy', [$project, $task]) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline"
                                                        onclick="return confirm('Usunąć to zadanie?')">Usuń</button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>