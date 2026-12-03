(function () {
    'use strict';

    const showToast = (message, type = 'success') => {
        if (window.jQuery && typeof window.jQuery.notify === 'function') {
            window.jQuery.notify({ message }, { type });
            return;
        }
        window.alert(message);
    };

    const initCustomerWorkspace = () => {
        const shell = document.getElementById('aza-cust-shell');
        if (!shell) {
            return;
        }

        const viewKey = shell.getAttribute('data-view-key') || '';
        const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;
        const viewButtons = Array.from(shell.querySelectorAll('[data-cust-view]'));

        const applyViewMode = (mode, persist = false) => {
            const allowed = ['list', 'kanban', 'graph'];
            const safeMode = allowed.includes(mode) ? mode : 'list';
            shell.setAttribute('data-view-mode', safeMode);
            viewButtons.forEach((btn) => {
                const active = btn.getAttribute('data-cust-view') === safeMode;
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
            const desktopDefault = shell.getAttribute('data-default-desktop-view') || 'list';
            const defaultMode = isMobile() ? 'kanban' : desktopDefault;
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
                    applyViewMode(btn.getAttribute('data-cust-view') || 'list', true);
                });
            });
        }

        const mobileSearchBtn = document.getElementById('aza-cust-m-search-btn');
        const searchSlot = document.getElementById('aza-cust-search-slot');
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

        const liveSearch = document.getElementById('aza-cust-live-search');
        if (liveSearch) {
            const items = Array.from(shell.querySelectorAll('[data-cust-search]'));
            const pagerCount = document.getElementById('aza-cust-pager-count');
            const filterItems = () => {
                const q = liveSearch.value.trim().toLowerCase();
                let visibleRows = 0;

                items.forEach((el) => {
                    const hay = (el.getAttribute('data-cust-search') || '').toLowerCase();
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

        const selectAll = document.getElementById('aza-cust-select-all');
        const rowChecks = Array.from(shell.querySelectorAll('.js-cust-row-check'));
        if (selectAll && rowChecks.length > 0) {
            selectAll.addEventListener('change', () => {
                rowChecks.forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
            });
        }

        shell.querySelectorAll('tr.js-cust-clickable-row[data-href]').forEach((row) => {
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

        const emailSelectedBtn = document.getElementById('aza-cust-email-selected');
        if (emailSelectedBtn) {
            emailSelectedBtn.addEventListener('click', (event) => {
                event.preventDefault();
                const emails = rowChecks
                    .filter((cb) => cb.checked)
                    .map((cb) => (cb.getAttribute('data-email') || '').trim())
                    .filter((mail) => mail !== '');

                if (emails.length === 0) {
                    showToast('Select at least one customer with an email address.', 'warning');
                    return;
                }
                window.location.href = `mailto:${emails.join(',')}`;
            });
        }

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
                    showToast('Select at least one customer first.', 'warning');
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

        bindBatchAction('aza-cust-delete-selected', 'Archive/delete selected customer(s)?');
        bindBatchAction('aza-cust-restore-selected', 'Restore selected customer(s)?');
        bindBatchAction('aza-cust-single-delete', 'Archive this customer?');
        bindBatchAction('aza-cust-single-restore', 'Restore this customer?');

        const csvForm = document.getElementById('aza-cust-csv-form');
        if (csvForm) {
            csvForm.addEventListener('submit', (event) => {
                event.preventDefault();
                const submitBtn = csvForm.querySelector('button[type="submit"]');
                const formData = new FormData(csvForm);
                if (submitBtn) {
                    submitBtn.disabled = true;
                }

                window.fetch(csvForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                })
                    .then((res) => res.json())
                    .then((data) => {
                        if (data && data.success) {
                            showToast(data.message || 'CSV imported.', 'success');
                            window.setTimeout(() => window.location.reload(), 400);
                        } else {
                            if (submitBtn) {
                                submitBtn.disabled = false;
                            }
                            showToast((data && data.message) || 'CSV import failed.', 'danger');
                        }
                    })
                    .catch(() => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                        }
                        showToast('Upload failed. Please verify the CSV file.', 'danger');
                    });
            });
        }
    };

    const initCustomerForm = () => {
        const firstEl = document.getElementById('aza-cust-first-name');
        const lastEl = document.getElementById('aza-cust-last-name');
        const companyEl = document.getElementById('aza-cust-company');
        const avatarEl = document.getElementById('aza-cust-avatar-preview');
        const syncAvatar = () => {
            if (!avatarEl) {
                return;
            }
            const preferCompany = avatarEl.getAttribute('data-prefer-company') === '1';
            const fallbackInitials = avatarEl.getAttribute('data-default-initials') || 'CU';
            const f = ((firstEl && firstEl.value) || '').trim();
            const l = ((lastEl && lastEl.value) || '').trim();
            const c = ((companyEl && companyEl.value) || '').trim();

            if (preferCompany && c !== '') {
                const words = c.split(/\s+/).filter(Boolean);
                avatarEl.textContent = words.length >= 2
                    ? (words[0].charAt(0) + words[1].charAt(0)).toUpperCase()
                    : c.slice(0, 2).toUpperCase();
                return;
            }
            if (f !== '' && l !== '') {
                avatarEl.textContent = (f.charAt(0) + l.charAt(0)).toUpperCase();
                return;
            }
            if (f !== '' || l !== '' || c !== '') {
                avatarEl.textContent = (f || l || c).slice(0, 2).toUpperCase();
                return;
            }
            avatarEl.textContent = fallbackInitials;
        };

        if (firstEl || lastEl || companyEl) {
            [firstEl, lastEl, companyEl].forEach((el) => {
                if (el) {
                    el.addEventListener('input', syncAvatar);
                }
            });
        }

        const taxNameEl = document.getElementById('aza-cust-tax-code-name');
        const taxIdEl = document.getElementById('aza-cust-tax-code-id');
        if (taxNameEl && taxIdEl) {
            taxNameEl.addEventListener('change', () => {
                if (!taxNameEl.value.trim()) {
                    taxIdEl.value = '';
                }
            });

            const taxSource = taxNameEl.getAttribute('data-suggest-url') || '';
            if (window.jQuery && typeof window.jQuery.fn.autocomplete === 'function' && taxSource) {
                window.jQuery(taxNameEl).autocomplete({
                    source: taxSource,
                    minChars: 0,
                    delay: 50,
                    select: (_event, ui) => {
                        taxIdEl.value = ui.item.value || '';
                        taxNameEl.value = ui.item.label || '';
                        return false;
                    },
                });
            }
        }
    };

    const initSmsComposer = () => {
        const form = document.getElementById('aza-sms-form');
        const phoneInput = document.getElementById('aza-msg-phone');
        const messageInput = document.getElementById('aza-msg-text');
        const counterEl = document.getElementById('aza-msg-counter');

        const updateCounter = () => {
            if (!messageInput || !counterEl) {
                return;
            }
            const len = messageInput.value.length;
            const segments = len === 0 ? 0 : Math.ceil(len / 160);
            counterEl.textContent = `${len} chars \u00B7 ${segments} SMS`;
        };

        if (messageInput) {
            messageInput.addEventListener('input', updateCounter);
            updateCounter();
        }

        if (phoneInput) {
            document.querySelectorAll('.js-msg-recipient[data-phone]').forEach((chip) => {
                chip.addEventListener('click', () => {
                    const nextPhone = (chip.getAttribute('data-phone') || '').trim();
                    if (!nextPhone) {
                        return;
                    }
                    const existing = phoneInput.value
                        .split(',')
                        .map((item) => item.trim())
                        .filter(Boolean);
                    if (!existing.includes(nextPhone)) {
                        existing.push(nextPhone);
                    }
                    phoneInput.value = existing.join(', ');
                    chip.classList.add('is-added');
                    if (messageInput) {
                        messageInput.focus();
                    }
                });
            });
        }

        if (form) {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                const formData = new FormData(form);
                if (submitBtn) {
                    submitBtn.disabled = true;
                }

                window.fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                })
                    .then((res) => res.json())
                    .then((data) => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                        }
                        if (data && data.success) {
                            showToast(data.message || 'Message sent.', 'success');
                            if (messageInput) {
                                messageInput.value = '';
                                updateCounter();
                            }
                        } else {
                            showToast((data && data.message) || 'Message failed to send.', 'danger');
                        }
                    })
                    .catch(() => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                        }
                        showToast('Request failed. Please try again.', 'danger');
                    });
            });
        }
    };

    const initEmployeeForm = () => {
        const form = document.getElementById('aza-employee-form');
        if (!form) {
            return;
        }

        const isNew = form.getAttribute('data-is-new') === '1';
        const initialRole = form.getAttribute('data-selected-role') || 'cashier';
        const checkUrl = form.getAttribute('data-check-username') || '';
        let rolePresets = {};
        try {
            rolePresets = JSON.parse(form.getAttribute('data-role-presets') || '{}') || {};
        } catch (err) {
            rolePresets = {};
        }

        const firstEl = document.getElementById('aza-cust-first-name');
        const lastEl = document.getElementById('aza-cust-last-name');
        const alertEl = document.getElementById('aza-emp-form-alert');
        const saveBtn = document.getElementById('aza-emp-save-btn');
        const statusSelect = document.getElementById('aza-emp-status');
        const stagePills = Array.from(form.querySelectorAll('[data-emp-stage]'));
        const hasLoginEl = document.getElementById('aza-emp-has-login');
        const loginWrap = document.getElementById('aza-emp-login-fields');
        const usernameEl = document.getElementById('aza-emp-username');
        const userStatusEl = document.getElementById('aza-emp-username-status');
        const pwdEl = document.getElementById('aza-emp-password');
        const repPwdEl = document.getElementById('aza-emp-repeat-password');
        const pwdStatusEl = document.getElementById('aza-emp-pwd-status');
        const matchStatusEl = document.getElementById('aza-emp-match-status');
        const genPwdBtn = document.getElementById('aza-emp-gen-pwd');
        const roleInput = document.getElementById('aza-emp-role-input');
        const roleCards = Array.from(form.querySelectorAll('.js-emp-role-card'));
        const roleSummaryEl = document.getElementById('aza-emp-role-summary');
        const modCards = Array.from(form.querySelectorAll('.js-emp-mod-card'));

        const showFormError = (msg) => {
            if (alertEl) {
                alertEl.textContent = msg;
                alertEl.style.display = 'block';
                alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            showToast(msg, 'danger');
        };

        const clearFormError = () => {
            if (alertEl) {
                alertEl.textContent = '';
                alertEl.style.display = 'none';
            }
        };

        const showTab = (paneHref) => {
            const tabLink = document.querySelector(`#aza-emp-tabs a[href="${paneHref}"]`);
            if (!tabLink) {
                return;
            }
            if (window.jQuery && typeof window.jQuery(tabLink).tab === 'function') {
                window.jQuery(tabLink).tab('show');
            } else {
                tabLink.click();
            }
        };

        if (statusSelect && stagePills.length > 0) {
            const syncStages = (val) => {
                stagePills.forEach((pill) => {
                    pill.classList.toggle('is-active', pill.getAttribute('data-emp-stage') === val);
                });
            };
            stagePills.forEach((pill) => {
                pill.addEventListener('click', () => {
                    const next = pill.getAttribute('data-emp-stage') || 'active';
                    statusSelect.value = next;
                    syncStages(next);
                });
            });
            statusSelect.addEventListener('change', () => syncStages(statusSelect.value));
        }

        const isLoginEnabled = () => !hasLoginEl || hasLoginEl.checked;
        const syncLoginVisibility = () => {
            const enabled = isLoginEnabled();
            if (loginWrap) {
                loginWrap.style.opacity = enabled ? '1' : '0.5';
            }
            ['aza-emp-req-user', 'aza-emp-req-pwd', 'aza-emp-req-rep'].forEach((id) => {
                const req = document.getElementById(id);
                if (req) {
                    req.style.display = enabled ? '' : 'none';
                }
            });
        };
        if (hasLoginEl) {
            hasLoginEl.addEventListener('change', syncLoginVisibility);
            syncLoginVisibility();
        }

        let usernameTouched = !isNew || Boolean(usernameEl && usernameEl.value.trim() !== '');
        let checkTimer = 0;

        const runUsernameCheck = () => {
            if (!usernameEl || !userStatusEl) {
                return;
            }
            const val = usernameEl.value.trim();
            if (val === '') {
                userStatusEl.textContent = '';
                userStatusEl.className = 'aza-emp-hint';
                return;
            }
            if (val.length < 5) {
                userStatusEl.textContent = 'Minimum 5 characters required.';
                userStatusEl.className = 'aza-emp-hint is-err';
                return;
            }
            if (!checkUrl) {
                return;
            }
            userStatusEl.textContent = 'Checking availability...';
            userStatusEl.className = 'aza-emp-hint';
            window.fetch(`${checkUrl}?username=${encodeURIComponent(val)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then((res) => res.json())
                .then((ok) => {
                    if (usernameEl.value.trim() !== val) {
                        return;
                    }
                    const available = ok === true || ok === 'true';
                    userStatusEl.textContent = available ? 'Username is available.' : 'Username is already in use.';
                    userStatusEl.className = available ? 'aza-emp-hint is-ok' : 'aza-emp-hint is-err';
                })
                .catch(() => {
                    userStatusEl.textContent = '';
                    userStatusEl.className = 'aza-emp-hint';
                });
        };

        const suggestUsername = () => {
            if (!usernameEl || usernameTouched || !isNew) {
                return;
            }
            const f = ((firstEl && firstEl.value) || '').trim().toLowerCase().replace(/[^a-z0-9]/g, '');
            const l = ((lastEl && lastEl.value) || '').trim().toLowerCase().replace(/[^a-z0-9]/g, '');
            const candidate = [f, l].filter(Boolean).join('.');
            usernameEl.value = candidate;
            window.clearTimeout(checkTimer);
            checkTimer = window.setTimeout(runUsernameCheck, 300);
        };

        if (firstEl || lastEl) {
            [firstEl, lastEl].forEach((el) => {
                if (el) {
                    el.addEventListener('input', suggestUsername);
                }
            });
        }

        if (usernameEl) {
            usernameEl.addEventListener('input', () => {
                usernameTouched = usernameEl.value.trim() !== '';
                window.clearTimeout(checkTimer);
                checkTimer = window.setTimeout(runUsernameCheck, 260);
            });
        }

        const updatePasswordHints = () => {
            if (!pwdEl || !repPwdEl) {
                return;
            }
            const p1 = pwdEl.value;
            const p2 = repPwdEl.value;
            if (pwdStatusEl) {
                if (p1 === '') {
                    pwdStatusEl.textContent = '';
                    pwdStatusEl.className = 'aza-emp-hint';
                } else if (p1.length < 8) {
                    pwdStatusEl.textContent = `Too short (${p1.length}/8 characters).`;
                    pwdStatusEl.className = 'aza-emp-hint is-err';
                } else {
                    pwdStatusEl.textContent = 'Length OK.';
                    pwdStatusEl.className = 'aza-emp-hint is-ok';
                }
            }
            if (matchStatusEl) {
                if (p1 === '' && p2 === '') {
                    matchStatusEl.textContent = '';
                    matchStatusEl.className = 'aza-emp-hint';
                } else if (p1 === p2) {
                    matchStatusEl.textContent = 'Passwords match.';
                    matchStatusEl.className = 'aza-emp-hint is-ok';
                } else {
                    matchStatusEl.textContent = 'Passwords do not match yet.';
                    matchStatusEl.className = 'aza-emp-hint is-err';
                }
            }
        };

        if (pwdEl) {
            pwdEl.addEventListener('input', updatePasswordHints);
        }
        if (repPwdEl) {
            repPwdEl.addEventListener('input', updatePasswordHints);
        }

        form.querySelectorAll('.js-emp-toggle-pwd[data-target]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-target') || '');
                if (!target) {
                    return;
                }
                const nextType = target.type === 'password' ? 'text' : 'password';
                target.type = nextType;
                btn.textContent = nextType === 'text' ? 'Hide' : 'Show';
            });
        });

        if (genPwdBtn && pwdEl && repPwdEl) {
            genPwdBtn.addEventListener('click', () => {
                const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#$';
                const bytes = new Uint8Array(12);
                if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
                    window.crypto.getRandomValues(bytes);
                } else {
                    for (let i = 0; i < bytes.length; i += 1) {
                        bytes[i] = Math.floor(Math.random() * 256);
                    }
                }
                let generated = '';
                for (let i = 0; i < bytes.length; i += 1) {
                    generated += alphabet.charAt(bytes[i] % alphabet.length);
                }
                pwdEl.value = generated;
                repPwdEl.value = generated;
                pwdEl.type = 'text';
                repPwdEl.type = 'text';
                form.querySelectorAll('.js-emp-toggle-pwd').forEach((btn) => {
                    btn.textContent = 'Hide';
                });
                updatePasswordHints();
                if (pwdStatusEl) {
                    pwdStatusEl.textContent = `Generated: ${generated}`;
                    pwdStatusEl.className = 'aza-emp-hint is-ok';
                }
            });
        }

        let isApplyingPreset = false;

        const syncModuleCard = (card) => {
            const toggle = card.querySelector('.js-emp-mod-toggle');
            if (!toggle) {
                return;
            }
            const enabled = toggle.checked;
            card.classList.toggle('is-enabled', enabled);

            const menuSelect = card.querySelector('.js-emp-menu-group');
            if (menuSelect) {
                menuSelect.disabled = !enabled;
            }

            card.querySelectorAll('.js-emp-sub-chip').forEach((chip) => {
                chip.classList.toggle('is-disabled', !enabled);
            });
            card.querySelectorAll('.js-emp-sub-toggle').forEach((subCb) => {
                subCb.disabled = !enabled;
                if (!enabled) {
                    subCb.checked = false;
                }
            });
        };

        const renderRoleSummary = () => {
            const grantedLabels = [];
            modCards.forEach((card) => {
                const toggle = card.querySelector('.js-emp-mod-toggle');
                if (toggle && toggle.checked) {
                    grantedLabels.push(card.getAttribute('data-module-label') || card.getAttribute('data-module-id') || '');
                }
            });
            if (roleSummaryEl) {
                roleSummaryEl.textContent = grantedLabels.length > 0
                    ? `Granted Modules (${grantedLabels.length}): ${grantedLabels.join(', ')}`
                    : 'No module permissions selected yet.';
            }
        };

        const setSelectedRoleCard = (roleCode) => {
            if (roleInput) {
                roleInput.value = roleCode;
            }
            roleCards.forEach((card) => {
                card.classList.toggle('is-selected', card.getAttribute('data-role-code') === roleCode);
            });
        };

        const applyRolePreset = (roleCode) => {
            const preset = rolePresets && rolePresets[roleCode];
            if (!preset) {
                setSelectedRoleCard('custom');
                renderRoleSummary();
                return;
            }
            isApplyingPreset = true;
            try {
                const modSet = new Set(Array.isArray(preset.modules) ? preset.modules : []);
                const subSet = new Set(Array.isArray(preset.subpermissions) ? preset.subpermissions : []);
                const menuGroups = preset.menu_groups || {};

                modCards.forEach((card) => {
                    const modId = card.getAttribute('data-module-id') || '';
                    const toggle = card.querySelector('.js-emp-mod-toggle');
                    const menuSelect = card.querySelector('.js-emp-menu-group');
                    const shouldGrant = modSet.has(modId);

                    if (toggle) {
                        toggle.checked = shouldGrant;
                    }
                    syncModuleCard(card);

                    if (shouldGrant) {
                        if (menuSelect && menuGroups[modId]) {
                            menuSelect.value = menuGroups[modId];
                        }
                        card.querySelectorAll('.js-emp-sub-toggle').forEach((subCb) => {
                            subCb.checked = subSet.has(subCb.value);
                        });
                    }
                });

                setSelectedRoleCard(roleCode);
                renderRoleSummary();
            } finally {
                isApplyingPreset = false;
            }
        };

        roleCards.forEach((card) => {
            card.addEventListener('click', () => {
                const roleCode = card.getAttribute('data-role-code') || 'custom';
                if (roleCode === 'custom') {
                    setSelectedRoleCard('custom');
                    renderRoleSummary();
                    showTab('#tab-emp-permissions');
                } else {
                    applyRolePreset(roleCode);
                }
            });
        });

        const customTabTrigger = document.getElementById('aza-emp-open-custom-tab');
        if (customTabTrigger) {
            customTabTrigger.addEventListener('click', (event) => {
                event.preventDefault();
                showTab('#tab-emp-permissions');
            });
        }

        modCards.forEach((card) => {
            syncModuleCard(card);
            card.addEventListener('change', (event) => {
                const target = event.target;
                if (target && target.classList && target.classList.contains('js-emp-mod-toggle')) {
                    syncModuleCard(card);
                }
                if (!isApplyingPreset) {
                    setSelectedRoleCard('custom');
                    renderRoleSummary();
                }
            });
        });

        const permsAllBtn = document.getElementById('aza-emp-perms-all');
        if (permsAllBtn) {
            permsAllBtn.addEventListener('click', () => {
                modCards.forEach((card) => {
                    const toggle = card.querySelector('.js-emp-mod-toggle');
                    if (toggle) {
                        toggle.checked = true;
                    }
                    syncModuleCard(card);
                    card.querySelectorAll('.js-emp-sub-toggle').forEach((subCb) => {
                        subCb.checked = true;
                    });
                });
                setSelectedRoleCard('custom');
                renderRoleSummary();
            });
        }

        const permsNoneBtn = document.getElementById('aza-emp-perms-none');
        if (permsNoneBtn) {
            permsNoneBtn.addEventListener('click', () => {
                modCards.forEach((card) => {
                    const toggle = card.querySelector('.js-emp-mod-toggle');
                    if (toggle) {
                        toggle.checked = false;
                    }
                    syncModuleCard(card);
                });
                setSelectedRoleCard('custom');
                renderRoleSummary();
            });
        }

        if (isNew && initialRole && rolePresets[initialRole]) {
            applyRolePreset(initialRole);
        } else {
            renderRoleSummary();
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearFormError();

            if (!firstEl || !firstEl.value.trim()) {
                showFormError('First Name is required.');
                if (firstEl) {
                    firstEl.focus();
                }
                return;
            }
            if (!lastEl || !lastEl.value.trim()) {
                showFormError('Last Name is required.');
                if (lastEl) {
                    lastEl.focus();
                }
                return;
            }

            const emailEl = document.getElementById('aza-emp-email');
            if (emailEl && emailEl.value.trim() !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value.trim())) {
                showTab('#tab-emp-onboarding');
                showFormError('Please enter a valid work email address.');
                emailEl.focus();
                return;
            }

            if (isLoginEnabled()) {
                const uname = usernameEl ? usernameEl.value.trim() : '';
                if (uname.length < 5) {
                    showTab('#tab-emp-onboarding');
                    showFormError('Username must be at least 5 characters long.');
                    if (usernameEl) {
                        usernameEl.focus();
                    }
                    return;
                }
                const p1 = pwdEl ? pwdEl.value : '';
                const p2 = repPwdEl ? repPwdEl.value : '';
                if (isNew && p1 === '') {
                    showTab('#tab-emp-onboarding');
                    showFormError('Password is required for a new login account.');
                    if (pwdEl) {
                        pwdEl.focus();
                    }
                    return;
                }
                if (p1 !== '' && p1.length < 8) {
                    showTab('#tab-emp-onboarding');
                    showFormError('Password must be at least 8 characters.');
                    if (pwdEl) {
                        pwdEl.focus();
                    }
                    return;
                }
                if (p1 !== '' && p1 !== p2) {
                    showTab('#tab-emp-onboarding');
                    showFormError('Passwords do not match.');
                    if (repPwdEl) {
                        repPwdEl.focus();
                    }
                    return;
                }

                const anyMod = modCards.some((card) => {
                    const toggle = card.querySelector('.js-emp-mod-toggle');
                    return toggle && toggle.checked;
                });
                if (!anyMod) {
                    showTab('#tab-emp-permissions');
                    showFormError('Select at least one Role or Module Permission.');
                    return;
                }
            }

            const formData = new FormData(form);
            if (saveBtn) {
                saveBtn.disabled = true;
            }

            window.fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then((res) => res.json())
                .then((data) => {
                    if (data && data.success) {
                        showToast(data.message || 'Employee saved.', 'success');
                        const nextUrl = data.redirect || '';
                        window.setTimeout(() => {
                            if (nextUrl) {
                                window.location.href = nextUrl;
                            } else {
                                window.location.reload();
                            }
                        }, 300);
                    } else {
                        if (saveBtn) {
                            saveBtn.disabled = false;
                        }
                        showFormError((data && data.message) || 'Could not save employee record.');
                    }
                })
                .catch(() => {
                    if (saveBtn) {
                        saveBtn.disabled = false;
                    }
                    showFormError('Request failed while saving employee. Please try again.');
                });
        });
    };

    const init = () => {
        initCustomerWorkspace();
        initCustomerForm();
        initSmsComposer();
        initEmployeeForm();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
