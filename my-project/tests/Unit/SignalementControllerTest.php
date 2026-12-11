<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\SignalementController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class SignalementControllerTest extends TestCase
{
    public function testCreateAssociatesOneReportWithEachSelectedProblemType(): void
    {
        $db = $this->createDatabase();
        $request = new Request();
        $request->data->setData([
            'csrf_token' => str_repeat('a', 64),
            'commune_id' => 'commune-1',
            'type_probleme_codes' => ['route', 'eau', 'route'],
            'latitude' => '-18.9',
            'longitude' => '47.5',
            'description' => 'Plusieurs problèmes au même endroit',
        ]);
        $session = new Session(['test_mode' => true]);
        $session->set('csrf_token', str_repeat('a', 64));
        $session->set('auth_user', ['id' => 'citoyen-1', 'role' => 'citoyen']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/signalement/nouveau');

        (new SignalementController($app, $db, $session))->create();

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM signalement'));
        $this->assertSame(3, (int) $db->fetchField('SELECT COUNT(*) FROM probleme'));
        $typeRows = $db->fetchAll(
            'SELECT probleme.type_probleme_code
               FROM signalement_probleme
               JOIN probleme ON probleme.id = signalement_probleme.probleme_id
              ORDER BY probleme.type_probleme_code'
        );
        $typeCodes = [];
        foreach ($typeRows as $row) {
            $typeCodes[] = (string) $row['type_probleme_code'];
        }
        $this->assertSame(['eau', 'route', 'route'], $typeCodes);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE commune (id TEXT PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec('CREATE TABLE type_probleme (code TEXT PRIMARY KEY, libelle TEXT NOT NULL, pu_mga NUMERIC)');
        $db->exec(
            'CREATE TABLE probleme (
                id TEXT PRIMARY KEY,
                commune_id TEXT NOT NULL,
                type_probleme_code TEXT NOT NULL,
                latitude REAL NOT NULL,
                longitude REAL NOT NULL,
                statut_code TEXT NOT NULL DEFAULT \'signale\',
                date_creation INTEGER NOT NULL DEFAULT 0,
                date_maj INTEGER NOT NULL DEFAULT 0
            )'
        );
        $db->exec(
            'CREATE TABLE signalement (
                id TEXT PRIMARY KEY,
                probleme_id TEXT NOT NULL,
                auteur_id TEXT NOT NULL,
                type_probleme_code TEXT NOT NULL,
                description TEXT,
                latitude REAL NOT NULL,
                longitude REAL NOT NULL,
                visibilite TEXT NOT NULL DEFAULT \'publie\',
                modere_par TEXT,
                date_moderation INTEGER,
                motif_moderation TEXT,
                date_creation INTEGER NOT NULL DEFAULT 0
            )'
        );
        $db->exec(
            'CREATE TABLE signalement_probleme (
                signalement_id TEXT NOT NULL,
                probleme_id TEXT NOT NULL,
                PRIMARY KEY (signalement_id, probleme_id)
            )'
        );
        $db->exec("INSERT INTO commune (id, nom) VALUES ('commune-1', 'Antananarivo')");
        $db->exec(
            "INSERT INTO type_probleme (code, libelle) VALUES
                ('route', 'Route endommagée'),
                ('eau', 'Coupure d''eau')"
        );

        return $db;
    }
}
