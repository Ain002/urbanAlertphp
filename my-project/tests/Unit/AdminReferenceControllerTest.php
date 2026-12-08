<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminReferenceController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminReferenceControllerTest extends TestCase
{
    public function testReferenceListsAreAdministratorOnly(): void
    {
        $db = $this->createDatabase();
        $this->insertAdmin($db, 'citoyen', 1);
        $request = new Request();
        $app = $this->appWithRequest($request);
        $app->expects($this->exactly(5))
            ->method('halt')
            ->with(403, 'Accès réservé aux administrateurs.');
        $app->expects($this->never())->method('render');

        $controller = $this->controller($app, $db, $this->adminSession('user-1'));
        $controller->index('communes');
        $controller->newForm('communes');
        $controller->editForm('communes', 'missing');
        $controller->create('communes');
        $controller->update('communes', 'missing');
    }

    public function testEachReferenceListFiltersAndPaginatesTenRows(): void
    {
        $db = $this->createDatabase();
        $this->insertAdmin($db);
        for ($index = 1; $index <= 11; $index++) {
            $suffix = sprintf('%02d', $index);
            $db->runQuery(
                'INSERT INTO commune (id, nom, devise, date_creation) VALUES (?, ?, ?, ?)',
                ['commune-' . $suffix, 'Recherche Commune ' . $suffix, 'MGA', 1765140000]
            );
            $db->runQuery(
                'INSERT INTO type_probleme (code, libelle) VALUES (?, ?)',
                ['recherche-type-' . $suffix, 'Recherche Type ' . $suffix]
            );
            $db->runQuery(
                'INSERT INTO statut_probleme (code, libelle, ordre, est_final) VALUES (?, ?, ?, ?)',
                ['recherche-statut-' . $suffix, 'Recherche Statut ' . $suffix, 100 + $index, 1]
            );
        }
        $db->runQuery(
            'INSERT INTO statut_probleme (code, libelle, ordre, est_final) VALUES (?, ?, ?, ?)',
            ['recherche-statut-non-final', 'Recherche Statut non final', 200, 0]
        );
        $db->runQuery(
            'INSERT INTO commune (id, nom, devise, date_creation) VALUES (?, ?, ?, ?)',
            ['commune-other', 'Autre ville', 'MGA', 1765140000]
        );

        foreach ([
            'communes' => ['key' => 'nom', 'expected' => 'Recherche Commune 11'],
            'types-problemes' => ['key' => 'code', 'expected' => 'recherche-type-11'],
            'statuts' => ['key' => 'code', 'expected' => 'recherche-statut-11'],
        ] as $type => $expectation) {
            $request = new Request();
            $query = ['q' => 'Recherche', 'page' => '2'];
            if ($type === 'statuts') {
                $query['est_final'] = '1';
            }
            $request->query->setData($query);
            $app = $this->appWithRequest($request);
            $app->expects($this->once())
                ->method('render')
                ->with(
                    'admin/references/index',
                    $this->callback(static function (array $data) use ($type, $expectation): bool {
                        return $data['type'] === $type
                            && $data['total_items'] === 11
                            && $data['current_page'] === 2
                            && $data['total_pages'] === 2
                            && count($data['records']) === 1
                            && $data['records'][0][$expectation['key']] === $expectation['expected']
                            && $data['errors'] === [];
                    })
                );

            $this->controller($app, $db, $this->adminSession('user-1'))->index($type);
        }
    }

    public function testAdministratorCanCreateAndEditAllThreeReferenceTypes(): void
    {
        $db = $this->createDatabase();
        $this->insertAdmin($db);

        $this->submit(
            $db,
            'communes',
            [
                'nom' => 'Toamasina',
                'devise' => 'MGA',
            ],
            '/admin/communes'
        );
        $commune = $db->fetchRow('SELECT id FROM commune WHERE nom = ?', ['Toamasina']);
        $this->assertNotNull($commune);

        $this->submit(
            $db,
            'types-problemes',
            [
                'code' => 'route',
                'libelle' => 'Route endommagée',
            ],
            '/admin/types-problemes'
        );
        $type = $db->fetchRow('SELECT code FROM type_probleme WHERE code = ?', ['route']);
        $this->assertNotNull($type);

        $this->submit(
            $db,
            'statuts',
            [
                'code' => 'signale',
                'libelle' => 'Signalé',
                'ordre' => '1',
                'est_final' => '0',
            ],
            '/admin/statuts'
        );

        $this->submit(
            $db,
            'communes',
            [
                'nom' => 'Toamasina modifiée',
                'devise' => 'MGA',
            ],
            '/admin/communes',
            'update',
            (string) $commune['id']
        );
        $this->submit(
            $db,
            'types-problemes',
            ['libelle' => 'Route impraticable'],
            '/admin/types-problemes',
            'update',
            'route'
        );
        $this->submit(
            $db,
            'statuts',
            [
                'libelle' => 'En cours',
                'ordre' => '2',
                'est_final' => '1',
            ],
            '/admin/statuts',
            'update',
            'signale'
        );

        $commune = $db->fetchRow('SELECT nom FROM commune WHERE id = ?', [(string) $commune['id']]);
        $type = $db->fetchRow('SELECT code, libelle FROM type_probleme WHERE code = ?', ['route']);
        $status = $db->fetchRow(
            'SELECT code, libelle, ordre, est_final FROM statut_probleme WHERE code = ?',
            ['signale']
        );
        $this->assertNotNull($commune);
        $this->assertSame('Toamasina modifiée', $commune['nom']);
        $this->assertNotNull($type);
        $this->assertSame('route', $type['code']);
        $this->assertSame('Route impraticable', $type['libelle']);
        $this->assertNotNull($status);
        $this->assertSame('signale', $status['code']);
        $this->assertSame('En cours', $status['libelle']);
        $this->assertSame(2, (int) $status['ordre']);
        $this->assertSame(1, (int) $status['est_final']);
    }

    /**
     * @param array<string,string> $fields
     */
    private function submit(
        SimplePdo $db,
        string $type,
        array $fields,
        string $redirect,
        string $action = 'create',
        string $key = ''
    ): void {
        $token = str_repeat('a', 64);
        $request = new Request();
        $request->data->setData($fields + ['csrf_token' => $token]);
        $session = $this->adminSession('user-1');
        $session->set('admin_references_csrf', $token);
        $app = $this->appWithRequest($request);
        $app->expects($this->once())->method('redirect')->with($redirect);

        $controller = $this->controller($app, $db, $session);
        if ($action === 'create') {
            $controller->create($type);
            return;
        }
        $controller->update($type, $key);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE roles (id TEXT PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec("INSERT INTO roles (id, libelle) VALUES ('administrateur', 'Administrateur')");
        $db->exec(
            'CREATE TABLE compte (
                id TEXT PRIMARY KEY,
                role TEXT NOT NULL,
                actif INTEGER NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE commune (
                id TEXT PRIMARY KEY,
                nom TEXT NOT NULL,
                devise TEXT NOT NULL,
                date_creation INTEGER NOT NULL DEFAULT 0
            )'
        );
        $db->exec(
            'CREATE TABLE type_probleme (
                code TEXT PRIMARY KEY,
                libelle TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE statut_probleme (
                code TEXT PRIMARY KEY,
                libelle TEXT NOT NULL,
                ordre INTEGER NOT NULL UNIQUE,
                est_final INTEGER NOT NULL CHECK (est_final IN (0,1))
            )'
        );

        return $db;
    }

    private function insertAdmin(SimplePdo $db, string $role = 'administrateur', int $active = 1): void
    {
        if ($role !== 'administrateur') {
            $db->exec("INSERT INTO roles (id, libelle) VALUES ('citoyen', 'Citoyen')");
        }
        $db->runQuery('INSERT INTO compte (id, role, actif) VALUES (?, ?, ?)', ['user-1', $role, $active]);
    }

    private function adminSession(string $id): Session
    {
        $session = new Session(['test_mode' => true]);
        $session->set('auth_user', ['id' => $id, 'role' => 'administrateur', 'utilisateur' => $id]);
        return $session;
    }

    /**
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function appWithRequest(Request $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    private function controller(Engine $app, SimplePdo $db, Session $session): AdminReferenceController
    {
        return new AdminReferenceController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        );
    }
}
