<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Probleme;
use App\Model\Commune;
use App\Model\StatutProbleme;
use App\Model\TypeProbleme;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class ProblemeTest extends TestCase
{
    public function testFindLoadsProblemFromProblemeTable(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE probleme (
                id TEXT PRIMARY KEY,
                commune_id TEXT NOT NULL,
                type_probleme_code TEXT NOT NULL,
                titre TEXT,
                latitude REAL NOT NULL,
                longitude REAL NOT NULL,
                statut_code TEXT NOT NULL,
                date_creation INTEGER NOT NULL,
                date_maj INTEGER NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO probleme VALUES (
                'problem-1', 'commune-1', 'voirie', 'Nid-de-poule',
                48.8566, 2.3522, 'signale', 1765140000, 1765140000
            )"
        );

        $probleme = new Probleme($db);
        $probleme->find('problem-1');

        $this->assertTrue($probleme->isHydrated());
        $this->assertSame('commune-1', $probleme->commune_id);
        $this->assertSame('voirie', $probleme->type_probleme_code);
        $this->assertSame('Nid-de-poule', $probleme->titre);
        $this->assertSame('signale', $probleme->statut_code);
    }

    public function testFindLoadsReferencedProblemEntitiesFromTheirTables(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE commune (id TEXT PRIMARY KEY, nom TEXT, devise TEXT, date_creation INTEGER)');
        $db->exec('CREATE TABLE type_probleme (code TEXT PRIMARY KEY, libelle TEXT)');
        $db->exec('CREATE TABLE statut_probleme (code TEXT PRIMARY KEY, libelle TEXT, ordre INTEGER, est_final INTEGER)');
        $db->exec("INSERT INTO commune VALUES ('commune-1', 'Antananarivo', 'MGA', 1765140000)");
        $db->exec("INSERT INTO type_probleme VALUES ('voirie', 'Voirie')");
        $db->exec("INSERT INTO statut_probleme VALUES ('signale', 'Signalé', 1, 0)");

        $commune = new Commune($db);
        $commune->find('commune-1');
        $this->assertTrue($commune->isHydrated());
        $this->assertSame('Antananarivo', $commune->nom);

        $typeProbleme = new TypeProbleme($db);
        $typeProbleme->find('voirie');
        $this->assertTrue($typeProbleme->isHydrated());
        $this->assertSame('Voirie', $typeProbleme->libelle);

        $statutProbleme = new StatutProbleme($db);
        $statutProbleme->find('signale');
        $this->assertTrue($statutProbleme->isHydrated());
        $this->assertSame('Signalé', $statutProbleme->libelle);
    }
}
