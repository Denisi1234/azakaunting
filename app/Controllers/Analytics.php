<?php

namespace App\Controllers;

use App\Models\Stock_location;
use Config\Database;

class Analytics extends Secure_Controller
{
    private Stock_location $stockLocation;

    public function __construct()
    {
        parent::__construct('reports');
        $this->stockLocation = model(Stock_location::class);
    }

    public function getIndex(): string
    {
        return $this->getBusiness();
    }

    public function getBusiness(): string
    {
        $db         = Database::connect();
        $year       = (int) ($this->request->getGet('year') ?: date('Y'));
        $locationId = (int) ($this->request->getGet('location_id') ?: 0);
        $compare    = (string) ($this->request->getGet('compare') ?: 'no') === 'yes';
        $locations  = $this->stockLocation->get_allowed_locations('sales');

        $current  = $this->computeBusinessMetrics($db, $year, $locationId);
        $previous = $compare ? $this->computeBusinessMetrics($db, $year - 1, $locationId) : null;

        return view('analytics/index', [
            'active_view' => 'business',
            'year'        => $year,
            'location_id' => $locationId,
            'compare'     => $compare,
            'locations'   => $locations,
            'current'     => $current,
            'previous'    => $previous,
        ]);
    }

    public function getProjects(): string
    {
        $db       = Database::connect();
        $projects = [];
        $totals   = ['count' => 0, 'active' => 0, 'budget' => 0.0, 'spend' => 0.0];

        if ($db->tableExists('projects')) {
            $projects = $db->table('projects AS p')
                ->select('p.*, CONCAT(e.first_name, " ", e.last_name) AS manager_name')
                ->join('people AS e', 'e.person_id = p.employee_id', 'left')
                ->where('p.deleted', 0)
                ->orderBy('p.project_id', 'DESC')
                ->get()
                ->getResultArray();

            $laborByProj = [];
            if ($db->tableExists('project_timesheets')) {
                $rows = $db->table('project_timesheets')
                    ->select('project_id, SUM(hours * hourly_rate) AS labor_cost, SUM(hours) AS total_hours', false)
                    ->groupBy('project_id')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $r) {
                    $laborByProj[(int) $r['project_id']] = [
                        'cost'  => (float) ($r['labor_cost'] ?? 0),
                        'hours' => (float) ($r['total_hours'] ?? 0),
                    ];
                }
            }

            $expByProj = [];
            if ($db->tableExists('expenses') && $db->fieldExists('project_id', 'expenses')) {
                $rows = $db->table('expenses')
                    ->select('project_id, SUM(amount) AS exp_total', false)
                    ->where('deleted', 0)
                    ->where('project_id !=', null)
                    ->groupBy('project_id')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $r) {
                    $expByProj[(int) $r['project_id']] = (float) ($r['exp_total'] ?? 0);
                }
            }

            foreach ($projects as &$proj) {
                $pid                  = (int) $proj['project_id'];
                $budget               = (float) ($proj['budget_amount'] ?? 0);
                $labor                = $laborByProj[$pid]['cost'] ?? 0.0;
                $exp                  = $expByProj[$pid] ?? 0.0;
                $spend                = $labor + $exp;
                $proj['hours_logged'] = $laborByProj[$pid]['hours'] ?? 0.0;
                $proj['actual_spend'] = $spend;
                $proj['margin']       = $budget - $spend;
                $proj['burn_rate']    = $budget > 0 ? round(($spend / $budget) * 100, 1) : 0.0;

                $totals['count']++;
                if (($proj['status'] ?? '') === 'active') {
                    $totals['active']++;
                }
                $totals['budget'] += $budget;
                $totals['spend']  += $spend;
            }
            unset($proj);
        }

        return view('analytics/index', [
            'active_view' => 'projects',
            'projects'    => $projects,
            'totals'      => $totals,
        ]);
    }

    public function getHr(): string
    {
        $db        = Database::connect();
        $employees = $db->table('employees AS e')
            ->select('e.person_id, e.username, p.first_name, p.last_name, p.email, p.phone_number')
            ->join('people AS p', 'p.person_id = e.person_id', 'inner')
            ->where('e.deleted', 0)
            ->orderBy('p.first_name', 'ASC')
            ->get()
            ->getResultArray();

        $payrollRuns   = [];
        $totalGross    = 0.0;
        $totalNet      = 0.0;
        if ($db->tableExists('payroll_runs')) {
            $payrollRuns = $db->table('payroll_runs')
                ->orderBy('payroll_run_id', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray();
            foreach ($payrollRuns as $run) {
                $totalGross += (float) ($run['total_gross'] ?? 0);
                $totalNet   += (float) ($run['total_net'] ?? 0);
            }
        }

        return view('analytics/index', [
            'active_view'  => 'hr',
            'employees'    => $employees,
            'payrollRuns'  => $payrollRuns,
            'totalGross'   => $totalGross,
            'totalNet'     => $totalNet,
        ]);
    }

    public function getProgress(): string
    {
        $db = Database::connect();

        $openPOs = [];
        if ($db->tableExists('purchase_orders')) {
            $poSelect = 'po.purchase_order_id, po.order_number, po.order_date, po.status, s.company_name AS supplier_name';
            if ($db->fieldExists('total_amount', 'purchase_orders')) {
                $poSelect .= ', po.total_amount';
            }
            $openPOs = $db->table('purchase_orders AS po')
                ->select($poSelect)
                ->join('suppliers AS s', 's.person_id = po.supplier_id', 'left')
                ->whereNotIn('po.status', ['received', 'fully_received', 'cancelled', 'rejected'])
                ->orderBy('po.purchase_order_id', 'DESC')
                ->limit(30)
                ->get()
                ->getResultArray();
        }

        $lowStock = $db->table('items AS i')
            ->select('i.item_id, i.name, i.item_number, i.reorder_level, SUM(iq.quantity) AS current_qty', false)
            ->join('item_quantities AS iq', 'iq.item_id = i.item_id', 'left')
            ->where('i.deleted', 0)
            ->groupBy('i.item_id')
            ->having('current_qty <= i.reorder_level')
            ->orderBy('current_qty', 'ASC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $activeProjects = [];
        if ($db->tableExists('projects')) {
            $activeProjects = $db->table('projects')
                ->where('deleted', 0)
                ->where('status', 'active')
                ->orderBy('end_date', 'ASC')
                ->limit(20)
                ->get()
                ->getResultArray();
        }

        return view('analytics/index', [
            'active_view'    => 'progress',
            'openPOs'        => $openPOs,
            'lowStock'       => $lowStock,
            'activeProjects' => $activeProjects,
        ]);
    }

    private function computeBusinessMetrics($db, int $year, int $locationId): array
    {
        $start = sprintf('%04d-01-01 00:00:00', $year);
        $end   = sprintf('%04d-12-31 23:59:59', $year);

        $salesItemsTable = $db->prefixTable('sales_items');
        $salesTable      = $db->prefixTable('sales');
        $paymentsTable   = $db->prefixTable('sales_payments');

        // Revenue & COGS from sales_items
        $revBuilder = $db->table('sales_items')
            ->select("SUM({$salesItemsTable}.item_unit_price * {$salesItemsTable}.quantity_purchased) AS revenue, SUM({$salesItemsTable}.item_cost_price * {$salesItemsTable}.quantity_purchased) AS cogs", false)
            ->join('sales', 'sales.sale_id = sales_items.sale_id')
            ->where('sales.sale_time >=', $start)
            ->where('sales.sale_time <=', $end)
            ->where('sales.sale_status', 0);
        if ($locationId > 0) {
            $revBuilder->where('sales_items.item_location', $locationId);
        }
        $revRow  = $revBuilder->get()->getRowArray();
        $revenue = (float) ($revRow['revenue'] ?? 0);
        $cogs    = (float) ($revRow['cogs'] ?? 0);

        // Cash In (Payments)
        $payRow = $db->table('sales_payments')
            ->select("SUM({$paymentsTable}.payment_amount - {$paymentsTable}.cash_refund) AS cash_in", false)
            ->join('sales', 'sales.sale_id = sales_payments.sale_id')
            ->where('sales.sale_time >=', $start)
            ->where('sales.sale_time <=', $end)
            ->where('sales.sale_status', 0)
            ->get()
            ->getRowArray();
        $cashIn     = max(0.0, (float) ($payRow['cash_in'] ?? 0));
        $unpaidInv  = max(0.0, $revenue - $cashIn);

        // Expenditures
        $expRow = $db->table('expenses')
            ->select('SUM(amount) AS total_exp', false)
            ->where('deleted', 0)
            ->where('date >=', $start)
            ->where('date <=', $end)
            ->get()
            ->getRowArray();
        $expenditures = (float) ($expRow['total_exp'] ?? 0);

        // Bills / Receivings
        $recItemsTable = $db->prefixTable('receivings_items');
        $billRow       = $db->table('receivings_items')
            ->select("SUM({$recItemsTable}.item_unit_price * {$recItemsTable}.quantity_purchased) AS total_bills", false)
            ->join('receivings', 'receivings.receiving_id = receivings_items.receiving_id')
            ->where('receivings.receiving_time >=', $start)
            ->where('receivings.receiving_time <=', $end)
            ->get()
            ->getRowArray();
        $bills = max(0.0, (float) ($billRow['total_bills'] ?? 0));

        // Monthly Cash In vs Out
        $monthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = ['month' => date('M', mktime(0, 0, 0, $m, 1)), 'in' => 0.0, 'out' => 0.0];
        }

        $monthlyIn = $db->table('sales_payments')
            ->select("MONTH({$salesTable}.sale_time) AS m, SUM({$paymentsTable}.payment_amount - {$paymentsTable}.cash_refund) AS total", false)
            ->join('sales', 'sales.sale_id = sales_payments.sale_id')
            ->where('sales.sale_time >=', $start)
            ->where('sales.sale_time <=', $end)
            ->where('sales.sale_status', 0)
            ->groupBy("MONTH({$salesTable}.sale_time)")
            ->get()
            ->getResultArray();
        foreach ($monthlyIn as $mi) {
            $m = (int) ($mi['m'] ?? 0);
            if (isset($monthly[$m])) {
                $monthly[$m]['in'] = max(0.0, (float) ($mi['total'] ?? 0));
            }
        }

        $monthlyOut = $db->table('expenses')
            ->select('MONTH(date) AS m, SUM(amount) AS total', false)
            ->where('deleted', 0)
            ->where('date >=', $start)
            ->where('date <=', $end)
            ->groupBy('MONTH(date)')
            ->get()
            ->getResultArray();
        foreach ($monthlyOut as $mo) {
            $m = (int) ($mo['m'] ?? 0);
            if (isset($monthly[$m])) {
                $monthly[$m]['out'] += max(0.0, (float) ($mo['total'] ?? 0));
            }
        }

        $cashOut     = $expenditures + $bills;
        $netCashFlow = $cashIn - $cashOut;
        $grossProfit = $revenue - $cogs;
        $netProfit   = $grossProfit - $expenditures;

        // Monthly Revenue Trend
        $monthlyRev = array_fill(1, 12, 0.0);
        $revTrendQry = $db->table('sales_items')
            ->select("MONTH({$salesTable}.sale_time) AS m, SUM({$salesItemsTable}.item_unit_price * {$salesItemsTable}.quantity_purchased) AS total", false)
            ->join('sales', 'sales.sale_id = sales_items.sale_id')
            ->where('sales.sale_time >=', $start)
            ->where('sales.sale_time <=', $end)
            ->where('sales.sale_status', 0);
        if ($locationId > 0) {
            $revTrendQry->where('sales_items.item_location', $locationId);
        }
        foreach ($revTrendQry->groupBy("MONTH({$salesTable}.sale_time)")->get()->getResultArray() as $mr) {
            $m = (int) ($mr['m'] ?? 0);
            if (isset($monthlyRev[$m])) {
                $monthlyRev[$m] = max(0.0, (float) ($mr['total'] ?? 0));
            }
        }

        // Top 8 Selling Products
        $topProdQry = $db->table('sales_items')
            ->select('items.name AS label')
            ->select("SUM({$salesItemsTable}.item_unit_price * {$salesItemsTable}.quantity_purchased) AS total", false)
            ->join('sales', 'sales.sale_id = sales_items.sale_id')
            ->join('items', 'items.item_id = sales_items.item_id', 'inner')
            ->where('sales.sale_time >=', $start)
            ->where('sales.sale_time <=', $end)
            ->where('sales.sale_status', 0);
        if ($locationId > 0) {
            $topProdQry->where('sales_items.item_location', $locationId);
        }
        $topProducts = $topProdQry->groupBy('items.item_id')->orderBy('total', 'DESC')->limit(8)->get()->getResultArray();

        // Payment Methods Mix
        $paymentMethods = $db->table('sales_payments')
            ->select('sales_payments.payment_type AS label')
            ->select("SUM({$paymentsTable}.payment_amount - {$paymentsTable}.cash_refund) AS total", false)
            ->join('sales', 'sales.sale_id = sales_payments.sale_id')
            ->where('sales.sale_time >=', $start)
            ->where('sales.sale_time <=', $end)
            ->where('sales.sale_status', 0)
            ->groupBy('sales_payments.payment_type')
            ->orderBy('total', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        // Top Expense Categories
        $expensesTable     = $db->prefixTable('expenses');
        $expenseCategories = $db->table('expenses')
            ->select('expense_categories.category_name AS label')
            ->select("SUM({$expensesTable}.amount) AS total", false)
            ->join('expense_categories', 'expense_categories.expense_category_id = expenses.expense_category_id', 'left')
            ->where('expenses.deleted', 0)
            ->where('expenses.date >=', $start)
            ->where('expenses.date <=', $end)
            ->groupBy('expenses.expense_category_id')
            ->orderBy('total', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        return [
            'revenue'            => $revenue,
            'invoices_paid'      => $cashIn,
            'invoices_due'       => $unpaidInv,
            'unpaid_pct'         => $revenue > 0 ? round(($unpaidInv / $revenue) * 100, 2) : 0.0,
            'expenditures'       => $expenditures,
            'bills'              => $bills,
            'cash_in'            => $cashIn,
            'cash_out'           => $cashOut,
            'net_flow'           => $netCashFlow,
            'cogs'               => $cogs,
            'gross_profit'       => $grossProfit,
            'net_profit'         => $netProfit,
            'monthly'            => array_values($monthly),
            'monthly_revenue'    => array_values($monthlyRev),
            'top_products'       => $topProducts,
            'payment_methods'    => $paymentMethods,
            'expense_categories' => $expenseCategories,
        ];
    }
}
