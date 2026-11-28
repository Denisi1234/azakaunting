"use strict";

var arrowUpRightSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>';
var cubeSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>';

var azaMegaMenuHtml = '' +
    '<div class="aza-mega-dropdown">' +
        '<div class="row no-gutters">' +
            '<div class="col-lg-6 aza-mega-col-left">' +
                '<div class="aza-mega-heading">FOR YOUR BUSINESS</div>' +
                '<div class="row">' +
                    '<div class="col-md-6">' +
                        '<ul class="aza-solution-list">' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-invoicing-docs.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Invoicing</b><span class="aza-sol-desc">Create, send, and manage quotes, tax invoices, delivery notes, and credit notes.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-payroll-hr.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">HR &amp; Payroll</b><span class="aza-sol-desc">Manage employee records, payroll, salaries, deductions, and statutory reports.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-accounting.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Financial Reports</b><span class="aza-sol-desc">Generate real-time Trial Balance, Profit &amp; Loss, Balance Sheet, and GL journals.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-banking-expenses.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Cash Flow Management</b><span class="aza-sol-desc">Monitor daily drawer cashups, payment reconciliations, and bank statements.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-inventory-transfers.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Inventory Management</b><span class="aza-sol-desc">Track multi-store stock levels, inter-branch transfers, and landed costs.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-purchasing-bills.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Purchase Orders &amp; Bills</b><span class="aza-sol-desc">Manage vendor RFQs, purchase orders, GRNs, and 3-way bill matching.</span></span></a></li>' +
                        '</ul>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<ul class="aza-solution-list">' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-banking-expenses.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Expense Tracking</b><span class="aza-sol-desc">Track business expenses, categorize operational costs, and control spending.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-fixed-assets.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Fixed Assets Register</b><span class="aza-sol-desc">Track, manage, and depreciate company assets with automated GL journal entries.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-pos-sales.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Point Of Sale</b><span class="aza-sol-desc">Fast point-of-sale checkout with split tenders, suspended sales, and shift cashups.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-items-barcodes.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Items, Kits &amp; Barcodes</b><span class="aza-sol-desc">Manage products, bundled item kits, custom attributes, and barcode labels.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-projects-costing.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Projects &amp; Timesheets</b><span class="aza-sol-desc">Track project budgets, tasks, billable timesheets, and job profitability.</span></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-customers-loyalty.html"><span class="aza-sol-icon">' + arrowUpRightSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Customers &amp; Loyalty</b><span class="aza-sol-desc">Manage customer credit limits, loyalty rewards, gift cards, and discounts.</span></span></a></li>' +
                        '</ul>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="col-lg-6 aza-mega-col-right">' +
                '<div class="aza-mega-heading">FOR YOUR INDUSTRY</div>' +
                '<div class="row">' +
                    '<div class="col-md-6">' +
                        '<ul class="aza-solution-list">' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-projects-costing.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Construction</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-invoicing-docs.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Fleet and Logistic</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-pos-sales.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Supermarket</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-items-barcodes.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Manufacturing</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-payroll-hr.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Hr&amp;Payroll</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-items-barcodes.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Pharmacy</b></span></a></li>' +
                        '</ul>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<ul class="aza-solution-list">' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-pos-sales.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Laundry</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-purchasing-bills.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Hardware</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-items-barcodes.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Fashion</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-accounting.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">School</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-pos-sales.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Restaurant</b></span></a></li>' +
                            '<li class="aza-solution-item"><a class="aza-solution-link" href="feature-taxes-portals.html"><span class="aza-sol-icon">' + cubeSvg + '</span><span class="aza-sol-text"><b class="aza-sol-title">Tax &amp; Portals</b></span></a></li>' +
                        '</ul>' +
                    '</div>' +
                '</div>' +
                '<a href="feature-details.html" class="aza-mega-all-btn">' +
                    '<span>&rarr;</span> <span>See all industries</span>' +
                '</a>' +
            '</div>' +
        '</div>' +
    '</div>';

function initAzaMegaMenu() {
    var featureNavLi = $('.main-header .header-style3-bottom .navigation > li').filter(function () {
        var href = $(this).children('a').attr('href') || '';
        var text = $(this).children('a').text().toLowerCase();
        return href.indexOf('feature') !== -1 || text.indexOf('product') !== -1;
    }).first();

    if (featureNavLi.length) {
        featureNavLi.addClass('aza-has-mega dropdown');
        var linkA = featureNavLi.children('a');
        var linkSpan = linkA.find('span');
        if (linkSpan.length) {
            linkSpan.html('Products &amp; Solutions <i class="fa fa-angle-down aza-caret"></i>');
        } else {
            linkA.html('<span>Products &amp; Solutions <i class="fa fa-angle-down aza-caret"></i></span>');
        }
        if (!featureNavLi.children('.aza-mega-dropdown').length) {
            featureNavLi.append(azaMegaMenuHtml);
        }
    }

    var megaTimer = null;
    $('.main-menu .navigation > li.aza-has-mega').off('mouseenter mouseleave').on('mouseenter', function () {
        clearTimeout(megaTimer);
        $(this).addClass('mega-open');
    }).on('mouseleave', function () {
        var $el = $(this);
        megaTimer = setTimeout(function () {
            $el.removeClass('mega-open');
        }, 160);
    });
}

initAzaMegaMenu();

if ($('.main-header li.dropdown ul').length || $('.main-header li.dropdown .aza-mega-dropdown').length) {
    $('.main-header .navigation > li.dropdown').each(function () {
        if (!$(this).children('.dropdown-btn').length) {
            $(this).append('<div class="dropdown-btn"><span class="fa fa-angle-right"></span></div>');
        }
    });
}

function initMobileMenu() {
    if (!$('.mobile-menu').length) return;

    // Move mobile menu to body to avoid any header stacking context or overflow clipping
    if ($('.mobile-menu').parent().not('body').length) {
        $('body').append($('.mobile-menu'));
    }

    var mobileMenuContent = $('.main-header .nav-outer .main-menu').html() || '';
    if (mobileMenuContent) {
        $('.mobile-menu .menu-box .menu-outer').html(mobileMenuContent);
        // Add mobile action buttons (Log in & Get started) inside the drawer
        if (!$('.mobile-menu .mobile-menu-actions').length) {
            const mobileActionsHtml = '' +
                '<div class="mobile-menu-actions" style="padding: 16px 20px 24px; border-top: 1px solid #e2e8f0; margin-top: 12px;">' +
                    '<a href="http://localhost:8080/signup" class="btn-one style2" style="display: block; text-align: center; margin-bottom: 10px; width: 100%;">' +
                        '<span class="txt">Sign up</span>' +
                    '</a>' +
                    '<a href="http://localhost:8080/login" style="display: block; text-align: center; color: #1e3a5f; font-weight: 600; font-size: 14px; padding: 6px;">' +
                        'Sign in &rarr;' +
                    '</a>' +
                '</div>';
            if ($('.mobile-menu .menu-box a[href*="localhost:8080/login"]').length === 0) {
                $('.mobile-menu .menu-box').append(mobileActionsHtml);
            }
        }
    }

    // Delegated click handler for opening mobile menu
    $(document).off('click', '.mobile-nav-toggler').on('click', '.mobile-nav-toggler', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $('body').addClass('mobile-menu-visible');
    });

    // Delegated click handler for closing mobile menu
    $(document).off('click', '.mobile-menu .menu-backdrop, .mobile-menu .close-btn').on('click', '.mobile-menu .menu-backdrop, .mobile-menu .close-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $('body').removeClass('mobile-menu-visible');
    });

    // Delegated toggle for mobile dropdown chevrons
    $(document).off('click', '.mobile-menu li.dropdown .dropdown-btn').on('click', '.mobile-menu li.dropdown .dropdown-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).toggleClass('open');
        $(this).siblings('ul, .megamenu, .aza-mega-dropdown').slideToggle(200);
    });

    // Allow clicking the text of Products & Solutions on mobile to toggle the dropdown
    $(document).off('click', '.mobile-menu li.aza-has-mega > a').on('click', '.mobile-menu li.aza-has-mega > a', function (e) {
        var $dropdown = $(this).siblings('.aza-mega-dropdown');
        if ($dropdown.length) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this).siblings('.dropdown-btn');
            $btn.toggleClass('open');
            $dropdown.slideToggle(200);
        }
    });
}

initMobileMenu();

if ($('.scroll-to-target').length) {
    $(".scroll-to-target").on('click', function () {
        var target = $(this).attr('data-target');
        if ($(target).length) {
            window.scrollTo(0, $(target).offset().top);
        }
    });
}

function syncNavHighlight() {
    var path = window.location.pathname.split('/').pop() || 'index.html';
    if (path === '' || path === 'index.html') {
        var navItems = $('.main-header .header-style3-bottom .navigation > li');
        if (window.location.hash === '#pricing') {
            navItems.removeClass('current');
            navItems.find('a[href*="#pricing"]').parent('li').addClass('current');
        } else {
            navItems.removeClass('current');
            navItems.first().addClass('current');
        }
    }
}

syncNavHighlight();
$(window).on('hashchange', syncNavHighlight);

function tabBox() {
    if ($('.tabs-box').length) {
        $('.tabs-box .tab-buttons .tab-btn').on('click', function (e) {
            e.preventDefault();
            var target = $($(this).attr('data-tab'));

            if ($(target).is(':visible')) {
                return false;
            } else {
                target.parents('.tabs-box').find('.tab-buttons').find('.tab-btn').removeClass('active-btn');
                $(this).addClass('active-btn');
                target.parents('.tabs-box').find('.tabs-content').find('.tab').hide().removeClass('active-tab');
                $(target).show().addClass('active-tab');
            }
        });
    }
}

if ($('.accordion-box').length) {
    $(".accordion-box").on('click', '.acc-btn', function () {
        var outerBox = $(this).parents('.accordion-box');
        var target = $(this).parents('.accordion');

        if ($(this).hasClass('active') !== true) {
            $(outerBox).find('.accordion .acc-btn').removeClass('active');
        }

        if ($(this).next('.acc-content').is(':visible')) {
            return false;
        } else {
            $(this).addClass('active');
            $(outerBox).children('.accordion').removeClass('active-block');
            $(outerBox).find('.accordion').children('.acc-content').hide();
            target.addClass('active-block');
            $(this).next('.acc-content').show();
        }
    });
}

if ($('#search-popup').length) {
    $('.search-toggler').on('click', function () {
        $('#search-popup').addClass('popup-visible');
    });
    $(document).keydown(function (e) {
        if (e.keyCode === 27) {
            $('#search-popup').removeClass('popup-visible');
        }
    });
    $('.close-search, .search-popup .overlay-layer').on('click', function () {
        $('#search-popup').removeClass('popup-visible');
    });
}

if ($.fn.niceSelect) {
    $('select:not(.ignore)').niceSelect();
}

$(function () {
    tabBox();
    syncNavHighlight();
});
