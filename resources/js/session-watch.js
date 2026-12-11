// Pasek "sesja wygasła" – liczy czas od ostatniej aktywności (wspólnie dla wszystkich kart)
// i reaguje na odrzucone zapytania (401/419). Widok: resources/views/components/session-banner.blade.php

const STORAGE_KEY = 'pm:session:last-activity';
const originalFetch = window.fetch.bind(window);

const readShared = () => {
    try {
        return Number(localStorage.getItem(STORAGE_KEY)) || 0;
    } catch {
        return 0;
    }
};

const writeShared = (time) => {
    try {
        localStorage.setItem(STORAGE_KEY, String(time));
    } catch {
        // tryb prywatny / zablokowany storage – liczymy tylko w tej karcie
    }
};

/** Każde zapytanie do naszej aplikacji to aktywność; 401/419 oznacza odrzuconą sesję. */
export function installFetchWatcher(statusPath) {
    window.fetch = async (input, init) => {
        const response = await originalFetch(input, init);
        const url = new URL(typeof input === 'string' || input instanceof URL ? input : input.url, window.location.href);

        if (url.origin === window.location.origin && url.pathname !== statusPath) {
            const rejected = response.status === 401 || response.status === 419;
            window.dispatchEvent(new CustomEvent(rejected ? 'session:rejected' : 'session:activity'));
        }

        return response;
    };
}

export default ({ lifetime, statusUrl, notice = null }) => ({
    lifetime,                                    // sekundy
    statusUrl,
    warnBefore: Math.min(300, Math.max(15, Math.round(lifetime / 4))),
    state: notice ? 'notice' : 'ok',             // ok | warning | expired | renewed | notice
    notice,
    remaining: lifetime,
    checking: false,
    nextCheckAt: 0,
    last: Date.now(),

    init() {
        this.touch();
        setInterval(() => this.tick(), 1000);

        window.addEventListener('session:activity', () => this.touch());
        window.addEventListener('session:rejected', () => this.check({ rejected: true }));
        window.addEventListener('storage', (e) => e.key === STORAGE_KEY && this.tick());

        // Powrót do karty (np. po zalogowaniu w innej) – sprawdź od razu.
        const recheck = () => {
            if (document.visibilityState !== 'visible') return;
            this.state === 'expired' ? this.check({ force: true }) : this.tick();
        };
        document.addEventListener('visibilitychange', recheck);
        window.addEventListener('focus', recheck);
    },

    get lastActivity() {
        return Math.max(this.last, readShared());
    },

    get countdown() {
        const s = Math.max(0, Math.ceil(this.remaining));
        return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
    },

    touch() {
        this.last = Date.now();
        writeShared(this.last);
        this.remaining = this.lifetime;
        if (this.state === 'warning') this.state = 'ok';
    },

    tick() {
        if (this.state === 'expired') return;
        this.remaining = this.lifetime - (Date.now() - this.lastActivity) / 1000;

        if (this.remaining <= 0) {
            this.check();
        } else if (this.remaining <= this.warnBefore) {
            this.state = 'warning';
        } else if (this.state === 'warning') {
            this.state = 'ok';
        }
    },

    /** Pyta serwer o stan sesji (to zapytanie odświeża sesję, jeśli jeszcze żyje). */
    async check({ rejected = false, force = false } = {}) {
        if (this.checking || (!force && !rejected && Date.now() < this.nextCheckAt)) return;
        this.checking = true;

        try {
            const response = await originalFetch(this.statusUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (!response.ok || typeof data.authenticated !== 'boolean') throw new Error('Nieoczekiwana odpowiedź');

            if (data.authenticated) {
                this.refreshToken(data.csrf_token);
                const wasBroken = rejected || this.state === 'expired';
                this.touch();
                this.state = wasBroken ? 'renewed' : 'ok';
                if (wasBroken) setTimeout(() => this.state === 'renewed' && (this.state = 'ok'), 10000);
            } else {
                this.state = 'expired';
            }
        } catch {
            // brak sieci – nie twierdzimy, że sesja wygasła; spróbujemy za chwilę
            this.nextCheckAt = Date.now() + 30000;
        } finally {
            this.checking = false;
        }
    },

    extend() {
        this.check({ force: true });
    },

    /** Nowy token CSRF dla zapytań AJAX i dla formularzy już wyrenderowanych na stronie. */
    refreshToken(token) {
        if (!token) return;
        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach((input) => (input.value = token));
    },

    reload() {
        window.location.reload();
    },

    dismiss() {
        this.state = 'ok';
    },
});
