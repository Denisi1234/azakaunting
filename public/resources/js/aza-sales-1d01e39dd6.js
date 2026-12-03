(function () {
    'use strict';

    const MOBILE_BP = 768;

    const svgIcon = (name, size = 18) => {
        const paths = {
            'list': '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
            'kanban': '<rect x="3" y="4" width="5" height="14" rx="1"/><rect x="10" y="4" width="5" height="9" rx="1"/><rect x="17" y="4" width="4" height="16" rx="1"/>',
            'x': '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>'
        };
        return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || ''}</svg>`;
    };

    const formatMoney = (val, symbol) => {
        const num = Number(val) || 0;
        const formatted = Math.abs(num).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const prefix = symbol ? symbol + ' ' : '';
        return (num < 0 ? '-' : '') + prefix + formatted;
    };

    const initOrdersList = () => {
        const shell = document.getElementById('aza-sales-orders-shell');
        if (!shell) {
            return;
        }

        let userPinned = false;
        let currentMode = window.innerWidth < MOBILE_BP ? 'kanban' : 'list';

        const viewBtns = Array.from(shell.querySelectorAll('.js-sales-view-btn'));
        const mobileViewBtn = document.getElementById('aza-sales-m-view-btn');

        const applyViewMode = (mode, manual = false) => {
            currentMode = mode === 'kanban' ? 'kanban' : 'list';
            if (manual) {
                userPinned = true;
            }
            shell.classList.toggle('is-kanban', currentMode === 'kanban');
            viewBtns.forEach((btn) => {
                btn.classList.toggle('is-active', btn.getAttribute('data-view-mode') === currentMode);
            });
            if (mobileViewBtn) {
                mobileViewBtn.innerHTML = svgIcon(currentMode === 'kanban' ? 'kanban' : 'list', 17);
            }
        };

        applyViewMode(currentMode, false);

        viewBtns.forEach((btn) => {
            btn.addEventListener('click', () => applyViewMode(btn.getAttribute('data-view-mode'), true));
        });

        window.addEventListener('resize', () => {
            if (!userPinned) {
                applyViewMode(window.innerWidth < MOBILE_BP ? 'kanban' : 'list', false);
            }
        });

        if (mobileViewBtn && window.AzaSheet) {
            mobileViewBtn.addEventListener('click', () => {
                window.AzaSheet.open('Switch View', (container) => {
                    const grid = document.createElement('div');
                    grid.className = 'aza-sheet-tiles';
                    [
                        { id: 'kanban', label: 'Cards', icon: 'kanban' },
                        { id: 'list', label: 'List', icon: 'list' }
                    ].forEach((opt) => {
                        const tile = document.createElement('button');
                        tile.type = 'button';
                        tile.className = 'aza-sheet-tile' + (currentMode === opt.id ? ' is-active' : '');
                        tile.innerHTML = svgIcon(opt.icon, 22) + `<span>${opt.label}</span>`;
                        tile.addEventListener('click', () => {
                            applyViewMode(opt.id, true);
                            window.AzaSheet.close();
                        });
                        grid.appendChild(tile);
                    });
                    container.appendChild(grid);
                });
            });
        }

        // Mobile search toggle
        const mobileSearchBtn = document.getElementById('aza-sales-m-search-btn');
        const searchSlot = document.getElementById('aza-sales-search-slot');
        if (mobileSearchBtn && searchSlot) {
            mobileSearchBtn.addEventListener('click', () => {
                const open = searchSlot.classList.toggle('is-mobile-open');
                mobileSearchBtn.classList.toggle('is-active', open);
                mobileSearchBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    const input = document.getElementById('aza-sales-search-input');
                    if (input) {
                        input.focus();
                    }
                }
            });
        }

        // Row click navigation + checkboxes
        shell.querySelectorAll('.aza-sales-table tbody tr[data-href]').forEach((tr) => {
            tr.addEventListener('click', () => {
                const href = tr.getAttribute('data-href');
                if (href) {
                    window.location.href = href;
                }
            });
        });

        const selectAll = document.getElementById('aza-sales-select-all');
        const rowChecks = Array.from(shell.querySelectorAll('.js-sales-row-check'));
        if (selectAll) {
            selectAll.addEventListener('change', () => {
                rowChecks.forEach((chk) => {
                    chk.checked = selectAll.checked;
                    const tr = chk.closest('tr');
                    if (tr) {
                        tr.classList.toggle('is-selected', chk.checked);
                    }
                });
            });
        }
        rowChecks.forEach((chk) => {
            chk.addEventListener('change', () => {
                const tr = chk.closest('tr');
                if (tr) {
                    tr.classList.toggle('is-selected', chk.checked);
                }
            });
        });
    };

    const initOrderForm = () => {
        const shell = document.getElementById('aza-sales-form-shell');
        if (!shell) {
            return;
        }

        const symbol = shell.getAttribute('data-currency-symbol') || '';
        let catalog = [];
        try {
            catalog = JSON.parse(shell.getAttribute('data-catalog') || '[]');
        } catch (err) {
            catalog = [];
        }

        const tbody = document.getElementById('aza-order-lines-tbody');
        const mobileList = document.getElementById('aza-mobile-lines-list');
        const addDesktopBtn = document.getElementById('aza-add-line-desktop');
        const addMobileBtn = document.getElementById('aza-add-line-mobile');
        const untaxedEl = document.getElementById('aza-tot-untaxed');
        const taxEl = document.getElementById('aza-tot-tax');
        const grandEl = document.getElementById('aza-tot-grand');
        const dueEl = document.getElementById('aza-tot-due');
        const paidAmount = parseFloat(shell.getAttribute('data-paid') || '0') || 0;
        const defaultTaxRate = parseFloat(shell.getAttribute('data-tax-rate') || '0') || 0;
        const catalogById = new Map(catalog.map((item) => [String(item.id), item]));

        const recalcAll = () => {
            if (!tbody) {
                return;
            }
            let subtotalSum = 0;
            let taxSum = 0;
            const rows = Array.from(tbody.querySelectorAll('.js-order-line-row'));

            rows.forEach((row) => {
                const qty = parseFloat((row.querySelector('.js-line-qty') || {}).value) || 0;
                const price = parseFloat((row.querySelector('.js-line-price') || {}).value) || 0;
                const disc = Math.min(100, Math.max(0, parseFloat((row.querySelector('.js-line-disc') || {}).value) || 0));
                const lineTotal = qty * price * (1 - disc / 100);
                subtotalSum += lineTotal;

                const sel = row.querySelector('.js-line-item');
                const matched = sel ? catalogById.get(String(sel.value)) : null;
                const rowTaxRate = matched && typeof matched.tax_percent === 'number'
                    ? matched.tax_percent
                    : defaultTaxRate;
                taxSum += lineTotal * (rowTaxRate / 100);

                const subCell = row.querySelector('.js-line-sub');
                if (subCell) {
                    subCell.textContent = formatMoney(lineTotal, symbol);
                }
            });

            const grandTotal = subtotalSum + taxSum;
            const amountDue = Math.max(0, grandTotal - paidAmount);

            if (untaxedEl) {
                untaxedEl.textContent = formatMoney(subtotalSum, symbol);
            }
            if (taxEl) {
                taxEl.textContent = formatMoney(taxSum, symbol);
            }
            if (grandEl) {
                grandEl.textContent = formatMoney(grandTotal, symbol);
            }
            if (dueEl) {
                dueEl.textContent = formatMoney(amountDue, symbol);
            }
            syncMobileCards();
        };

        const syncMobileCards = () => {
            if (!tbody || !mobileList) {
                return;
            }
            mobileList.innerHTML = '';
            const rows = Array.from(tbody.querySelectorAll('.js-order-line-row'));

            rows.forEach((row) => {
                const sel = row.querySelector('.js-line-item');
                const name = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex].text : 'Product';
                const qty = parseFloat((row.querySelector('.js-line-qty') || {}).value) || 0;
                const price = parseFloat((row.querySelector('.js-line-price') || {}).value) || 0;
                const disc = parseFloat((row.querySelector('.js-line-disc') || {}).value) || 0;
                const lineTotal = qty * price * (1 - disc / 100);

                const card = document.createElement('div');
                card.className = 'aza-mobile-line-card';

                const top = document.createElement('div');
                top.className = 'aza-mobile-line-top';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'aza-mobile-line-name';
                nameSpan.textContent = name;
                const subSpan = document.createElement('span');
                subSpan.className = 'aza-mobile-line-sub';
                subSpan.textContent = formatMoney(lineTotal, symbol);
                top.appendChild(nameSpan);
                top.appendChild(subSpan);

                const meta = document.createElement('div');
                meta.className = 'aza-mobile-line-meta';
                const detail = document.createElement('span');
                detail.textContent = `${qty} × ${formatMoney(price, symbol)}` + (disc > 0 ? ` (-${disc}%)` : '');
                const rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.className = 'aza-bi-filter-chevron';
                rmBtn.setAttribute('aria-label', 'Remove line');
                rmBtn.innerHTML = svgIcon('x', 15);
                rmBtn.addEventListener('click', () => {
                    row.remove();
                    recalcAll();
                });
                meta.appendChild(detail);
                meta.appendChild(rmBtn);

                card.appendChild(top);
                card.appendChild(meta);
                mobileList.appendChild(card);
            });
        };

        const appendLineRow = (preset = null) => {
            if (!tbody) {
                return;
            }
            const firstItem = preset || catalog[0] || { id: 0, name: 'Select product...', price: 0 };
            const tr = document.createElement('tr');
            tr.className = 'js-order-line-row';

            const optsHtml = catalog.map((ci) => {
                const selected = Number(ci.id) === Number(firstItem.id) ? ' selected' : '';
                const safeName = String(ci.name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return `<option value="${ci.id}" data-price="${ci.price}"${selected}>${safeName}</option>`;
            }).join('');

            const qtyVal = preset && preset.qty ? preset.qty : 1;
            const priceVal = preset && preset.price !== undefined ? preset.price : (firstItem.price || 0);
            const discVal = preset && preset.discount ? preset.discount : 0;

            tr.innerHTML = `
                <td>
                    <select name="line_item_id[]" class="form-control input-sm js-line-item">${optsHtml}</select>
                    <input type="hidden" name="line_description[]" value="">
                </td>
                <td><input type="number" step="0.01" min="0.01" name="line_qty[]" class="form-control input-sm text-right js-line-qty" value="${qtyVal}"></td>
                <td><input type="number" step="0.01" min="0" name="line_price[]" class="form-control input-sm text-right js-line-price" value="${priceVal}"></td>
                <td><input type="number" step="0.1" min="0" max="100" name="line_discount[]" class="form-control input-sm text-right js-line-disc" value="${discVal}"></td>
                <td class="text-right"><strong class="js-line-sub">${formatMoney(qtyVal * priceVal, symbol)}</strong></td>
                <td class="text-right"><button type="button" class="aza-bi-filter-chevron js-line-remove" aria-label="Remove line">${svgIcon('x', 15)}</button></td>
            `;

            tbody.appendChild(tr);
            bindRowEvents(tr);
            recalcAll();
        };

        const bindRowEvents = (row) => {
            const sel = row.querySelector('.js-line-item');
            const priceInp = row.querySelector('.js-line-price');
            if (sel) {
                sel.addEventListener('change', () => {
                    const opt = sel.options[sel.selectedIndex];
                    const p = opt ? opt.getAttribute('data-price') : null;
                    if (p !== null && priceInp) {
                        priceInp.value = p;
                    }
                    recalcAll();
                });
            }
            row.querySelectorAll('.js-line-qty, .js-line-price, .js-line-disc').forEach((inp) => {
                inp.addEventListener('input', recalcAll);
            });
            const rm = row.querySelector('.js-line-remove');
            if (rm) {
                rm.addEventListener('click', () => {
                    row.remove();
                    recalcAll();
                });
            }
        };

        if (tbody) {
            tbody.querySelectorAll('.js-order-line-row').forEach(bindRowEvents);
            syncMobileCards();
        }

        if (addDesktopBtn) {
            addDesktopBtn.addEventListener('click', () => appendLineRow());
        }

        if (addMobileBtn && window.AzaSheet) {
            addMobileBtn.addEventListener('click', () => {
                window.AzaSheet.open('Add Product Line', (container) => {
                    const wrap = document.createElement('div');
                    wrap.style.display = 'flex';
                    wrap.style.flexDirection = 'column';
                    wrap.style.gap = '12px';

                    const opts = catalog.map((ci) => {
                        const safeName = String(ci.name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        return `<option value="${ci.id}" data-price="${ci.price}">${safeName}</option>`;
                    }).join('');
                    const initPrice = catalog[0] ? catalog[0].price : 0;

                    wrap.innerHTML = `
                        <div>
                            <label class="aza-bi-popover-label" for="aza-m-line-prod">Product</label>
                            <select id="aza-m-line-prod" class="form-control">${opts}</select>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                            <div>
                                <label class="aza-bi-popover-label" for="aza-m-line-qty">Quantity</label>
                                <input type="number" id="aza-m-line-qty" class="form-control" step="0.01" min="0.01" value="1">
                            </div>
                            <div>
                                <label class="aza-bi-popover-label" for="aza-m-line-price">Unit Price</label>
                                <input type="number" id="aza-m-line-price" class="form-control" step="0.01" min="0" value="${initPrice}">
                            </div>
                        </div>
                        <div>
                            <label class="aza-bi-popover-label" for="aza-m-line-disc">Discount (%)</label>
                            <input type="number" id="aza-m-line-disc" class="form-control" step="0.1" min="0" max="100" value="0">
                        </div>
                        <button type="button" id="aza-m-line-confirm" class="btn btn-primary" style="min-height:44px;font-size:15px;">Add Line</button>
                    `;

                    container.appendChild(wrap);

                    const prodSel = wrap.querySelector('#aza-m-line-prod');
                    const priceInp = wrap.querySelector('#aza-m-line-price');
                    if (prodSel && priceInp) {
                        prodSel.addEventListener('change', () => {
                            const opt = prodSel.options[prodSel.selectedIndex];
                            if (opt && opt.getAttribute('data-price') !== null) {
                                priceInp.value = opt.getAttribute('data-price');
                            }
                        });
                    }

                    const confirmBtn = wrap.querySelector('#aza-m-line-confirm');
                    if (confirmBtn) {
                        confirmBtn.addEventListener('click', () => {
                            const selectedId = Number(prodSel ? prodSel.value : 0);
                            const qty = parseFloat((wrap.querySelector('#aza-m-line-qty') || {}).value) || 1;
                            const price = parseFloat(priceInp ? priceInp.value : 0) || 0;
                            const discount = parseFloat((wrap.querySelector('#aza-m-line-disc') || {}).value) || 0;
                            appendLineRow({ id: selectedId, qty, price, discount });
                            window.AzaSheet.close();
                        });
                    }
                });
            });
        }

        // Mobile Smart Links / Actions Bottom Sheet
        const smartTpl = document.getElementById('aza-sales-smart-tpl');
        const openSmartSheet = (title) => {
            if (smartTpl && window.AzaSheet) {
                window.AzaSheet.open(title, (container) => {
                    container.appendChild(smartTpl.content.cloneNode(true));
                });
            }
        };

        const mSmartBtn = document.getElementById('aza-sales-m-smart-btn');
        const mActionsBtn = document.getElementById('aza-sales-m-actions-btn');
        if (mSmartBtn) {
            mSmartBtn.addEventListener('click', () => openSmartSheet('Related Documents'));
        }
        if (mActionsBtn) {
            mActionsBtn.addEventListener('click', () => openSmartSheet('Order Actions'));
        }
    };

    const boot = () => {
        initOrdersList();
        initOrderForm();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
