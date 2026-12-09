{{--
    Pole tagów z podpowiedziami (logika: resources/js/tag-input.js).
    Formularz:  <x-tag-input name="tags" :value="$task->tags" />
    Alpine:     <x-tag-input x-modelable="tags" x-model="form.tags" />  (wartość = tablica tagów)
--}}
@props(['name' => null, 'value' => '', 'suggestions' => null, 'id' => 'tags'])

@php($suggestions ??= \App\Models\Task::allTags())

<div x-data="tagInput(@js((string) $value), @js((object) $suggestions))"
     {{ $attributes->merge(['class' => 'relative']) }}
     @click.outside="open = false">

    <div class="mt-1 flex flex-wrap items-center gap-1.5 min-h-[42px] w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-2 py-1.5 shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500 cursor-text"
         @click="$refs.input.focus()">
        <template x-for="(tag, i) in tags" :key="tag">
            <span class="inline-flex items-center gap-1 rounded bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 pl-2 pr-1 py-0.5 text-sm font-medium">
                <span x-text="tag"></span>
                <button type="button" @click.stop="remove(i)" :aria-label="'Usuń tag ' + tag"
                        class="rounded px-1 leading-none hover:bg-purple-200 dark:hover:bg-purple-800">&times;</button>
            </span>
        </template>
        <input type="text" x-ref="input" id="{{ $id }}" x-model="query"
               @keydown="onKeydown($event)" @focus="open = true" @blur="onBlur()"
               :placeholder="tags.length ? '' : 'Wpisz, aby wyszukać lub dodać tag…'"
               autocomplete="off" role="combobox" :aria-expanded="open && options.length > 0" aria-autocomplete="list"
               class="flex-1 min-w-[10rem] border-0 bg-transparent p-1 text-sm focus:ring-0 dark:text-white">
    </div>

    <ul x-show="open && options.length" x-cloak role="listbox"
        class="absolute z-30 mt-1 w-full max-h-64 overflow-y-auto rounded-md border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 py-1 shadow-lg">
        <template x-for="(option, i) in options" :key="option.tag + (option.isNew ? ':new' : '')">
            <li role="option" :aria-selected="i === active"
                @mousedown.prevent="add(option.tag)" @mouseenter="active = i"
                :class="i === active ? 'bg-indigo-50 dark:bg-indigo-900/50' : ''"
                class="flex items-center justify-between px-3 py-1.5 text-sm cursor-pointer text-gray-800 dark:text-gray-200">
                <span x-show="!option.isNew" x-text="option.tag"></span>
                <span x-show="option.isNew">Utwórz tag „<span class="font-medium" x-text="option.tag"></span>”</span>
                <span x-show="!option.isNew" class="text-xs text-gray-400" x-text="option.count + (option.count === 1 ? ' zadanie' : ' zadań')"></span>
            </li>
        </template>
    </ul>

    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="tags.join(',')">
    @endif
</div>
