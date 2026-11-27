<?php
/** @var array $config */
?>

<script type="text/javascript">
    // Live clock
    const clock_tick = function clock_tick() {
        setInterval('update_clock();', 1000);
    }

    // Start the clock immediately
    clock_tick();

    const update_clock = function update_clock() {
        document.getElementById('liveclock').innerHTML = moment().format("<?= dateformat_momentjs($config['dateformat'] . ' ' . $config['timeformat']) ?>");
    }

    const notify = $.notify;

    $.notify = function(content, options) {
        const message = typeof content === "object" ? content.message : content;
        const sanitizedMessage = DOMPurify.sanitize(message, { ALLOWED_TAGS: [], ALLOWED_ATTR: [] });
        return notify(sanitizedMessage, options);
    };

    $.notifyDefaults({
        placement: {
            align: "<?= esc($config['notify_horizontal_position'], 'js') ?>",
            from: "<?= esc($config['notify_vertical_position'], 'js') ?>"
        }
    });

    const csrf_token = function() {
        return "<?= esc(csrf_hash(), 'js') ?>";
    };

    const csrf_form_base = function() {
        return {
            <?= esc(config('Security')->tokenName, 'js') ?>: function() {
                return csrf_token()
            }
        }
    };

    const setup_csrf_token = function() {
        $('input[name="<?= esc(config('Security')->tokenName, 'js') ?>"]').val(csrf_token());
    };

    const ajax = $.ajax;

    $.ajax = function() {
        let args = arguments[0];
        if (args['type'] && args['type'].toLowerCase() == 'post' && csrf_token()) {
            if (typeof args['data'] === 'string') {
                args['data'] += '&' + $.param(csrf_form_base());
            } else {
                args['data'] = $.extend(args['data'], csrf_form_base());
            }
        }

        return ajax.apply(this, arguments);
    };

    $(document).ajaxComplete(setup_csrf_token);
    $(document).ajaxError(function(event, jqXHR, settings) {
        if (jqXHR.status === 401) {
            window.location.href = '<?= site_url('login') ?>';
        }
    });
    $(document).ready(function() {
        const prepareMobileRegisterCards = function() {
            const registerTable = document.querySelector('#register');
            const tableHeaders = registerTable ? Array.from(registerTable.querySelectorAll('thead th')) : [];
            const cartRows = registerTable ? registerTable.querySelectorAll('tbody tr') : [];

            cartRows.forEach(function(row) {
                const cells = Array.from(row.children).filter(function(cell) {
                    return cell.tagName === 'TD';
                });

                if (cells.some(function(cell) { return cell.colSpan > 1; })) {
                    row.classList.add('mobile-cart-detail-row');
                    return;
                }

                row.classList.remove('mobile-cart-detail-row');
                cells.forEach(function(cell, index) {
                    const label = tableHeaders[index] && tableHeaders[index].textContent.trim();
                    if (label) {
                        cell.dataset.mobileLabel = label;
                    }
                });
            });
        };

        prepareMobileRegisterCards();

        const registerTable = document.querySelector('#register');
        const cartContents = registerTable && registerTable.querySelector('tbody');
        if (cartContents) {
            new MutationObserver(prepareMobileRegisterCards).observe(cartContents, { childList: true });
        }

        $("#logout").click(function(event) {
            event.preventDefault();
            $.ajax({
                url: "<?= site_url('home/logout'); ?>",
                data: {
                    "<?= esc(config('Security')->tokenName, 'js'); ?>": csrf_token()
                },
                success: function() {
                    window.location.href = '<?= site_url(); ?>';
                },
                method: "POST"
            });
        });

        // Mobile drawer handlers
        const $drawer = $("#ospos-sidebar-collapse");
        const $backdrop = $("#ospos-drawer-backdrop");
        const $hamburger = $("#mobile-hamburger-btn");
        const desktopBreakpoint = 992;
        const focusableSelector = 'a[href], button:not([disabled]), summary, input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        const getDrawerFocusableElements = function() {
            return $drawer.find(focusableSelector).filter(function() {
                return $(this).is(":visible");
            });
        };

        if ($(window).width() >= desktopBreakpoint) {
            $drawer.removeAttr("aria-hidden");
        }

        function openDrawer() {
            $("body").addClass("drawer-open");
            $drawer.addClass("drawer-open").attr("aria-hidden", "false");
            $hamburger.addClass("is-active").attr({"aria-expanded": "true", "aria-label": "Close navigation menu"});
            const $closeBtn = $drawer.find(".drawer-close-btn");
            if ($closeBtn.length && $closeBtn.is(":visible")) {
                $closeBtn.trigger("focus");
            } else {
                const $focusables = getDrawerFocusableElements();
                if ($focusables.length) {
                    $focusables.first().trigger("focus");
                }
            }
        }

        function closeDrawer(restoreFocus) {
            const wasOpen = $drawer.hasClass("drawer-open");
            $("body").removeClass("drawer-open");
            $drawer.removeClass("drawer-open");
            $hamburger.removeClass("is-active").attr({"aria-expanded": "false", "aria-label": "Open navigation menu"});
            if ($(window).width() >= desktopBreakpoint) {
                $drawer.removeAttr("aria-hidden");
            } else {
                $drawer.attr("aria-hidden", "true");
            }
            if (restoreFocus && wasOpen && $(window).width() < desktopBreakpoint) {
                $hamburger.trigger("focus");
            }
        }

        $hamburger.on("click", function(e) {
            e.preventDefault();
            e.stopPropagation();
            if ($drawer.hasClass("drawer-open")) {
                closeDrawer(true);
            } else {
                openDrawer();
            }
        });

        $backdrop.add(".drawer-close-btn").on("click", function(e) {
            e.preventDefault();
            closeDrawer(true);
        });

        $(document).on("keydown", function(e) {
            if (!$drawer.hasClass("drawer-open")) {
                return;
            }

            if (e.key === "Escape") {
                e.preventDefault();
                closeDrawer(true);
                return;
            }

            if (e.key === "Tab") {
                const $focusables = getDrawerFocusableElements();
                if (!$focusables.length) {
                    return;
                }
                const firstEl = $focusables.first()[0];
                const lastEl = $focusables.last()[0];
                const activeEl = document.activeElement;
                const insideDrawer = $drawer[0].contains(activeEl);

                if (e.shiftKey) {
                    if (!insideDrawer || activeEl === firstEl) {
                        e.preventDefault();
                        lastEl.focus();
                    }
                } else {
                    if (!insideDrawer || activeEl === lastEl) {
                        e.preventDefault();
                        firstEl.focus();
                    }
                }
            }
        });

        $(window).on("resize", function() {
            if ($(window).width() >= desktopBreakpoint) {
                closeDrawer(false);
                $drawer.removeAttr("aria-hidden");
            } else if (!$drawer.hasClass("drawer-open")) {
                $drawer.attr("aria-hidden", "true");
            }
        });

        $drawer.on("click", ".ospos-sidebar-nav a", function(e) {
            if (e.isDefaultPrevented() || e.button > 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
                || (this.target && this.target !== "_self") || this.hasAttribute("download")) {
                return;
            }

            const currentPage = new URL(window.location.href);
            const destination = new URL(this.href);
            const normalizePath = (pathname) => pathname.replace(/\/+$/, "");
            if (destination.origin === currentPage.origin
                && normalizePath(destination.pathname) === normalizePath(currentPage.pathname)
                && destination.search === currentPage.search
                && destination.hash === currentPage.hash) {
                e.preventDefault();
            }

            if ($(window).width() < desktopBreakpoint) {
                closeDrawer(e.isDefaultPrevented());
            }
        });

        // Sync compact mobile header title with active navigation item
        const syncMobileHeaderTitle = function() {
            const $brand = $("#ospos-mobile-page-title");
            if (!$brand.length) {
                return;
            }
            const defaultTitle = $brand.data("defaultTitle") || $brand.text().trim();
            $brand.data("defaultTitle", defaultTitle);

            if ($(window).width() < desktopBreakpoint) {
                const $activeLink = $drawer.find('.ospos-sidebar-nav a[aria-current="page"]').last();
                const pageTitle = $activeLink.length ? $activeLink.text().trim() : "";
                $brand.text(pageTitle || defaultTitle);
            } else {
                $brand.text(defaultTitle);
            }
        };
        syncMobileHeaderTitle();
        $(window).on("resize", syncMobileHeaderTitle);

        // Collapsible secondary filters on phone widths (< 768px) with active count badge
        const initMobileToolbarFilters = function() {
            const $toolbar = $("#toolbar");
            const $formInline = $toolbar.find("> .form-inline, > div.form-inline").first();
            if (!$toolbar.length || !$formInline.length || $toolbar.find(".mobile-filter-toggle-btn").length) {
                return;
            }
            const $filterInputs = $formInline.find("select, input[type='text'], input[type='date'], #daterangepicker");
            if (!$filterInputs.length) {
                return;
            }

            const $toggleBtn = $('<button type="button" class="btn btn-default btn-sm mobile-filter-toggle-btn visible-xs-inline-flex" aria-expanded="false"><span class="glyphicon glyphicon-filter" aria-hidden="true"></span><span>Filters</span><span class="filter-count-badge" style="display:none;">0</span></button>');
            $toolbar.prepend($toggleBtn);

            const updateFilterBadge = function() {
                let activeCount = 0;
                $formInline.find("select").each(function() {
                    const val = $(this).val();
                    if (Array.isArray(val)) {
                        activeCount += val.filter(Boolean).length;
                    } else if (val && val !== "all" && val !== "") {
                        activeCount += 1;
                    }
                });
                const $badge = $toggleBtn.find(".filter-count-badge");
                if (activeCount > 0) {
                    $badge.text(activeCount).show();
                } else {
                    $badge.hide();
                }
            };

            const applyFilterCollapseState = function() {
                if ($(window).width() < 768) {
                    if (!$toggleBtn.data("userToggled")) {
                        $toolbar.addClass("mobile-filters-collapsed");
                        $toggleBtn.attr("aria-expanded", "false");
                    }
                    $toggleBtn.show();
                } else {
                    $toolbar.removeClass("mobile-filters-collapsed");
                    $toggleBtn.hide();
                }
            };

            $toggleBtn.on("click", function() {
                $toggleBtn.data("userToggled", true);
                const collapsed = $toolbar.toggleClass("mobile-filters-collapsed").hasClass("mobile-filters-collapsed");
                $toggleBtn.attr("aria-expanded", collapsed ? "false" : "true");
            });

            $formInline.on("change hidden.bs.select apply.daterangepicker", "select, input", updateFilterBadge);
            updateFilterBadge();
            applyFilterCollapseState();
            $(window).on("resize", applyFilterCollapseState);
        };
        initMobileToolbarFilters();

        // Immediate Action Feedback Engine (Buttons, Forms, Tables, Exports, Navigation)
        const $navProgress = $("#ospos-nav-progress");
        const $loadingIndicator = $("#ospos-loading-indicator");
        const $srStatus = $("#ospos-sr-status");
        let navProgressTimer = null;

        const showLoadingIndicator = function() {
            // Disabled global center overlay to prevent duplicate loading indicators alongside local buttons, tables, and the top nav progress bar
        };

        const hideLoadingIndicator = function() {
            if ($loadingIndicator.length) {
                $loadingIndicator.removeClass("is-visible").attr("aria-hidden", "true");
            }
        };

        const announceStatus = function(message) {
            if ($srStatus.length && message) {
                $srStatus.text("");
                window.setTimeout(function() {
                    $srStatus.text(message);
                }, 20);
            }
        };

        const startNavProgress = function(label) {
            window.clearTimeout(navProgressTimer);
            $navProgress.removeClass("is-finishing").addClass("is-active");
            if (label) {
                announceStatus(label);
            }
            navProgressTimer = window.setTimeout(finishNavProgress, 12000);
        };

        const finishNavProgress = function() {
            window.clearTimeout(navProgressTimer);
            hideLoadingIndicator();
            if (!$navProgress.hasClass("is-active")) {
                return;
            }
            $navProgress.addClass("is-finishing");
            window.setTimeout(function() {
                $navProgress.removeClass("is-active is-finishing");
            }, 180);
        };

        const getPendingLabel = function($btn) {
            const explicit = $btn.attr("data-pending-label");
            if (explicit) {
                return explicit;
            }
            const text = ($btn.is("input") ? $btn.val() : $btn.text()).trim().toLowerCase();
            if (text.includes("post")) return "Posting…";
            if (text.includes("approv")) return "Approving…";
            if (text.includes("record") || text.includes("pay")) return "Recording…";
            if (text.includes("export")) return "Preparing export…";
            if (text.includes("import")) return "Importing…";
            if (text.includes("delet") || text.includes("void")) return "Deleting…";
            if (text.includes("transfer")) return "Transferring…";
            if (text.includes("lock")) return "Locking…";
            return "Saving…";
        };

        const setButtonPending = function(btn, customLabel) {
            const $btn = $(btn);
            if (!$btn.length || $btn.data("osposPending")) {
                return false;
            }
            const rect = $btn[0].getBoundingClientRect();
            if (rect.width > 0) {
                $btn.data("osposOrigMinWidth", $btn[0].style.minWidth || "");
                $btn[0].style.minWidth = Math.ceil(rect.width) + "px";
            }
            const label = customLabel || getPendingLabel($btn);
            $btn.data("osposPending", true);
            $btn.attr("aria-busy", "true");
            $btn.addClass("is-pending");

            if ($btn.is("input")) {
                $btn.data("osposOrigVal", $btn.val());
                $btn.val(label);
            } else {
                $btn.data("osposOrigHtml", $btn.html());
                $btn.html('<span class="ospos-btn-spinner" aria-hidden="true"></span><span>' + label + "</span>");
            }
            announceStatus(label);
            return true;
        };

        const clearButtonPending = function(btn) {
            const $btn = $(btn);
            if (!$btn.length || !$btn.data("osposPending")) {
                return;
            }
            $btn.data("osposPending", false);
            $btn.removeAttr("aria-busy");
            $btn.removeClass("is-pending");
            if ($btn.is("input")) {
                $btn.val($btn.data("osposOrigVal") || "");
            } else if ($btn.data("osposOrigHtml") !== undefined) {
                $btn.html($btn.data("osposOrigHtml"));
            }
            $btn[0].style.minWidth = $btn.data("osposOrigMinWidth") || "";
        };

        window.osposFeedback = {
            setButtonPending: setButtonPending,
            clearButtonPending: clearButtonPending,
            startNavProgress: startNavProgress,
            finishNavProgress: finishNavProgress,
            announce: announceStatus
        };

        // 1. Track clicked submit button on forms and prevent duplicate submissions
        $(document).on("click", 'form button[type="submit"], form input[type="submit"], form button:not([type])', function() {
            const $form = $(this).closest("form");
            if ($form.length) {
                $form.data("osposSubmitter", this);
            }
        });

        document.addEventListener("submit", function(e) {
            const form = e.target;
            if (!form || form.tagName !== "FORM") {
                return;
            }
            const $form = $(form);
            if ($form.attr("data-local-feedback") === "true") {
                return;
            }
            if ($form.data("osposSubmitting")) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            }
            if (typeof form.checkValidity === "function" && !form.checkValidity()) {
                return;
            }
            if (typeof $form.valid === "function" && $form.data("validator") && !$form.valid()) {
                return;
            }
            const submitter = e.submitter || $form.data("osposSubmitter") || $form.find('button[type="submit"], input[type="submit"]').first()[0];
            $form.find(".ospos-inline-error").remove();
            if (submitter) {
                $form.data("osposSubmitting", true);
                setButtonPending(submitter);
                // Fallback reset for non-AJAX downloads/redirects that stay on page
                window.setTimeout(function() {
                    if ($form.data("osposSubmitting")) {
                        $form.data("osposSubmitting", false);
                        clearButtonPending(submitter);
                    }
                }, 15000);
            }
        }, true);

        // 2. Page navigation slim progress bar
        $(document).on("click", "a[href]", function(e) {
            const href = this.getAttribute("href") || "";
            if (e.isDefaultPrevented() || e.button > 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
                || href === "" || href.startsWith("#") || href.startsWith("javascript:")
                || (this.target && this.target !== "_self") || this.hasAttribute("download")
                || $(this).hasClass("modal-dlg") || $(this).attr("data-toggle")) {
                return;
            }
            startNavProgress();
        });

        $(window).on("pageshow", function() {
            finishNavProgress();
            $(".is-pending").each(function() {
                clearButtonPending(this);
            });
            $("form").data("osposSubmitting", false);
            $("tr.is-row-pending").removeClass("is-row-pending");
        });

        // 3. Table row actions & export feedback
        $(document).on("click", "table tbody tr a.btn, table tbody tr button", function() {
            if ($(this).hasClass("modal-dlg") || this.target === "_blank") {
                return;
            }
            $(this).closest("tr").addClass("is-row-pending");
        });

        $(document).on("click", ".fixed-table-toolbar .export a, [data-action='export']", function() {
            announceStatus("Preparing export…");
            showLoadingIndicator("Preparing export…");
            const $exportBtn = $(this).closest(".export").find("button.dropdown-toggle");
            if ($exportBtn.length) {
                setButtonPending($exportBtn, "Preparing export…");
            }
            window.setTimeout(function() {
                if ($exportBtn.length) {
                    clearButtonPending($exportBtn);
                }
                hideLoadingIndicator();
            }, 1800);
        });

        // Unify modal-dlg triggers and native fetch() calls with the circular loader
        $(document).on("click", "a.modal-dlg, button.modal-dlg", function() {
            showLoadingIndicator("Loading…");
        });

        if (typeof window.fetch === "function" && !window.__osposFetchWrapped) {
            window.__osposFetchWrapped = true;
            const nativeFetch = window.fetch.bind(window);
            window.fetch = function() {
                activeAjaxCount += 1;
                showLoadingIndicator("Loading…");
                return nativeFetch.apply(window, arguments).finally(function() {
                    activeAjaxCount = Math.max(0, activeAjaxCount - 1);
                    if (activeAjaxCount === 0) {
                        hideLoadingIndicator();
                    }
                });
            };
        }

        // 4. AJAX lifecycle: subtle table results indicator, clear pending states, handle uncertain network errors
        let activeAjaxCount = 0;
        $(document).on("ajaxSend", function() {
            activeAjaxCount += 1;
        });

        $(document).on("ajaxComplete", function() {
            activeAjaxCount = Math.max(0, activeAjaxCount - 1);
            if (activeAjaxCount === 0) {
                $("#table_holder, .fixed-table-container").removeClass("ospos-results-busy");
                finishNavProgress();
                $(".is-pending").each(function() {
                    clearButtonPending(this);
                });
                $("form").data("osposSubmitting", false);
                $("tr.is-row-pending").removeClass("is-row-pending");
            }
        });

        $(document).on("ajaxError", function(event, jqXHR, settings) {
            if (jqXHR && jqXHR.status === 0 && settings && settings.type && settings.type.toUpperCase() === "POST") {
                const $activeForm = $("form").filter(function() {
                    return $(this).data("osposSubmitting");
                }).first();
                const msg = "Connection interrupted. Please check the transaction status before submitting again.";
                announceStatus(msg);
                if ($activeForm.length && !$activeForm.find(".ospos-inline-error").length) {
                    $activeForm.prepend('<div class="alert alert-warning ospos-inline-error" role="alert">' + msg + "</div>");
                }
            }
        });
    });

    const submit = $.fn.submit;

    $.fn.submit = function() {
        setup_csrf_token();
        submit.apply(this, arguments);
    };
</script>
