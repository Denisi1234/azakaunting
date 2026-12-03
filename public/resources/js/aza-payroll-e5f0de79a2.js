(function () {
    'use strict';

    const showToast = (message, type = 'success') => {
        if (window.jQuery && typeof window.jQuery.notify === 'function') {
            window.jQuery.notify({ message }, { type });
            return;
        }
        window.alert(message);
    };

    const initDashboardWarnings = () => {
        const cards = document.querySelectorAll('.js-pay-warning-card[data-warning-key]');
        cards.forEach((card) => {
            const key = card.getAttribute('data-warning-key') || '';
            const storageKey = `aza_pay_hide_${key}`;
            try {
                if (window.localStorage.getItem(storageKey) === '1') {
                    card.style.display = 'none';
                }
            } catch (err) {
                // Ignore storage restrictions
            }

            const hideBtn = card.querySelector('.js-pay-hide-warning');
            if (hideBtn) {
                hideBtn.addEventListener('click', () => {
                    card.style.display = 'none';
                    try {
                        window.localStorage.setItem(storageKey, '1');
                    } catch (err) {
                        // Ignore storage restrictions
                    }
                });
            }
        });
    };

    const initPayrollShell = () => {
        const shell = document.getElementById('aza-pay-shell');
        if (!shell) {
            return;
        }

        const viewKey = shell.getAttribute('data-view-key') || '';
        const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;
        const viewButtons = Array.from(shell.querySelectorAll('[data-pay-view]'));

        const applyViewMode = (mode, persist = false) => {
            const allowed = ['list', 'kanban', 'graph'];
            const safeMode = allowed.includes(mode) ? mode : 'list';
            shell.setAttribute('data-view-mode', safeMode);
            viewButtons.forEach((btn) => {
                const active = btn.getAttribute('data-pay-view') === safeMode;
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
            const defaultMode = shell.getAttribute('data-default-view') || (isMobile() ? 'kanban' : 'list');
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
                    applyViewMode(btn.getAttribute('data-pay-view') || 'list', true);
                });
            });
        }

        const mobileSearchBtn = document.getElementById('aza-pay-m-search-btn');
        const searchSlot = document.getElementById('aza-pay-search-slot');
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

        const liveSearchInput = document.getElementById('aza-pay-live-search');
        if (liveSearchInput) {
            const items = Array.from(shell.querySelectorAll('[data-pay-search]'));
            const pagerCount = document.getElementById('aza-pay-pager-count');
            const filterItems = () => {
                const query = liveSearchInput.value.trim().toLowerCase();
                let visibleRows = 0;

                items.forEach((item) => {
                    const hay = (item.getAttribute('data-pay-search') || '').toLowerCase();
                    const match = query === '' || hay.includes(query);
                    item.style.display = match ? '' : 'none';
                    if (match && item.tagName === 'TR') {
                        visibleRows += 1;
                    }
                });

                if (pagerCount && items.some((el) => el.tagName === 'TR')) {
                    pagerCount.textContent = visibleRows > 0 ? `1-${visibleRows} / ${visibleRows}` : '0 / 0';
                }
            };

            liveSearchInput.addEventListener('input', filterItems);
        }

        const selectAll = document.getElementById('aza-pay-select-all');
        const rowChecks = Array.from(shell.querySelectorAll('.js-pay-row-check'));
        if (selectAll && rowChecks.length > 0) {
            selectAll.addEventListener('change', () => {
                rowChecks.forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
            });
        }

        shell.querySelectorAll('tr.js-pay-clickable-row[data-href]').forEach((row) => {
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

        const deleteSelectedBtn = document.getElementById('aza-pay-delete-selected');
        if (deleteSelectedBtn) {
            deleteSelectedBtn.addEventListener('click', (event) => {
                event.preventDefault();
                const ids = rowChecks.filter((cb) => cb.checked).map((cb) => cb.value);
                if (ids.length === 0) {
                    showToast('Select at least one pay run first.', 'warning');
                    return;
                }
                const deleteUrl = deleteSelectedBtn.getAttribute('data-delete-url') || '';
                const confirmMsg = deleteSelectedBtn.getAttribute('data-confirm') || 'Delete selected pay run(s)?';
                if (!deleteUrl || !window.confirm(confirmMsg)) {
                    return;
                }

                window.jQuery.post(deleteUrl, { ids }, (response) => {
                    if (response && response.success) {
                        showToast(response.message || 'Deleted successfully.', 'success');
                        window.setTimeout(() => window.location.reload(), 300);
                    } else {
                        showToast((response && response.message) || 'Could not delete selected runs.', 'danger');
                    }
                }, 'json').fail((xhr) => {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Delete failed.';
                    showToast(msg, 'danger');
                });
            });
        }

        shell.addEventListener('click', (event) => {
            const actionBtn = event.target.closest('.js-pay-post-action');
            if (!actionBtn) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();

            const url = actionBtn.getAttribute('data-url') || '';
            const confirmMsg = actionBtn.getAttribute('data-confirm') || '';
            if (!url) {
                return;
            }
            if (confirmMsg && !window.confirm(confirmMsg)) {
                return;
            }

            actionBtn.disabled = true;
            window.jQuery.post(url, {}, (response) => {
                if (response && response.success) {
                    showToast(response.message || 'Updated successfully.', 'success');
                    window.setTimeout(() => window.location.reload(), 300);
                } else {
                    actionBtn.disabled = false;
                    showToast((response && response.message) || 'Action could not be completed.', 'danger');
                }
            }, 'json').fail((xhr) => {
                actionBtn.disabled = false;
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Request failed. Please try again.';
                showToast(msg, 'danger');
            });
        });
    };

    const initPayslipAndStructureLiveMath = () => {
        const payTypeSelect = document.getElementById('aza-struct-pay-type');
        const basicGroup = document.getElementById('aza-struct-basic-group');
        const hourlyGroup = document.getElementById('aza-struct-hourly-group');
        const basicInput = document.getElementById('aza-struct-basic');
        const hourlyInput = document.getElementById('aza-struct-hourly');
        const allowInput = document.getElementById('aza-struct-allowances');
        const deductInput = document.getElementById('aza-struct-deductions');
        const netPreview = document.getElementById('aza-struct-net-preview');

        const parseNum = (el) => {
            if (!el) {
                return 0;
            }
            const clean = String(el.value || '0').replace(/[^0-9.-]/g, '');
            const val = parseFloat(clean);
            return Number.isFinite(val) ? val : 0;
        };

        const syncStructure = () => {
            if (!payTypeSelect) {
                return;
            }
            const isHourly = payTypeSelect.value === 'hourly';
            if (basicGroup) {
                basicGroup.style.opacity = isHourly ? '0.6' : '1';
            }
            if (hourlyGroup) {
                hourlyGroup.style.opacity = isHourly ? '1' : '0.6';
            }
            if (netPreview) {
                const base = isHourly ? parseNum(hourlyInput) * 160 : parseNum(basicInput);
                const net = Math.max(0, base + parseNum(allowInput) - parseNum(deductInput));
                const sym = netPreview.getAttribute('data-currency') || '';
                netPreview.textContent = (sym ? `${sym} ` : '') + net.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        };

        if (payTypeSelect) {
            payTypeSelect.addEventListener('change', syncStructure);
            [basicInput, hourlyInput, allowInput, deductInput].forEach((el) => {
                if (el) {
                    el.addEventListener('input', syncStructure);
                }
            });
            syncStructure();
        }

        const slipBasic = document.getElementById('aza-slip-basic');
        const slipAllow = document.getElementById('aza-slip-allow');
        const slipDeduct = document.getElementById('aza-slip-deduct');
        const slipHours = document.getElementById('aza-slip-hours');
        const slipNetDisplay = document.getElementById('aza-slip-net-display');
        const slipDaysDisplay = document.getElementById('aza-slip-days-display');
        const slipHoursKpi = document.getElementById('aza-slip-hours-kpi');
        const slipBasicRow = document.getElementById('aza-slip-basic-row');
        const slipAllowRow = document.getElementById('aza-slip-allow-row');
        const slipDeductRow = document.getElementById('aza-slip-deduct-row');
        const slipNetRow = document.getElementById('aza-slip-net-row');
        const slipGrossRow = document.getElementById('aza-slip-gross-row');
        const newSlipEmployee = document.getElementById('aza-new-slip-employee');

        const syncSlipMath = () => {
            if (!slipBasic && !slipAllow && !slipDeduct && !slipHours) {
                return;
            }
            const basic = Math.max(0, parseNum(slipBasic));
            const allow = Math.max(0, parseNum(slipAllow));
            const deduct = Math.max(0, parseNum(slipDeduct));
            const hours = Math.max(0, parseNum(slipHours));
            const gross = basic + allow;
            const net = Math.max(0, gross - deduct);
            const fmt = (v) => v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const sym = slipNetDisplay ? (slipNetDisplay.getAttribute('data-currency') || '') : '';
            const money = (v) => (sym ? `${sym} ` : '') + fmt(v);

            if (slipNetDisplay) {
                slipNetDisplay.textContent = money(net);
            }
            if (slipDaysDisplay) {
                const days = hours > 0 ? Math.round((hours / 8) * 10) / 10 : 0;
                slipDaysDisplay.textContent = `${days} Days`;
            }
            if (slipHoursKpi) {
                slipHoursKpi.textContent = `${hours.toFixed(1)}h`;
            }
            if (slipBasicRow) {
                slipBasicRow.textContent = money(basic);
            }
            if (slipAllowRow) {
                slipAllowRow.textContent = `+ ${money(allow)}`;
            }
            if (slipDeductRow) {
                slipDeductRow.textContent = `- ${money(deduct)}`;
            }
            if (slipGrossRow) {
                slipGrossRow.textContent = money(gross);
            }
            if (slipNetRow) {
                slipNetRow.textContent = money(net);
            }
        };

        [slipBasic, slipAllow, slipDeduct, slipHours].forEach((el) => {
            if (el) {
                el.addEventListener('input', syncSlipMath);
                el.addEventListener('change', syncSlipMath);
            }
        });

        if (newSlipEmployee) {
            newSlipEmployee.addEventListener('change', () => {
                const selected = newSlipEmployee.options[newSlipEmployee.selectedIndex];
                if (!selected) {
                    return;
                }
                if (slipBasic) {
                    slipBasic.value = selected.getAttribute('data-basic') || '0.00';
                }
                if (slipAllow) {
                    slipAllow.value = selected.getAttribute('data-allowances') || '0.00';
                }
                if (slipDeduct) {
                    slipDeduct.value = selected.getAttribute('data-deductions') || '0.00';
                }
                if (slipHours) {
                    slipHours.value = selected.getAttribute('data-hours') || '0';
                }
                syncSlipMath();
            });
        }
    };

    const initPayroll = () => {
        initDashboardWarnings();
        initPayrollShell();
        initPayslipAndStructureLiveMath();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPayroll);
    } else {
        initPayroll();
    }
})();
