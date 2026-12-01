<x-app-layout>
    <x-slot name="title">
        Aktywność
    </x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Aktywność
            </h2>
            <form method="GET" action="{{ route('activity.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="project" onchange="this.form.submit()"
                        class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                    <option value="">Wszystkie projekty</option>
                    @foreach ($projects as $p)
                        <option value="{{ $p->id }}" @selected($projectId === $p->id)>{{ $p->title }}</option>
                    @endforeach
                </select>
                <select name="year" onchange="this.form.submit()"
                        class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                    <option value="">Ostatnie 12 miesięcy</option>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </x-slot>

    @php
        $query = fn (array $extra) => route('activity.index', array_filter(['project' => $projectId, 'year' => $year] + $extra));
        $pl = fn ($date) => $date->locale('pl');
        $weekdayLabels = ['Pn', '', 'Śr', '', 'Pt', '', ''];
    @endphp

    <style>
        .hm-cell { width: 13px; height: 13px; border-radius: 3px; display: block; outline-offset: 1px; }
        .hm-0 { background: #ebedf0; } .hm-1 { background: #9be9a8; } .hm-2 { background: #40c463; }
        .hm-3 { background: #30a14e; } .hm-4 { background: #216e39; }
        .hm-out { visibility: hidden; }
        .hm-selected { outline: 2px solid #6366f1; }
        a.hm-cell:hover { outline: 2px solid #9ca3af; }
        @media (prefers-color-scheme: dark) {
            .hm-0 { background: #1f2937; } .hm-1 { background: #0e4429; } .hm-2 { background: #006d32; }
            .hm-3 { background: #26a641; } .hm-4 { background: #39d353; }
        }
    </style>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Heatmapa --}}
            <div class="bg-white dark:bg-gray-800 shadow-md rounded-xl p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $stats['total'] }} {{ $stats['total'] === 1 ? 'zdarzenie' : 'zdarzeń' }}
                        {{ $year ? "w $year" : 'w ostatnich 12 miesiącach' }}
                    </h3>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Strefa czasowa: {{ $tz }}</span>
                </div>

                <div class="overflow-x-auto pb-2">
                    <div class="inline-flex gap-[3px]">
                        {{-- Etykiety dni tygodnia --}}
                        <div class="flex flex-col gap-[3px] pr-1 pt-[18px] text-[10px] leading-[13px] text-gray-500 dark:text-gray-400">
                            @foreach ($weekdayLabels as $label)
                                <span class="h-[13px]">{{ $label }}</span>
                            @endforeach
                        </div>

                        @foreach ($weeks as $week)
                            @php
                                $firstOfMonth = collect($week)->first(fn ($c) => $c['inRange'] && $c['date']->day === 1);
                            @endphp
                            <div class="flex flex-col gap-[3px]">
                                <span class="h-[15px] text-[10px] text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $firstOfMonth ? $pl($firstOfMonth['date'])->translatedFormat('M') : '' }}
                                </span>
                                @foreach ($week as $cell)
                                    @if (! $cell['inRange'])
                                        <span class="hm-cell hm-out"></span>
                                    @else
                                        @php
                                            $isSelected = $cell['date']->isSameDay($selected);
                                            $tip = ($cell['count'] ?: 'Brak') . ' ' . ($cell['count'] === 1 ? 'zdarzenie' : 'zdarzeń') . ', ' . $pl($cell['date'])->translatedFormat('l, j F Y');
                                        @endphp
                                        <a href="{{ $query(['day' => $cell['date']->format('Y-m-d')]) }}#day"
                                           title="{{ $tip }}" aria-label="{{ $tip }}"
                                           class="hm-cell hm-{{ $cell['level'] }} {{ $isSelected ? 'hm-selected' : '' }}"></a>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-4 text-xs text-gray-500 dark:text-gray-400">
                    <div class="flex flex-wrap gap-x-6 gap-y-1">
                        <span>Aktywne dni: <strong class="text-gray-800 dark:text-gray-200">{{ $stats['activeDays'] }}</strong></span>
                        @if ($stats['bestDay'])
                            <span>Najbardziej pracowity:
                                <a href="{{ $query(['day' => $stats['bestDay']->format('Y-m-d')]) }}#day" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                    {{ $pl($stats['bestDay'])->translatedFormat('j F Y') }}</a>
                                ({{ $stats['bestCount'] }})
                            </span>
                        @endif
                        <span>Najdłuższa seria: <strong class="text-gray-800 dark:text-gray-200">{{ $stats['longestStreak'] }} dni</strong></span>
                        @if ($year === null || $year === now($tz)->year)
                            <span>Obecna seria: <strong class="text-gray-800 dark:text-gray-200">{{ $stats['currentStreak'] }} dni</strong></span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        Mniej
                        @foreach (range(0, 4) as $lvl)
                            <span class="hm-cell hm-{{ $lvl }}"></span>
                        @endforeach
                        Więcej
                    </div>
                </div>
            </div>

            {{-- Szczegóły dnia --}}
            <div id="day" class="bg-white dark:bg-gray-800 shadow-md rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <a href="{{ $query(['day' => $selected->subDay()->format('Y-m-d')]) }}#day"
                           class="px-2 py-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-300" title="Poprzedni dzień">&larr;</a>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ ucfirst($pl($selected)->translatedFormat('l, j F Y')) }}
                        </h3>
                        @if ($selected->lt(now($tz)->startOfDay()))
                            <a href="{{ $query(['day' => $selected->addDay()->format('Y-m-d')]) }}#day"
                               class="px-2 py-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-300" title="Następny dzień">&rarr;</a>
                        @endif
                    </div>
                    <form method="GET" action="{{ route('activity.index') }}#day" class="flex items-center gap-2">
                        @if ($projectId)<input type="hidden" name="project" value="{{ $projectId }}">@endif
                        @if ($year)<input type="hidden" name="year" value="{{ $year }}">@endif
                        <input type="date" name="day" value="{{ $selected->format('Y-m-d') }}" max="{{ now($tz)->format('Y-m-d') }}"
                               onchange="this.form.submit()"
                               class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm">
                    </form>
                </div>

                <div class="p-6 grid gap-8 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">
                            Co się działo ({{ $dayActivities->count() }})
                        </h4>
                        @forelse ($dayActivities as $a)
                            <div class="flex gap-3 py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <time datetime="{{ $a->created_at->toIso8601String() }}"
                                      class="w-12 shrink-0 font-mono text-sm text-gray-500 dark:text-gray-400">
                                    {{ $a->created_at->setTimezone($tz)->format('H:i') }}
                                </time>
                                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $a->color() }}"></span>
                                <div class="min-w-0 text-sm">
                                    <div class="text-gray-900 dark:text-gray-100">
                                        <span class="font-medium">{{ $a->label() }}</span>
                                        @if ($a->task_title)
                                            · <span>{{ $a->task_title }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        @if ($a->project_id)
                                            <a href="{{ route('projects.show', $a->project_id) }}" class="hover:underline">{{ $a->project_title }}</a>
                                        @elseif ($a->project_title)
                                            {{ $a->project_title }} (usunięty)
                                        @endif
                                        @if (! empty($a->meta['fields']))
                                            · zmieniono: {{ implode(', ', $a->meta['fields']) }}
                                        @endif
                                        @if ($a->user)
                                            · {{ $a->user->name }}
                                        @endif
                                        @if (! empty($a->meta['backfilled']))
                                            · <span title="Odtworzone z dat zapisanych w bazie przed włączeniem dziennika">odtworzone</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">Tego dnia nic nie zapisano.</p>
                        @endforelse
                    </div>

                    <div>
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">
                            Termin tego dnia ({{ $dueTasks->count() }})
                        </h4>
                        @forelse ($dueTasks as $t)
                            <a href="{{ route('projects.show', $t->project_id) }}"
                               class="block py-2 border-b border-gray-100 dark:border-gray-700 last:border-0 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <span class="{{ $t->status->value === 'done' ? 'line-through text-gray-400' : 'text-gray-900 dark:text-gray-100' }}">{{ $t->title }}</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $t->project?->title }} · {{ $t->status->value }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">Brak zadań z terminem na ten dzień.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
