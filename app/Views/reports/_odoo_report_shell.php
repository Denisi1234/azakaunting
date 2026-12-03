<?= view('inventory/_odoo_shell') ?>
<style>
.o-rep-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.o-rep-card {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.o-rep-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 12px 16px;
    border-bottom: 1px solid #f1f3f5;
    background: #ffffff;
}
.o-rep-card-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: #017E84;
    display: flex;
    align-items: center;
    gap: 8px;
}
.o-rep-list {
    display: flex;
    flex-direction: column;
}
.o-rep-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 16px;
    border-top: 1px solid #f1f3f5;
    color: #212529 !important;
    text-decoration: none !important;
    font-size: 13.5px;
    min-height: 42px;
    transition: background 0.12s ease;
}
.o-rep-item:first-child {
    border-top: 0;
}
.o-rep-item:hover {
    background: #f8f9fa;
    color: #017E84 !important;
}
.o-rep-item-badge {
    font-size: 11px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 50rem;
    background: #e6f2f3;
    color: #017E84;
    white-space: nowrap;
}
.o-rep-sheet {
    max-width: 1140px;
    margin: 0 auto;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 20px 24px;
}
.o-rep-sheet-wide {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 16px 20px;
}
.o-rep-sheet .form-horizontal .control-label.col-xs-2 {
    width: 200px;
    text-align: left;
    color: #374151 !important;
    font-weight: 600;
}
.o-rep-sheet .form-horizontal .col-xs-3 {
    width: min(100%, 360px);
}
.o-rep-sheet #generate_report {
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.14), rgba(255, 255, 255, 0)) #714B67 !important;
    border-color: #714B67 !important;
    color: #ffffff !important;
    border-radius: 6px !important;
    padding: 6px 16px !important;
    font-weight: 500;
    min-height: 34px;
}
.o-rep-sheet #generate_report:hover {
    background: #52374b !important;
}
.o-rep-sheet-wide #page_title,
.o-rep-sheet-wide #page_subtitle {
    margin: 0 0 4px;
    text-align: left;
}
.o-rep-sheet-wide #page_title {
    font-size: 18px;
    font-weight: 600;
    color: #212529;
}
.o-rep-sheet-wide #page_subtitle {
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 14px;
}
.o-rep-sheet-wide #report_summary,
.o-rep-sheet-wide #chart_report_summary {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #dee2e6;
}
.o-rep-sheet-wide .summary_row {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    color: #212529;
}
@media (max-width: 900px) {
    .o-rep-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 767px) {
    .o-rep-card {
        border-radius: 0;
        border-left: 0;
        border-right: 0;
    }
    .o-rep-grid {
        gap: 10px;
        margin: -10px -12px 0;
    }
    .o-rep-sheet,
    .o-rep-sheet-wide {
        padding: 14px 12px;
        border-radius: 0;
        border-left: 0;
        border-right: 0;
    }
    .o-rep-sheet .form-horizontal [class*="col-xs-"] {
        width: 100%;
        float: none;
        padding-left: 0;
        padding-right: 0;
        margin-bottom: 6px;
        text-align: left;
    }
    .o-rep-sheet-wide #toolbar .pull-left {
        float: none !important;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .o-rep-sheet-wide #table_holder {
        overflow-x: auto;
        max-width: 100%;
    }
    .o-rep-sheet #generate_report {
        width: 100%;
        margin-top: 6px;
    }
}
</style>
