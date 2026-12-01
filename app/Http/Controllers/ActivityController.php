<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kalendarz aktywności w stylu heatmapy GitHuba + szczegóły wybranego dnia. */
class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $tz = config('app.display_timezone');
        $today = CarbonImmutable::now($tz)->startOfDay();

        $validated = $request->validate([
            'year' => 'nullable|integer|min:2000|max:'.$today->year,
            'day' => 'nullable|date_format:Y-m-d',
            'project' => 'nullable|integer|exists:projects,id',
        ]);
        $year = $validated['year'] ?? null;
        $projectId = $validated['project'] ?? null;

        // Zakres: wybrany rok albo ostatnie 12 miesięcy, zawsze od poniedziałku.
        [$from, $to] = $year
            ? [CarbonImmutable::create($year, 1, 1, 0, 0, 0, $tz), CarbonImmutable::create($year, 12, 31, 0, 0, 0, $tz)]
            : [$today->subWeeks(52)->startOfWeek(), $today];
        $gridStart = $from->startOfWeek();
        $gridEnd = $to->endOfWeek()->startOfDay();

        $scope = fn ($q) => $q->when($projectId, fn ($q) => $q->where('project_id', $projectId));

        // Zliczanie po lokalnym dniu (w bazie UTC).
        $counts = [];
        Activity::query()->tap($scope)
            ->whereBetween('created_at', [$from->utc(), $to->endOfDay()->utc()])
            ->pluck('created_at')
            ->each(function ($at) use (&$counts, $tz) {
                $key = $at->setTimezone($tz)->format('Y-m-d');
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            });

        $max = $counts ? max($counts) : 0;
        $weeks = [];
        for ($day = $gridStart; $day <= $gridEnd; $day = $day->addDay()) {
            $key = $day->format('Y-m-d');
            $count = $counts[$key] ?? 0;
            $weeks[intdiv($gridStart->diffInDays($day), 7)][] = [
                'date' => $day,
                'count' => $count,
                'level' => $this->level($count, $max),
                'inRange' => $day >= $from && $day <= $to,
            ];
        }

        // Wybrany dzień: z parametru albo ostatni aktywny.
        $selected = isset($validated['day'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $validated['day'], $tz)->startOfDay()
            : ($counts ? CarbonImmutable::createFromFormat('Y-m-d', max(array_keys($counts)), $tz)->startOfDay() : $today);

        $dayActivities = Activity::query()->tap($scope)
            ->with('user:id,name')
            ->whereBetween('created_at', [$selected->utc(), $selected->endOfDay()->utc()])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $dueTasks = Task::query()
            ->with('project:id,title')
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->whereDate('due_date', $selected->format('Y-m-d'))
            ->orderBy('title')
            ->get();

        $firstYear = Activity::min('created_at');
        $firstYear = $firstYear ? CarbonImmutable::parse($firstYear)->setTimezone($tz)->year : $today->year;

        return view('activity.index', [
            'weeks' => $weeks,
            'stats' => $this->stats($counts, $today, $year === null || $year === $today->year),
            'selected' => $selected,
            'dayActivities' => $dayActivities,
            'dueTasks' => $dueTasks,
            'year' => $year,
            'years' => range($today->year, min($firstYear, $today->year)),
            'projects' => Project::orderBy('title')->get(['id', 'title']),
            'projectId' => $projectId,
            'tz' => $tz,
        ]);
    }

    /** Poziom 0–4 jak na GitHubie, liczony względem najbardziej pracowitego dnia w zakresie. */
    private function level(int $count, int $max): int
    {
        if ($count === 0 || $max === 0) {
            return 0;
        }

        return min(4, max(1, (int) ceil($count / $max * 4)));
    }

    private function stats(array $counts, CarbonImmutable $today, bool $includesToday): array
    {
        ksort($counts);
        $longest = $run = 0;
        $prev = null;
        foreach (array_keys($counts) as $key) {
            $date = CarbonImmutable::createFromFormat('Y-m-d', $key, $today->timezone)->startOfDay();
            $run = $prev && $prev->addDay()->equalTo($date) ? $run + 1 : 1;
            $longest = max($longest, $run);
            $prev = $date;
        }

        // Bieżąca seria liczy się od dziś albo od wczoraj (dzisiaj jeszcze może coś dojść).
        $current = 0;
        if ($includesToday) {
            $day = isset($counts[$today->format('Y-m-d')]) ? $today : $today->subDay();
            while (isset($counts[$day->format('Y-m-d')])) {
                $current++;
                $day = $day->subDay();
            }
        }

        $bestDay = $counts ? array_search(max($counts), $counts, true) : null;

        return [
            'total' => array_sum($counts),
            'activeDays' => count($counts),
            'bestDay' => $bestDay ? CarbonImmutable::createFromFormat('Y-m-d', $bestDay, $today->timezone) : null,
            'bestCount' => $counts ? max($counts) : 0,
            'currentStreak' => $current,
            'longestStreak' => $longest,
        ];
    }
}
