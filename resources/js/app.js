import './bootstrap';

import Alpine from 'alpinejs';
import Sortable from 'sortablejs';
import tagInput, { fold } from './tag-input';
import sessionWatch, { installFetchWatcher } from './session-watch';

window.Alpine = Alpine;
Alpine.data('tagInput', tagInput);
Alpine.data('sessionWatch', sessionWatch);
installFetchWatcher('/session/status');

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    // Filtrowanie kart na tablicy: tagi (przyciski) + tekst (pole "Szukaj na tablicy").
    const filterBar = document.getElementById('tag-filter-bar');
    const clearBtn = document.getElementById('tag-filter-clear');
    const searchInput = document.getElementById('kanban-search');
    const searchCount = document.getElementById('kanban-search-count');
    const searchAll = document.getElementById('kanban-search-all');
    const activeTags = new Set();

    const applyFilter = () => {
        const cards = document.querySelectorAll('.task-card');
        const query = searchInput?.value.trim() ?? '';
        const terms = fold(query).split(/\s+/).filter(Boolean);
        let visibleCount = 0;

        cards.forEach(card => {
            const cardTags = (card.dataset.tags || '').split(',').filter(Boolean);
            const text = fold(card.dataset.search || '');
            const visible = (activeTags.size === 0 || cardTags.some(t => activeTags.has(t)))
                && terms.every(term => text.includes(term));
            card.classList.toggle('hidden', !visible);
            visibleCount += visible;
        });

        clearBtn?.classList.toggle('hidden', activeTags.size === 0);
        if (searchCount) {
            searchCount.textContent = terms.length || activeTags.size ? `Pasuje: ${visibleCount} z ${cards.length}` : '';
        }
        if (searchAll) {
            const url = new URL(searchAll.dataset.base);
            const q = [query, ...[...activeTags].map(t => '#' + (t.includes(' ') ? `"${t}"` : t))].join(' ').trim();
            if (q) url.searchParams.set('q', q);
            searchAll.href = url;
        }
    };

    searchInput?.addEventListener('input', applyFilter);

    if (filterBar) {
        filterBar.querySelectorAll('.tag-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const tag = btn.dataset.tag;

                if (activeTags.has(tag)) {
                    activeTags.delete(tag);
                    btn.classList.remove('bg-purple-600', 'text-white', 'border-purple-600');
                } else {
                    activeTags.add(tag);
                    btn.classList.add('bg-purple-600', 'text-white', 'border-purple-600');
                }

                applyFilter();
            });
        });

        clearBtn.addEventListener('click', () => {
            activeTags.clear();
            filterBar.querySelectorAll('.tag-filter-btn').forEach(btn => {
                btn.classList.remove('bg-purple-600', 'text-white', 'border-purple-600');
            });
            applyFilter();
        });
    }

    const columns = document.querySelectorAll('.kanban-column');

    columns.forEach(column => {
        new Sortable(column, {
            group: 'tasks',              // wszystkie kolumny w jednej grupie → można przenosić między nimi
            animation: 150,              // animacja płynna
            ghostClass: 'sortable-ghost',    // styl podczas drag
            chosenClass: 'sortable-chosen',
            dragClass: 'sortable-dragging',
            handle: '.task-handle',      // opcjonalnie – tylko za uchwyt (jeśli dodasz <div class="task-handle cursor-move">☰</div> na karcie)

            onEnd: function (evt) {
                const taskId = evt.item.dataset.taskId;
                const newStatus = evt.to.dataset.status;

                if (!taskId || !newStatus) return;

                // Zapisz zmianę statusu przez AJAX
                fetch('/tasks/' + taskId + '/status', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ status: newStatus })
                })
                .then(response => {
                    if (!response.ok) {
                        alert('Błąd podczas aktualizacji statusu');
                        // Opcjonalnie: cofnij kartę wizualnie (evt.item -> evt.from)
                        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex]);
                    } else {
                        // Sukces – możesz dodać toast / odśwież kolumny jeśli chcesz
                        console.log('Status zaktualizowany:', newStatus);
                    }
                })
                .catch(error => {
                    console.error('Błąd:', error);
                    // Cofnij wizualnie
                    evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex]);
                });
            }
        });
    });
});