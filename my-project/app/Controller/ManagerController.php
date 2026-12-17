<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\GrossisteService;
use App\Service\RevenueService;
use App\Utils\Config;
use flight\Engine;
use flight\Session;

final class ManagerController extends BaseGrossisteController
{
    /** @var RevenueService */
    private $revenue;

    public function __construct(
        Engine $app,
        GrossisteService $grossiste,
        Session $session,
        Config $config,
        RevenueService $revenue
    ) {
        parent::__construct($app, $grossiste, $session, $config);
        $this->revenue = $revenue;
    }

    public function dashboard(): void
    {
        if ($this->requireManager() === null) {
            return;
        }

        $this->renderPage('manager_dashboard', [
            'title' => 'Tableau de bord',
            'totals' => $this->revenue->dashboardTotals(),
        ]);
    }
}
