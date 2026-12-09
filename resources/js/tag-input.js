// Pole tagów z podpowiedziami: chipsy + lista istniejących tagów filtrowana podczas pisania.
// Użycie: <x-tag-input name="tags" :value="..."/> (formularz) albo z x-modelable="tags" (modal).

/** Małe litery, bez polskich znaków – "Łódź" ≈ "lodz". */
export const fold = (s) => (s ?? '')
    .toLowerCase()
    .replace(/ł/g, 'l')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');

const parse = (value) => Array.isArray(value)
    ? value
    : String(value ?? '').split(',').map(t => t.trim()).filter(Boolean);

export default (initial = '', suggestions = {}) => ({
    tags: [],
    query: '',
    open: false,
    active: 0,
    navigated: false, // czy użytkownik wybierał strzałkami (wtedy Enter przy pustym polu wybiera tag)
    all: suggestions,

    init() {
        this.tags = [...new Set(parse(initial))];
    },

    get matches() {
        const q = fold(this.query.trim());
        const taken = new Set(this.tags.map(fold));
        const rank = (tag) => (q && fold(tag).startsWith(q) ? 0 : 1);

        return Object.entries(this.all)
            .filter(([tag]) => !taken.has(fold(tag)) && (!q || fold(tag).includes(q)))
            // najpierw tagi zaczynające się od wpisanego tekstu, potem najpopularniejsze
            .sort(([a, ca], [b, cb]) => rank(a) - rank(b) || cb - ca || a.localeCompare(b, 'pl'))
            .slice(0, 8)
            .map(([tag, count]) => ({ tag, count }));
    },

    /** Czy wpisany tekst to nowy tag (nie ma go jeszcze nigdzie). */
    get isNew() {
        const q = fold(this.query.trim());
        return q !== '' && !Object.keys(this.all).some(t => fold(t) === q) && !this.tags.some(t => fold(t) === q);
    },

    add(raw) {
        let tag = String(raw ?? '').replace(/,/g, ' ').trim();
        if (!tag) return;

        // Użyj istniejącej pisowni tagu, jeśli różni się tylko wielkością liter / ogonkami.
        tag = Object.keys(this.all).find(t => fold(t) === fold(tag)) ?? tag;

        if (!this.tags.some(t => fold(t) === fold(tag))) {
            this.tags.push(tag);
        }
        this.query = '';
        this.active = 0;
        this.navigated = false;
        this.open = false; // nie zasłaniaj reszty formularza; pisanie lub ↓ otwiera listę ponownie
    },

    remove(index) {
        this.tags.splice(index, 1);
    },

    /** Podpowiedzi + opcja utworzenia nowego tagu na końcu. */
    get options() {
        return this.isNew ? [...this.matches, { tag: this.query.trim(), count: 0, isNew: true }] : this.matches;
    },

    choose() {
        const option = this.options[this.active];
        this.add(option ? option.tag : this.query);
    },

    onKeydown(e) {
        switch (e.key) {
            case 'Enter':
                if (this.query.trim() === '' && !(this.open && this.navigated)) return; // pozwól wysłać formularz
                e.preventDefault();
                this.choose();
                break;
            case ',':
                e.preventDefault();
                this.add(this.query);
                break;
            case 'Tab':
                if (this.query.trim() !== '') {
                    e.preventDefault();
                    this.choose();
                }
                break;
            case 'Backspace':
                if (this.query === '' && this.tags.length) this.tags.pop();
                break;
            case 'ArrowDown':
                e.preventDefault();
                this.open = true;
                this.navigated = true;
                this.active = Math.min(this.active + 1, Math.max(this.options.length - 1, 0));
                break;
            case 'ArrowUp':
                e.preventDefault();
                this.navigated = true;
                this.active = Math.max(this.active - 1, 0);
                break;
            case 'Escape':
                if (this.open) {
                    e.stopPropagation();
                    this.open = false;
                }
                break;
            default:
                this.open = true;
                this.active = 0;
                this.navigated = false;
        }
    },

    onBlur() {
        this.add(this.query);
        this.open = false;
    },
});
