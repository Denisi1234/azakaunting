<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\DashboardMetricsService;
use App\Libraries\TenantContext;
use App\Models\Stock_location;
use Config\OSPOS;

class Analytics extends Secure_Controller
{
    private Stock_location $stockLocation;
    private DashboardMetricsService $metricsService;

    public function __construct()
    {
        parent::__construct('reports');
        $this->stockLocation  = model(Stock_location::class);
        $this->metricsService = new DashboardMetricsService();
    }

    public function getIndex(): string
    {
        $requested = (string) ($this->request->getGet('d') ?: 'sales');

        return $this->renderDashboard($requested);
    }

    public function getBusiness(): string
    {
        $requested = (string) ($this->request->getGet('d') ?: 'accounting');

        return $this->renderDashboard($requested);
    }

    public function getProjects(): string
    {
        return $this->renderDashboard('projects');
    }

    public function getHr(): string
    {
        return $this->renderDashboard('payroll');
    }

    public function getProgress(): string
    {
        return $this->renderDashboard('operations');
    }

    private function renderDashboard(string $requestedSlug): string
    {
        $catalogMap = DashboardMetricsService::catalogBySlug();
        $slug       = isset($catalogMap[$requestedSlug]) ? $requestedSlug : 'sales';
        $meta       = $catalogMap[$slug];

        $preset      = (string) ($this->request->getGet('period') ?: $meta['defaultPeriod']);
        $customStart = $this->request->getGet('start_date') ? (string) $this->request->getGet('start_date') : null;
        $customEnd   = $this->request->getGet('end_date') ? (string) $this->request->getGet('end_date') : null;
        $offset      = (int) ($this->request->getGet('offset') ?: 0);
        $locationId  = (int) ($this->request->getGet('location_id') ?: 0);

        $period         = DashboardMetricsService::resolvePeriod($preset, $customStart, $customEnd, $offset);
        $locations      = $this->stockLocation->get_allowed_locations('sales');
        $orgId          = TenantContext::getOrganizationId();
        $osposSettings  = config(OSPOS::class)->settings;
        $currencySymbol = (string) ($osposSettings['currency_symbol'] ?? '');

        $payload = $this->metricsService->loadDashboard($slug, $period, $locationId, $orgId, $currencySymbol);

        return view('analytics/dashboards', [
            'catalog'        => DashboardMetricsService::catalog(),
            'activeMeta'     => $meta,
            'activeSlug'     => $slug,
            'period'         => $period,
            'periodPresets'  => DashboardMetricsService::periodPresets(),
            'locationId'     => $locationId,
            'locations'      => $locations,
            'customStart'    => $customStart ?? ($period['start'] ? substr((string) $period['start'], 0, 10) : date('Y-m-01')),
            'customEnd'      => $customEnd ?? ($period['end'] ? substr((string) $period['end'], 0, 10) : date('Y-m-d')),
            'currencySymbol' => $currencySymbol,
            'dashboardData'  => $payload,
        ]);
    }
}
