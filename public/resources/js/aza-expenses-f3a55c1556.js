(function () {
    'use strict';

    const showToast = (message, type = 'success') => {
        if (window.jQuery && typeof window.jQuery.notify === 'function') {
            window.jQuery.notify({ message }, { type });
            return;
        }
        window.alert(message);
    };

    const initExpenseWorkspace = () => {
        const shell = document.getElementById('aza-exp-shell');
        if (!shell) {
            return;
        }

        const viewKey = shell.getAttribute('data-view-key') || '';
        const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;
        const viewButtons = Array.from(shell.querySelectorAll('[data-exp-view]'));

        const applyViewMode = (mode, persist = false) => {
            const allowed = ['list', 'kanban', 'graph'];
            const safeMode = allowed.includes(mode) ? mode : 'list';
            shell.setAttribute('data-view-mode', safeMode);
            viewButtons.forEach((btn) => {
                const active = btn.getAttribute('data-exp-view') === safeMode;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            if (persist && viewKey) {
                try {
                    window.sessionStorage.setItem(viewKey, safeMode);
                } catch (err) {
                    // Ignore storage restrictions
                }
            }
        };

        if (viewButtons.length > 0) {
            const defaultMode = isMobile() ? 'kanban' : 'list';
            let initialMode = defaultMode;

            if (viewKey) {
                try {
                    const saved = window.sessionStorage.getItem(viewKey);
                    if (saved === 'list' || saved === 'kanban' || saved === 'graph') {
                        initialMode = saved;
                    }
                } catch (err) {
                    // Ignore storage restrictions
                }
            }

            applyViewMode(initialMode, false);

            viewButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    applyViewMode(btn.getAttribute('data-exp-view') || 'list', true);
                });
            });
        }

        const mobileSearchBtn = document.getElementById('aza-exp-m-search-btn');
        const searchSlot = document.getElementById('aza-exp-search-slot');
        if (mobileSearchBtn && searchSlot) {
            mobileSearchBtn.addEventListener('click', () => {
                const open = searchSlot.classList.toggle('is-mobile-open');
                mobileSearchBtn.classList.toggle('is-active', open);
                if (open) {
                    const input = searchSlot.querySelector('input[type="search"], input[type="text"]');
                    if (input) {
                        window.setTimeout(() => input.focus(), 60);
                    }
                }
            });
        }

        const liveSearch = document.getElementById('aza-exp-live-search');
        if (liveSearch) {
            const items = Array.from(shell.querySelectorAll('[data-exp-search]'));
            const pagerCount = document.getElementById('aza-exp-pager-count');
            const filterItems = () => {
                const q = liveSearch.value.trim().toLowerCase();
                let visibleRows = 0;

                items.forEach((el) => {
                    const hay = (el.getAttribute('data-exp-search') || '').toLowerCase();
                    const match = q === '' || hay.includes(q);
                    el.style.display = match ? '' : 'none';
                    if (match && el.tagName === 'TR') {
                        visibleRows += 1;
                    }
                });

                if (pagerCount && items.some((el) => el.tagName === 'TR')) {
                    pagerCount.textContent = visibleRows > 0 ? `1-${visibleRows} / ${visibleRows}` : '0 / 0';
                }
            };

            liveSearch.addEventListener('input', filterItems);
        }

        const selectAll = document.getElementById('aza-exp-select-all');
        const rowChecks = Array.from(shell.querySelectorAll('.js-exp-row-check'));
        if (selectAll && rowChecks.length > 0) {
            selectAll.addEventListener('change', () => {
                rowChecks.forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
            });
        }

        shell.querySelectorAll('tr.js-exp-clickable-row[data-href]').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (event.target.closest('a, button, input, select, label')) {
                    return;
                }
                const href = row.getAttribute('data-href');
                if (href) {
                    window.location.href = href;
                }
            });
        });

        const bindBatchAction = (btnId, fallbackConfirm) => {
            const btn = document.getElementById(btnId);
            if (!btn) {
                return;
            }
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                const singleId = btn.getAttribute('data-single-id');
                const ids = singleId
                    ? [singleId]
                    : rowChecks.filter((cb) => cb.checked).map((cb) => cb.value);

                if (ids.length === 0) {
                    showToast('Select at least one record first.', 'warning');
                    return;
                }

                const url = btn.getAttribute('data-url') || '';
                const confirmMsg = btn.getAttribute('data-confirm') || fallbackConfirm;
                if (!url || !window.confirm(confirmMsg)) {
                    return;
                }

                window.jQuery.post(url, { ids }, (response) => {
                    if (response && response.success) {
                        showToast(response.message || 'Done.', 'success');
                        const nextUrl = btn.getAttribute('data-redirect');
                        window.setTimeout(() => {
                            if (nextUrl) {
                                window.location.href = nextUrl;
                            } else {
                                window.location.reload();
                            }
                        }, 300);
                    } else {
                        showToast((response && response.message) || 'Action could not be completed.', 'danger');
                    }
                }, 'json').fail(() => {
                    showToast('Request failed. Please try again.', 'danger');
                });
            });
        };

        bindBatchAction('aza-exp-delete-selected', 'Delete selected item(s)?');
        bindBatchAction('aza-exp-restore-selected', 'Restore selected item(s)?');
        bindBatchAction('aza-exp-single-delete', 'Delete this expense?');
        bindBatchAction('aza-exp-single-restore', 'Restore this expense?');

        shell.addEventListener('click', (event) => {
            const approveBtn = event.target.closest('.js-exp-post-action');
            if (!approveBtn) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();

            const url = approveBtn.getAttribute('data-url') || '';
            const confirmMsg = approveBtn.getAttribute('data-confirm') || '';
            if (!url || (confirmMsg && !window.confirm(confirmMsg))) {
                return;
            }

            approveBtn.disabled = true;
            window.jQuery.post(url, {}, (response) => {
                if (response && response.success) {
                    showToast(response.message || 'Approved successfully.', 'success');
                    window.setTimeout(() => window.location.reload(), 300);
                } else {
                    approveBtn.disabled = false;
                    showToast((response && response.message) || 'Action failed.', 'danger');
                }
            }, 'json').fail(() => {
                approveBtn.disabled = false;
                showToast('Request failed. Please try again.', 'danger');
            });
        });
    };

    const initExpenseForm = () => {
        const amountEl = document.getElementById('aza-exp-amount');
        const taxEl = document.getElementById('aza-exp-tax');
        const totalDisplay = document.getElementById('aza-exp-total-display');
        const paymentSelect = document.getElementById('aza-exp-payment');
        const paymentDisplay = document.getElementById('aza-exp-payment-display');

        const parseNum = (el) => {
            if (!el) {
                return 0;
            }
            const clean = String(el.value || '0').replace(/[^0-9.-]/g, '');
            const val = parseFloat(clean);
            return Number.isFinite(val) ? Math.max(0, val) : 0;
        };

        const syncTotals = () => {
            if (!totalDisplay) {
                return;
            }
            const total = parseNum(amountEl) + parseNum(taxEl);
            const sym = totalDisplay.getAttribute('data-currency') || '';
            const fmt = total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            totalDisplay.textContent = sym ? `${sym} ${fmt}` : fmt;
        };

        if (amountEl || taxEl) {
            [amountEl, taxEl].forEach((el) => {
                if (el) {
                    el.addEventListener('input', syncTotals);
                    el.addEventListener('change', syncTotals);
                }
            });
            syncTotals();
        }

        if (paymentSelect && paymentDisplay) {
            paymentSelect.addEventListener('change', () => {
                paymentDisplay.textContent = `Paid by ${paymentSelect.value || 'Cash'}`;
            });
        }

        const toggleCatBtn = document.getElementById('aza-exp-toggle-cat');
        const newCatInput = document.getElementById('aza-exp-new-category');
        if (toggleCatBtn && newCatInput) {
            toggleCatBtn.addEventListener('click', () => {
                const show = newCatInput.style.display === 'none' || newCatInput.style.display === '';
                if (show && newCatInput.offsetParent === null) {
                    newCatInput.style.display = 'block';
                    newCatInput.focus();
                } else {
                    newCatInput.style.display = 'none';
                    newCatInput.value = '';
                }
            });
        }

        const supplierInput = document.getElementById('aza-exp-supplier-name');
        const supplierIdInput = document.getElementById('aza-exp-supplier-id');
        const clearSupplierBtn = document.getElementById('aza-exp-clear-supplier');
        if (supplierInput && supplierIdInput) {
            const sourceUrl = supplierInput.getAttribute('data-suggest-url') || '';
            if (window.jQuery && typeof window.jQuery.fn.autocomplete === 'function' && sourceUrl) {
                window.jQuery(supplierInput).autocomplete({
                    source: sourceUrl,
                    minChars: 0,
                    delay: 80,
                    select: (_event, ui) => {
                        supplierIdInput.value = ui.item.value || '';
                        supplierInput.value = ui.item.label || '';
                        if (clearSupplierBtn) {
                            clearSupplierBtn.style.display = 'inline-flex';
                        }
                        return false;
                    },
                });
            }

            if (clearSupplierBtn) {
                clearSupplierBtn.addEventListener('click', () => {
                    supplierIdInput.value = '';
                    supplierInput.value = '';
                    clearSupplierBtn.style.display = 'none';
                    supplierInput.focus();
                });
            }
        }
    };

    const init = () => {
        initExpenseWorkspace();
        initExpenseForm();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
