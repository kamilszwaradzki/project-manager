{{-- Pasek stanu sesji (logika: resources/js/session-watch.js). Przyklejony do góry, nad modalami. --}}
<div x-data="sessionWatch(@js([
        'lifetime' => (int) config('session.lifetime') * 60,
        'statusUrl' => route('session.status'),
        'notice' => session('session_notice'),
     ]))"
     x-show="state !== 'ok'" x-cloak x-transition.opacity
     class="sticky top-0 z-[100]" role="alert" aria-live="assertive">

    {{-- Sesja wygasła --}}
    <div x-show="state === 'expired'"
         class="bg-red-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.008M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <div class="flex-1 min-w-[16rem]">
                <p class="font-semibold">Twoja sesja wygasła.</p>
                <p class="text-sm text-red-100">
                    Zmiany nie zostaną zapisane. Odśwież stronę i zaloguj się ponownie –
                    albo zaloguj się w nowej karcie i wróć tutaj, żeby nie stracić niezapisanych zmian.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('login') }}" target="_blank" rel="noopener"
                   class="px-4 py-2 rounded-lg border border-white/60 text-sm font-medium hover:bg-white/10">
                    Zaloguj w nowej karcie
                </a>
                <button type="button" @click="reload()"
                        class="px-4 py-2 rounded-lg bg-white text-red-700 text-sm font-semibold hover:bg-red-50">
                    Odśwież stronę
                </button>
            </div>
        </div>
    </div>

    {{-- Zaraz wygaśnie --}}
    <div x-show="state === 'warning'"
         class="bg-amber-400 text-amber-950 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center gap-x-4 gap-y-2">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="flex-1 min-w-[16rem] text-sm">
                <span class="font-semibold">Sesja wygaśnie za <span class="tabular-nums" x-text="countdown"></span></span>
                z powodu braku aktywności.
            </p>
            <button type="button" @click="extend()" :disabled="checking"
                    class="px-4 py-1.5 rounded-lg bg-amber-950 text-white text-sm font-semibold hover:bg-amber-900 disabled:opacity-60">
                Przedłuż sesję
            </button>
        </div>
    </div>

    {{-- Sesja odnowiona (np. zalogowano w innej karcie) --}}
    <div x-show="state === 'renewed'"
         class="bg-green-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="flex-1 text-sm">
                <span class="font-semibold">Sesja odnowiona.</span>
                Jeśli ostatnia zmiana się nie zapisała, spróbuj jeszcze raz.
            </p>
            <button type="button" @click="dismiss()" class="text-sm underline">Zamknij</button>
        </div>
    </div>

    {{-- Komunikat z serwera (np. formularz z nieaktualnym tokenem) --}}
    <div x-show="state === 'notice'"
         class="bg-amber-400 text-amber-950 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="flex-1 text-sm font-medium" x-text="notice"></p>
            <button type="button" @click="dismiss()" class="text-sm underline">Zamknij</button>
        </div>
    </div>
</div>
