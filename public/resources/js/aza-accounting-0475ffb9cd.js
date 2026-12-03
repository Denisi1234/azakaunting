(function () {
    'use strict';

    const initAccountingListShell = () => {
        const shell = document.getElementById('aza-acc-list-shell');
        if (!shell) {
            return;
        }

        const storageKey = shell.getAttribute('data-view-key') || 'aza_acc_view_mode';
        const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;
        const buttons = shell.querySelectorAll('[data-acc-view]');

        const applyViewMode = (mode, persist = false) => {
            const safeMode = mode === 'kanban' ? 'kanban' : 'list';
            shell.setAttribute('data-view-mode', safeMode);
            buttons.forEach((btn) => {
                const active = btn.getAttribute('data-acc-view') === safeMode;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (persist) {
                try {
                    window.sessionStorage.setItem(storageKey, safeMode);
                } catch (err) {
                    // Ignore storage quota errors
                }
            }
        };

        let initialMode = isMobile() ? 'kanban' : 'list';
        try {
            const saved = window.sessionStorage.getItem(storageKey);
            if (saved === 'list' || saved === 'kanban') {
                initialMode = saved;
            }
        } catch (err) {
            // Ignore storage errors
        }
        applyViewMode(initialMode, false);

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyViewMode(btn.getAttribute('data-acc-view') || 'list', true);
            });
        });

        const mobileSearchBtn = document.getElementById('aza-acc-m-search-btn');
        const searchSlot = document.getElementById('aza-acc-search-slot');
        if (mobileSearchBtn && searchSlot) {
            mobileSearchBtn.addEventListener('click', () => {
                const open = searchSlot.classList.toggle('is-mobile-open');
                mobileSearchBtn.classList.toggle('is-active', open);
                if (open) {
                    const input = searchSlot.querySelector('input[type="search"], input[name="q"]');
                    if (input) {
                        window.setTimeout(() => input.focus(), 60);
                    }
                }
            });
        }

        const csrfName = shell.getAttribute('data-csrf-name') || '';
        const csrfHash = shell.getAttribute('data-csrf-hash') || '';
        const currencySymbol = shell.getAttribute('data-currency-symbol') || '';

        const openRegisterPaymentSheet = (trigger) => {
            const payUrl = trigger.getAttribute('data-pay-url') || '';
            const ref = trigger.getAttribute('data-invoice-ref') || 'Invoice';
            const customer = trigger.getAttribute('data-invoice-customer') || '';
            const due = parseFloat(trigger.getAttribute('data-invoice-due') || '0') || 0;

            if (!payUrl || !window.AzaSheet || typeof window.AzaSheet.open !== 'function') {
                return;
            }

            const form = document.createElement('form');
            form.method = 'post';
            form.action = payUrl;
            form.style.display = 'flex';
            form.style.flexDirection = 'column';
            form.style.gap = '12px';

            if (csrfName && csrfHash) {
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = csrfName;
                csrfInput.value = csrfHash;
                form.appendChild(csrfInput);
            }

            const summary = document.createElement('div');
            summary.style.padding = '10px 12px';
            summary.style.borderRadius = '6px';
            summary.style.background = '#f8f9fa';
            summary.style.border = '1px solid #e5e7eb';
            summary.style.fontSize = '13px';

            const sumTitle = document.createElement('div');
            sumTitle.style.fontWeight = '600';
            sumTitle.textContent = `${ref} — ${customer}`;
            const sumDue = document.createElement('div');
            sumDue.style.color = '#6b7280';
            sumDue.style.marginTop = '2px';
            sumDue.textContent = `Balance Due: ${currencySymbol ? currencySymbol + ' ' : ''}${due.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            summary.appendChild(sumTitle);
            summary.appendChild(sumDue);
            form.appendChild(summary);

            const makeField = (labelText, inputEl) => {
                const wrap = document.createElement('div');
                wrap.style.display = 'flex';
                wrap.style.flexDirection = 'column';
                wrap.style.gap = '4px';
                const lbl = document.createElement('label');
                lbl.textContent = labelText;
                lbl.style.fontSize = '12.5px';
                lbl.style.fontWeight = '600';
                lbl.style.color = '#4b5563';
                lbl.style.margin = '0';
                inputEl.className = 'form-control';
                inputEl.style.width = '100%';
                inputEl.style.boxSizing = 'border-box';
                inputEl.style.minHeight = '40px';
                inputEl.style.fontSize = '15px';
                wrap.appendChild(lbl);
                wrap.appendChild(inputEl);
                return wrap;
            };

            const amountInput = document.createElement('input');
            amountInput.type = 'number';
            amountInput.name = 'payment_amount';
            amountInput.step = '0.01';
            amountInput.min = '0.01';
            amountInput.required = true;
            amountInput.value = due.toFixed(2);
            form.appendChild(makeField('Payment Amount', amountInput));

            const methodSelect = document.createElement('select');
            methodSelect.name = 'payment_type';
            ['Cash', 'Bank Transfer', 'Mobile Money', 'Card', 'Cheque'].forEach((method) => {
                const opt = document.createElement('option');
                opt.value = method;
                opt.textContent = method;
                methodSelect.appendChild(opt);
            });
            form.appendChild(makeField('Payment Method', methodSelect));

            const refInput = document.createElement('input');
            refInput.type = 'text';
            refInput.name = 'reference_code';
            refInput.placeholder = 'Optional receipt / bank reference';
            form.appendChild(makeField('Reference', refInput));

            const submitBtn = document.createElement('button');
            submitBtn.type = 'submit';
            submitBtn.className = 'btn btn-primary';
            submitBtn.style.minHeight = '44px';
            submitBtn.style.fontWeight = '600';
            submitBtn.textContent = 'Create Payment';
            form.appendChild(submitBtn);

            window.AzaSheet.open(`Register Payment · ${ref}`, (container) => {
                container.appendChild(form);
            });
        };

        shell.addEventListener('click', (event) => {
            const trigger = event.target.closest('.js-register-payment');
            if (!trigger) {
                return;
            }
            event.preventDefault();
            openRegisterPaymentSheet(trigger);
        });
    };

    const initCoaTypeFilter = () => {
        const bar = document.getElementById('aza-coa-filter-bar');
        const table = document.getElementById('aza-coa-table');
        if (!bar || !table) {
            return;
        }
        const rows = Array.from(table.querySelectorAll('tbody tr[data-acc-type]'));
        const chips = Array.from(bar.querySelectorAll('[data-coa-filter]'));

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                const target = chip.getAttribute('data-coa-filter') || 'all';
                chips.forEach((c) => c.classList.toggle('is-active', c === chip));
                rows.forEach((row) => {
                    const type = row.getAttribute('data-acc-type') || '';
                    row.style.display = (target === 'all' || type === target) ? '' : 'none';
                });
            });
        });
    };

    const initAccountingUi = () => {
        initAccountingListShell();
        initCoaTypeFilter();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAccountingUi);
    } else {
        initAccountingUi();
    }
})();
