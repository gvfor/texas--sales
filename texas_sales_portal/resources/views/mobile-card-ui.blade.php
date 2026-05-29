{{-- ===================== MOBILE STYLES ===================== --}}
<style>
    /* ---- Search bar ---- */
    .mobile-search-bar {
        padding: 12px 12px 6px;
    }
    .mobile-search-inner {
        position: relative;
        display: flex;
        align-items: center;
    }
    .mobile-search-icon {
        position: absolute;
        left: 11px;
        color: #adb5bd;
        font-size: 1rem;
        pointer-events: none;
    }
    .mobile-search-input {
        width: 100%;
        padding: 9px 36px 9px 34px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        font-size: 0.875rem;
        background: #f8f9fa;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
        -webkit-appearance: none;
    }
    .mobile-search-input:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 3px rgba(13,110,253,0.12);
        background: #fff;
    }
    .mobile-search-clear {
        position: absolute;
        right: 8px;
        background: none;
        border: none;
        color: #adb5bd;
        font-size: 0.9rem;
        padding: 3px 5px;
        cursor: pointer;
        line-height: 1;
        border-radius: 4px;
    }

    /* ---- Meta row (count + per-page) ---- */
    .mobile-list-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-height: 28px;
    }
    .mobile-list-count {
        font-size: 0.75rem;
        color: #6c757d;
    }
    .mobile-perpage {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.75rem;
        color: #6c757d;
    }
    .mobile-perpage-select {
        padding: 2px 6px;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        font-size: 0.75rem;
        background: #fff;
        cursor: pointer;
        outline: none;
    }

    /* ---- Cards ---- */
    .service-card {
        position: relative;
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        margin-bottom: 10px;
        padding: 13px 36px 13px 13px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        transition: box-shadow 0.15s ease, transform 0.15s ease;
        -webkit-tap-highlight-color: transparent;
        cursor: pointer;
    }
    .service-card:active {
        transform: scale(0.984);
        box-shadow: 0 2px 8px rgba(0,0,0,0.10);
    }
    .service-card.card-hidden {
        display: none !important;
    }

    .service-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 9px;
        padding-bottom: 9px;
        border-bottom: 1px solid #f1f3f5;
    }
    .service-card-name {
        font-weight: 600;
        font-size: 0.92rem;
        color: #212529;
        line-height: 1.3;
    }
    .service-card-ref {
        font-size: 0.7rem;
        color: #6c757d;
        margin-top: 2px;
        font-family: monospace;
        letter-spacing: 0.03em;
    }

    .service-card-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 7px 12px;
    }
    .service-card-row {
        display: flex;
        flex-direction: column;
        gap: 1px;
        overflow: hidden;
    }
    .service-card-label {
        font-size: 0.63rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #adb5bd;
        font-weight: 600;
    }
    .service-card-value {
        font-size: 0.8rem;
        color: #343a40;
        font-weight: 500;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }
    .service-card-arrow {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #ced4da;
        font-size: 1rem;
        display: flex;
        align-items: center;
    }

    /* ---- Pagination ---- */
    .mobile-pagination {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding: 10px 12px 18px;
    }
    .mobile-pagination-info {
        font-size: 0.75rem;
        color: #6c757d;
    }
    .mobile-pagination-controls {
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
        justify-content: center;
    }
    .mobile-page-btn {
        min-width: 44px;
        height: 44px;
        padding: 0 10px;
        border: 1px solid #dee2e6;
        background: #fff;
        border-radius: 7px;
        font-size: 0.82rem;
        color: #495057;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background 0.12s, color 0.12s, border-color 0.12s;
        -webkit-tap-highlight-color: transparent;
        user-select: none;
    }
    .mobile-page-btn:not(:disabled):hover,
    .mobile-page-btn:not(:disabled):active {
        background: #e9ecef;
    }
    .mobile-page-btn.active {
        background: #0d6efd;
        color: #fff;
        border-color: #0d6efd;
        font-weight: 600;
    }
    .mobile-page-btn:disabled {
        opacity: 0.38;
        cursor: default;
    }
</style>
{{-- ===================== END MOBILE STYLES ===================== --}}

{{-- ===================== MOBILE JS: search + pagination ===================== --}}
<script>
function initMobileCards() {
    var sections = document.querySelectorAll('[id="mobileCardSection"]');
    sections.forEach(function(section) {
        if (section.dataset.mobileInitialized) return;
        section.dataset.mobileInitialized = 'true';

        var searchInput = section.querySelector('[id="mobileCardSearch"]');
        var clearBtn    = section.querySelector('[id="mobileSearchClear"]');
        var perPageSel  = section.querySelector('[id="mobilePerPage"]');
        var cardList    = section.querySelector('[id="mobileCardList"]');
        var noResults   = section.querySelector('[id="mobileNoResults"]');
        var countEl     = section.querySelector('[id="mobileCardCount"]');
        var paginInfo   = section.querySelector('[id="mobilePaginationInfo"]');
        var paginCtrl   = section.querySelector('[id="mobilePaginationControls"]');

        var allCards     = Array.from(cardList.querySelectorAll('.service-card'));
        var filtered     = allCards.slice();
        var currentPage  = 1;
        var perPage      = 10;

        /* ---------- Search ---------- */
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                if (clearBtn) clearBtn.classList.toggle('d-none', q === '');
                currentPage = 1;
                filtered = q === '' ? allCards.slice() : allCards.filter(function (c) {
                    return c.dataset.search.indexOf(q) !== -1;
                });
                render();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }
                clearBtn.classList.add('d-none');
                currentPage = 1;
                filtered = allCards.slice();
                render();
            });
        }

        /* ---------- Per-page ---------- */
        if (perPageSel) {
            perPageSel.addEventListener('change', function () {
                perPage = parseInt(this.value);
                currentPage = 1;
                render();
            });
        }

        /* ---------- Render ---------- */
        function render() {
            var total = filtered.length;
            var pp    = perPage === -1 ? total : perPage;
            var pages = pp > 0 ? Math.ceil(total / pp) : 1;

            if (currentPage > pages) currentPage = pages || 1;

            var start = (currentPage - 1) * pp;
            var end   = perPage === -1 ? total : start + pp;

            // Show / hide cards
            allCards.forEach(function (c) { c.classList.add('card-hidden'); });
            filtered.forEach(function (c, i) {
                if (i >= start && i < end) c.classList.remove('card-hidden');
            });

            // Empty state
            if (noResults) noResults.classList.toggle('d-none', total > 0);
            if (cardList) cardList.style.display = total === 0 ? 'none' : '';

            // Count label
            if (countEl) {
                countEl.textContent = total === allCards.length
                    ? total + ' record' + (total !== 1 ? 's' : '')
                    : total + ' of ' + allCards.length + ' records';
            }

            // Pagination info text
            if (paginInfo) {
                if (total === 0) {
                    paginInfo.textContent = '';
                } else if (perPage === -1) {
                    paginInfo.textContent = 'Showing all ' + total + ' entr' + (total !== 1 ? 'ies' : 'y');
                } else {
                    paginInfo.textContent = 'Showing ' + (start + 1) + '–' + Math.min(end, total) + ' of ' + total;
                }
            }

            buildPages(pages);
        }

        /* ---------- Pagination buttons ---------- */
        function buildPages(pages) {
            if (!paginCtrl) return;
            paginCtrl.innerHTML = '';
            if (pages <= 1 || perPage === -1) return;

            // Prev
            var prev = btn('<i class="ti ti-chevron-left"></i>', currentPage === 1);
            prev.addEventListener('click', function () {
                if (currentPage > 1) { currentPage--; render(); scrollUp(); }
            });
            paginCtrl.appendChild(prev);

            // Page numbers with smart ellipsis
            pageRange(currentPage, pages).forEach(function (p) {
                if (p === '…') {
                    var el = btn('&hellip;', true);
                    el.style.pointerEvents = 'none';
                    paginCtrl.appendChild(el);
                } else {
                    var b = btn(p, false, p === currentPage);
                    (function (pg) {
                        b.addEventListener('click', function () { currentPage = pg; render(); scrollUp(); });
                    })(p);
                    paginCtrl.appendChild(b);
                }
            });

            // Next
            var next = btn('<i class="ti ti-chevron-right"></i>', currentPage === pages);
            next.addEventListener('click', function () {
                if (currentPage < pages) { currentPage++; render(); scrollUp(); }
            });
            paginCtrl.appendChild(next);
        }

        function btn(html, disabled, active) {
            var el = document.createElement('button');
            el.type = 'button';
            el.className = 'mobile-page-btn' + (active ? ' active' : '');
            el.innerHTML = html;
            if (disabled) el.disabled = true;
            return el;
        }

        function pageRange(cur, total) {
            if (total <= 7) {
                var r = [];
                for (var i = 1; i <= total; i++) r.push(i);
                return r;
            }
            var set = {};
            [1, total, cur, cur - 1, cur + 1].forEach(function (p) {
                if (p >= 1 && p <= total) set[p] = true;
            });
            var sorted = Object.keys(set).map(Number).sort(function (a, b) { return a - b; });
            var result = [];
            sorted.forEach(function (p, i) {
                if (i > 0 && p - sorted[i - 1] > 1) result.push('…');
                result.push(p);
            });
            return result;
        }

        function scrollUp() {
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Boot
        render();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMobileCards);
} else {
    initMobileCards();
}
;
});
</script>
{{-- ===================== END MOBILE JS ===================== --}}
