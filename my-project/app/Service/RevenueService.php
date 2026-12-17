<?php

declare(strict_types=1);

namespace App\Service;

use flight\database\SimplePdo;
use PDO;

final class RevenueService
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{today:float,month:float,year:float}
     */
    public function dashboardTotals(): array
    {
        $totals = $this->db->runQuery(
            "SELECT
                COALESCE(SUM(CASE WHEN date(commandes.cree_le) = date('now')
                    THEN commandes.total_ttc ELSE 0 END), 0) AS today,
                COALESCE(SUM(CASE WHEN strftime('%Y-%m', commandes.cree_le) = strftime('%Y-%m', 'now')
                    THEN commandes.total_ttc ELSE 0 END), 0) AS month,
                COALESCE(SUM(CASE WHEN strftime('%Y', commandes.cree_le) = strftime('%Y', 'now')
                    THEN commandes.total_ttc ELSE 0 END), 0) AS year
             FROM commandes
             JOIN statuts_commande ON statuts_commande.id = commandes.statut_id
             WHERE statuts_commande.code IN ('confirmee', 'expediee')"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'today' => (float) ($totals['today'] ?? 0),
            'month' => (float) ($totals['month'] ?? 0),
            'year' => (float) ($totals['year'] ?? 0),
        ];
    }
}
