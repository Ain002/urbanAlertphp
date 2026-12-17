<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\RevenueService;
use DateTimeImmutable;
use DateTimeZone;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class RevenueServiceTest extends TestCase
{
    public function testDashboardCountsOnlyConfirmedAndShippedTtcByOrderCreationDate(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE statuts_commande (id INTEGER PRIMARY KEY, code TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY,
                statut_id INTEGER NOT NULL,
                total_ttc REAL NOT NULL,
                cree_le DATETIME NOT NULL
            )'
        );
        $db->runQuery(
            "INSERT INTO statuts_commande (id, code) VALUES
             (1, 'en_attente'), (2, 'confirmee'), (3, 'expediee'), (4, 'annulee')"
        );

        $today = gmdate('Y-m-d');
        $previousMonth = (new DateTimeImmutable('first day of previous month', new DateTimeZone('UTC')))
            ->format('Y-m-d');
        $orders = [
            [2, 100.0, $today . ' 08:00:00'],
            [3, 20.0, $today . ' 10:00:00'],
            [2, 50.0, $previousMonth . ' 12:00:00'],
            [1, 900.0, $today . ' 13:00:00'],
            [4, 800.0, $today . ' 14:00:00'],
        ];
        foreach ($orders as $order) {
            $db->runQuery(
                'INSERT INTO commandes (statut_id, total_ttc, cree_le) VALUES (?, ?, ?)',
                $order
            );
        }

        $totals = (new RevenueService($db))->dashboardTotals();
        $sameYear = substr($previousMonth, 0, 4) === gmdate('Y');

        self::assertSame(120.0, $totals['today']);
        self::assertSame(120.0, $totals['month']);
        self::assertSame($sameYear ? 170.0 : 120.0, $totals['year']);
    }
}
