<style>
.o-inv-shell {
    background: #f8f9fa;
    min-height: calc(100dvh - var(--aza-topbar-h, 46px));
    display: flex;
    flex-direction: column;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #212529;
}

.o-cp {
    position: sticky;
    top: var(--aza-topbar-h, 46px);
    z-index: 16;
    background: #ffffff;
    border-bottom: 1px solid #dee2e6;
    padding: 8px 16px;
}

.o-cp-grid {
    display: grid;
    grid-template-columns: 1fr minmax(240px, 460px) 1fr;
    align-items: center;
    gap: 12px;
}

.o-cp-left {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    flex-wrap: wrap;
}

.o-cp-title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #212529;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.o-cp-breadcrumb {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 15px;
    font-weight: 600;
    min-width: 0;
}

.o-cp-breadcrumb a {
    color: #017E84 !important;
    text-decoration: none;
}

.o-cp-breadcrumb a:hover {
    text-decoration: underline;
    color: #01585c !important;
}

.o-cp-center {
    display: flex;
    justify-content: center;
}

.o-search-pill {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
    height: 32px;
    background: #ffffff;
    border: 1px solid #ced4da;
    border-radius: 50rem;
    padding: 0 12px;
    gap: 6px;
    transition: border-color 0.15s ease;
}

.o-search-pill:focus-within {
    border-color: #68a9af;
    box-shadow: 0 0 0 2px rgba(1, 126, 132, 0.12);
}

.o-search-pill input {
    border: 0 !important;
    outline: none !important;
    box-shadow: none !important;
    background: transparent;
    width: 100%;
    font-size: 13px;
    color: #212529;
    padding: 0;
    height: 28px;
}

.o-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #e6f2f3;
    color: #017E84;
    border: 1px solid #b8dde0;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 6px;
    white-space: nowrap;
}

.o-cp-right {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}

.o-pager-text {
    font-size: 13px;
    color: #495057;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.btn-odoo-primary {
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.14), rgba(255, 255, 255, 0)) #714B67 !important;
    border: 1px solid #714B67 !important;
    color: #ffffff !important;
    border-radius: 6px !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    padding: 5px 12px !important;
    line-height: 20px !important;
    min-height: 32px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-odoo-primary:hover,
.btn-odoo-primary:focus {
    background: #52374b !important;
    border-color: #52374b !important;
    color: #ffffff !important;
}

.btn-odoo-secondary {
    background: #ffffff !important;
    border: 1px solid #ced4da !important;
    color: #374151 !important;
    border-radius: 6px !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    padding: 5px 10px !important;
    line-height: 20px !important;
    min-height: 32px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-odoo-secondary:hover {
    background: #e7ebed !important;
}

.o-view-switcher .btn {
    min-height: 32px;
    border-color: #ced4da;
    background: #ffffff;
    color: #495057;
}

.o-view-switcher .btn.is-active {
    background: #e6f2f3 !important;
    border-color: #017E84 !important;
    color: #017E84 !important;
}

.o-mobile-search-toggle {
    display: none;
}

.o-mobile-search-row {
    display: none;
    margin-top: 8px;
}

/* Status Pills matching Odoo exact tokens */
.o-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 50rem;
    font-size: 10.5px;
    font-weight: 600;
    line-height: 12px;
    padding: 3px 9px;
    white-space: nowrap;
}

.o-pill-draft {
    background: transparent;
    border: 1px solid #714B67;
    color: #111827;
}

.o-pill-waiting {
    background: rgba(245, 158, 11, 0.15);
    color: #9a6b01;
}

.o-pill-ready {
    background: rgba(113, 75, 103, 0.15);
    color: #714B67;
}

.o-pill-done {
    background: rgba(0, 169, 69, 0.15);
    color: #008818;
}

.o-pill-cancelled {
    background: rgba(239, 68, 68, 0.15);
    color: #d23f3a;
}

.o-teal-link {
    color: #017E84 !important;
    text-decoration: none !important;
    font-weight: 500;
}

.o-teal-link:hover {
    color: #01585c !important;
    text-decoration: underline !important;
}

.o-canvas {
    flex: 1 1 auto;
    padding: 16px;
}

.o-sheet-table-wrap {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    overflow: hidden;
}

.o-table {
    width: 100%;
    margin-bottom: 0 !important;
    font-size: 13px;
}

.o-table thead th {
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6 !important;
    color: #374151;
    font-weight: 600;
    padding: 10px 12px !important;
    white-space: nowrap;
}

.o-table tbody td {
    padding: 10px 12px !important;
    border-top: 1px solid #f1f3f5 !important;
    vertical-align: middle !important;
}

.o-table tbody tr:hover {
    background: #f8f9fa;
}

.o-empty-state {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    text-align: center;
    padding: 48px 16px;
    color: #6b7280;
}

/* Mobile 375px-767px exact Odoo behavior */
@media (max-width: 767px) {
    .o-cp {
        padding: 8px 12px;
    }
    .o-cp-grid {
        display: flex;
        flex-wrap: nowrap;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }
    .o-cp-left {
        flex: 1 1 auto;
        min-width: 0;
        flex-wrap: nowrap;
    }
    .o-cp-breadcrumb {
        overflow: hidden;
        white-space: nowrap;
    }
    .o-cp-right {
        flex-shrink: 0;
    }
    .o-cp-center {
        display: none;
    }
    .o-pager-text {
        display: none;
    }
    .o-mobile-search-toggle {
        display: inline-flex !important;
    }
    .o-mobile-search-toggle.is-open {
        background: #e6f2f3 !important;
        border-color: #017E84 !important;
        color: #017E84 !important;
    }
    .o-mobile-search-row.is-open {
        display: block;
    }
    .o-canvas {
        padding: 10px 12px 24px;
    }
    .o-desktop-only {
        display: none !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('oMobileSearchToggle');
    const mobileRow = document.getElementById('oMobileSearchRow');
    const mobileInput = document.getElementById('oMobileSearchInput');
    const desktopInput = document.getElementById('oDesktopSearchInput');

    if (toggleBtn && mobileRow) {
        toggleBtn.addEventListener('click', function () {
            const isOpen = mobileRow.classList.toggle('is-open');
            toggleBtn.classList.toggle('is-open', isOpen);
            if (isOpen && mobileInput) {
                mobileInput.focus();
            }
        });
    }

    function applySearchFilter(rawQuery) {
        const q = (rawQuery || '').trim().toLowerCase();
        const items = document.querySelectorAll('[data-o-search]');
        let visibleCount = 0;
        items.forEach(function (el) {
            const hay = el.getAttribute('data-o-search') || '';
            const match = !q || hay.includes(q);
            el.style.display = match ? '' : 'none';
            if (match) {
                visibleCount++;
            }
        });
        const pager = document.getElementById('oPagerCount');
        if (pager) {
            pager.textContent = visibleCount > 0 ? ('1-' + visibleCount + ' / ' + items.length) : ('0 / ' + items.length);
        }
    }

    if (desktopInput) {
        desktopInput.addEventListener('input', function () {
            if (mobileInput) mobileInput.value = this.value;
            applySearchFilter(this.value);
        });
    }
    if (mobileInput) {
        mobileInput.addEventListener('input', function () {
            if (desktopInput) desktopInput.value = this.value;
            applySearchFilter(this.value);
        });
    }
});
</script>
