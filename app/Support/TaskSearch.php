<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Wyszukiwanie zadań po tytule, opisie, tagach i komentarzach.
 *
 * Dopasowanie robimy w PHP, a nie przez SQL LIKE: SQLite porównuje bez rozróżniania wielkości liter
 * tylko znaki ASCII, a chcemy, żeby "lodz" znajdowało "Łódź". Przy setkach/tysiącach zadań to wystarcza.
 *
 * Składnia zapytania: słowa (wszystkie muszą wystąpić), "fraza w cudzysłowie", #tag (dokładny tag).
 */
class TaskSearch
{
    /** @var list<string> złożone (bez ogonków, małe litery) słowa/frazy */
    public readonly array $terms;

    /** @var list<string> złożone tagi wymagane przez #tag */
    public readonly array $tags;

    public function __construct(public readonly string $query)
    {
        preg_match_all('/"([^"]+)"|(\S+)/u', $query, $m, PREG_SET_ORDER);

        $terms = $tags = [];
        foreach ($m as $match) {
            $token = $match[1] !== '' ? $match[1] : $match[2];
            if ($match[1] === '' && str_starts_with($token, '#') && mb_strlen($token) > 1) {
                $tags[] = self::fold(mb_substr($token, 1));
            } elseif (($folded = self::fold($token)) !== '') {
                $terms[] = $folded;
            }
        }

        $this->terms = array_values(array_unique($terms));
        $this->tags = array_values(array_unique($tags));
    }

    public function isEmpty(): bool
    {
        return ! $this->terms && ! $this->tags;
    }

    public static function fold(string $text): string
    {
        return Str::lower(Str::ascii(trim($text)));
    }

    /**
     * Zwraca pasujące zadania posortowane wg trafności, z polami: score, matchedComments.
     *
     * @param  Collection<int, Task>  $tasks  zadania z załadowanymi comments
     * @return Collection<int, Task>
     */
    public function filter(Collection $tasks): Collection
    {
        if ($this->isEmpty()) {
            return $tasks;
        }

        return $tasks->filter(function (Task $task) {
            $tags = array_map(self::fold(...), $task->tagsList());
            if (array_diff($this->tags, $tags)) {
                return false;
            }

            $title = self::fold($task->title);
            $description = self::fold((string) $task->description);
            $tagText = implode(' ', $tags);
            $comments = $task->comments->map(fn ($c) => self::fold($c->body));

            $score = 0;
            $matchedComments = 0;
            foreach ($this->terms as $term) {
                $inComments = $comments->filter(fn ($c) => str_contains($c, $term))->count();
                $termScore = (str_contains($title, $term) ? 10 + (str_starts_with($title, $term) ? 5 : 0) : 0)
                    + (str_contains($tagText, $term) ? 6 : 0)
                    + (str_contains($description, $term) ? 3 : 0)
                    + min($inComments, 3);

                if ($termScore === 0) {
                    return false; // każde słowo musi gdzieś wystąpić
                }
                $score += $termScore;
                $matchedComments = max($matchedComments, $inComments);
            }

            $task->setAttribute('score', $score + count($this->tags) * 6);
            $task->setAttribute('matched_comments', $matchedComments);

            return true;
        })->sortByDesc('score')->values();
    }

    /** Tekst z trafieniami w <mark>, bezpiecznie escapowany. */
    public function highlight(?string $text): HtmlString
    {
        return new HtmlString($this->render(mb_str_split((string) $text), $this->marks((string) $text)));
    }

    /** Fragment opisu wokół pierwszego trafienia (albo początek opisu). */
    public function snippet(?string $text, int $length = 180): HtmlString
    {
        $chars = mb_str_split((string) $text);
        $marks = $this->marks((string) $text);
        $first = $marks ? min(array_keys($marks)) : 0;

        $start = max(0, $first - 60);
        $slice = array_slice($chars, $start, $length, true);
        $html = $this->render($slice, $marks);

        return new HtmlString(($start > 0 ? '…' : '').$html.($start + $length < count($chars) ? '…' : ''));
    }

    /** @return array<int, true> indeksy znaków (w tekście oryginalnym) do podświetlenia */
    private function marks(string $text): array
    {
        $needles = array_merge($this->terms, $this->tags);
        if (! $needles || $text === '') {
            return [];
        }

        // Składamy tekst znak po znaku, pamiętając, z którego znaku oryginału pochodzi każdy bajt.
        $folded = '';
        $map = [];
        foreach (mb_str_split($text) as $i => $char) {
            $f = self::fold($char);
            $f = $f === '' ? ($char === ' ' ? ' ' : '?') : $f;
            for ($k = 0; $k < strlen($f); $k++) {
                $map[] = $i;
            }
            $folded .= $f;
        }

        $marks = [];
        foreach ($needles as $needle) {
            $offset = 0;
            while (($pos = strpos($folded, $needle, $offset)) !== false) {
                for ($b = $pos; $b < $pos + strlen($needle); $b++) {
                    $marks[$map[$b]] = true;
                }
                $offset = $pos + 1;
            }
        }

        return $marks;
    }

    /** @param array<int, string> $chars znaki z zachowanymi indeksami */
    private function render(array $chars, array $marks): string
    {
        $html = '';
        $open = false;
        foreach ($chars as $i => $char) {
            $marked = isset($marks[$i]);
            if ($marked !== $open) {
                $html .= $marked ? '<mark>' : '</mark>'; // styl <mark> ustawia widok
                $open = $marked;
            }
            $html .= e($char);
        }

        return $html.($open ? '</mark>' : '');
    }
}
