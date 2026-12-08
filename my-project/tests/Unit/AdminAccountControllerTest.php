<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminAccountController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminAccountControllerTest extends TestCase
{
    public function testIndexRequiresAdministratorRoleFromDatabase(): void
    {
        $db = $this->createDatabase();
        $this->insertAccount($db, 'user-1', 'citoyen');
        $session = $this->adminSession('user-1');
        $request = new Request();
        $app = $this->appWithRequest($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès réservé aux administrateurs.');
        $app->expects($this->never())->method('render');

        $this->controller($app, $db, $session)->index();
    }

    public function testIndexFiltersAccountsAndPaginatesTenRows(): void
    {
        $db = $this->createDatabase();
        $this->insertAccount($db, 'admin-1', 'administrateur');
        $createdAt = strtotime('2026-01-02 12:00:00');
        $lastLogin = strtotime('2026-01-02 18:00:00');
        for ($index = 1; $index <= 11; $index++) {
            $this->insertAccount(
                $db,
                sprintf('citizen-%02d', $index),
                'citoyen',
                1,
                $createdAt,
                $lastLogin
            );
        }
        $this->insertAccount($db, 'inactive-citizen', 'citoyen', 0, $createdAt, $lastLogin);
        $this->insertAccount($db, 'consultant', 'consultant', 1, $createdAt, $lastLogin);
        $this->insertAccount($db, 'old-citizen', 'citoyen', 1, strtotime('2025-12-31'), $lastLogin);

        $request = new Request();
        $request->query->setData([
            'actif' => '1',
            'role' => 'citoyen',
            'date_creation_min' => '2026-01-02',
            'date_creation_max' => '2026-01-02',
            'date_derniere_connexion_min' => '2026-01-02',
            'date_derniere_connexion_max' => '2026-01-02',
            'page' => '2',
        ]);
        $app = $this->appWithRequest($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/accounts/index',
                $this->callback(static function (array $data): bool {
                    return $data['total_accounts'] === 11
                        && $data['current_page'] === 2
                        && $data['total_pages'] === 2
                        && count($data['accounts']) === 1
                        && $data['accounts'][0]['utilisateur'] === 'citizen-11'
                        && $data['filters']['role'] === 'citoyen'
                        && $data['errors'] === [];
                })
            );

        $this->controller($app, $db, $this->adminSession('admin-1'))->index();
    }

    public function testCreateStoresRoleIdAndHashedPassword(): void
    {
        $db = $this->createDatabase();
        $this->insertAccount($db, 'admin-1', 'administrateur');
        $request = new Request();
        $request->data->setData([
            'csrf_token' => str_repeat('a', 64),
            'nom' => 'Ranaivo',
            'prenom' => 'Miora',
            'utilisateur' => 'miora',
            'email' => '',
            'telephone' => '',
            'commune_id' => '',
            'role' => 'citoyen',
            'mdp' => 'motdepasse-securise',
            'mdp_confirmation' => 'motdepasse-securise',
        ]);
        $session = $this->adminSession('admin-1');
        $session->set('admin_accounts_csrf', str_repeat('a', 64));
        $app = $this->appWithRequest($request);
        $app->expects($this->once())->method('redirect')->with('/admin/comptes');

        $this->controller($app, $db, $session)->create();

        $account = $db->fetchRow('SELECT role, mdp_hash, actif FROM compte WHERE utilisateur = ?', ['miora']);
        $this->assertNotNull($account);
        $this->assertSame('citoyen', $account['role']);
        $this->assertSame(1, (int) $account['actif']);
        $this->assertNotSame('motdepasse-securise', $account['mdp_hash']);
        $this->assertTrue(password_verify('motdepasse-securise', $account['mdp_hash']));
    }

    public function testUpdateWithBlankPasswordPreservesExistingHash(): void
    {
        $db = $this->createDatabase();
        $this->insertAccount($db, 'admin-1', 'administrateur');
        $oldHash = password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT);
        $this->insertAccount($db, 'target-1', 'citoyen', 1, time(), null, $oldHash);
        $request = new Request();
        $request->data->setData([
            'csrf_token' => str_repeat('b', 64),
            'role' => 'consultant',
            'actif' => '0',
            'commune_id' => '',
            'mdp' => '',
            'mdp_confirmation' => '',
        ]);
        $session = $this->adminSession('admin-1');
        $session->set('admin_accounts_csrf', str_repeat('b', 64));
        $app = $this->appWithRequest($request);
        $app->expects($this->once())->method('redirect')->with('/admin/comptes');

        $this->controller($app, $db, $session)->update('target-1');

        $account = $db->fetchRow(
            'SELECT role, actif, mdp_hash FROM compte WHERE id = ?',
            ['target-1']
        );
        $this->assertNotNull($account);
        $this->assertSame('consultant', $account['role']);
        $this->assertSame(0, (int) $account['actif']);
        $this->assertSame($oldHash, $account['mdp_hash']);
    }

    public function testUpdateRejectsMismatchedPasswordConfirmation(): void
    {
        $db = $this->createDatabase();
        $this->insertAccount($db, 'admin-1', 'administrateur');
        $oldHash = password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT);
        $this->insertAccount($db, 'target-1', 'citoyen', 1, time(), null, $oldHash);
        $request = new Request();
        $request->data->setData([
            'csrf_token' => str_repeat('d', 64),
            'role' => 'citoyen',
            'actif' => '1',
            'commune_id' => '',
            'mdp' => 'nouveau-mot-de-passe',
            'mdp_confirmation' => 'mot-de-passe-different',
        ]);
        $session = $this->adminSession('admin-1');
        $session->set('admin_accounts_csrf', str_repeat('d', 64));
        $app = $this->appWithRequest($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/accounts/form',
                $this->callback(static function (array $data): bool {
                    return in_array('Les mots de passe ne correspondent pas.', $data['errors'], true);
                })
            );

        $this->controller($app, $db, $session)->update('target-1');

        $account = $db->fetchRow('SELECT mdp_hash FROM compte WHERE id = ?', ['target-1']);
        $this->assertNotNull($account);
        $this->assertSame($oldHash, $account['mdp_hash']);
    }

    public function testAdministratorCannotChangeOwnRoleOrActiveState(): void
    {
        $db = $this->createDatabase();
        $this->insertAccount($db, 'admin-1', 'administrateur');
        $request = new Request();
        $request->data->setData([
            'csrf_token' => str_repeat('c', 64),
            'role' => 'citoyen',
            'actif' => '0',
            'mdp' => '',
            'mdp_confirmation' => '',
        ]);
        $session = $this->adminSession('admin-1');
        $session->set('admin_accounts_csrf', str_repeat('c', 64));
        $app = $this->appWithRequest($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/accounts/form',
                $this->callback(static function (array $data): bool {
                    return $data['isSelf'] === true
                        && in_array(
                            'Vous ne pouvez pas désactiver votre compte ni modifier votre propre rôle.',
                            $data['errors'],
                            true
                        );
                })
            );

        $this->controller($app, $db, $session)->update('admin-1');

        $admin = $db->fetchRow('SELECT role, actif FROM compte WHERE id = ?', ['admin-1']);
        $this->assertNotNull($admin);
        $this->assertSame('administrateur', $admin['role']);
        $this->assertSame(1, (int) $admin['actif']);
    }

    /**
     * @return SimplePdo
     */
    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE commune (id TEXT PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE roles (
                id TEXT NOT NULL PRIMARY KEY,
                libelle TEXT NOT NULL UNIQUE
            )'
        );
        $db->exec(
            "INSERT INTO roles (id, libelle) VALUES
                ('citoyen', 'Citoyen'),
                ('consultant', 'Consultant'),
                ('gestionnaire', 'Gestionnaire'),
                ('administrateur', 'Administrateur'),
                ('prestataire', 'Prestataire')"
        );
        $db->exec(
            "CREATE TABLE compte (
                id TEXT NOT NULL PRIMARY KEY,
                utilisateur TEXT NOT NULL UNIQUE COLLATE NOCASE,
                mdp_hash TEXT NOT NULL,
                nom TEXT NOT NULL,
                prenom TEXT,
                email TEXT UNIQUE COLLATE NOCASE,
                telephone TEXT,
                role TEXT NOT NULL REFERENCES roles (id),
                commune_id TEXT REFERENCES commune (id),
                actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
                date_creation INTEGER NOT NULL DEFAULT 0,
                date_derniere_connexion INTEGER,
                CHECK (role NOT IN ('gestionnaire','administrateur') OR commune_id IS NOT NULL)
            )"
        );
        $db->exec("INSERT INTO commune (id, nom) VALUES ('commune-1', 'Antananarivo')");

        return $db;
    }

    private function insertAccount(
        SimplePdo $db,
        string $id,
        string $role,
        int $active = 1,
        ?int $createdAt = null,
        ?int $lastLogin = null,
        ?string $passwordHash = null
    ): void {
        $db->runQuery(
            'INSERT INTO compte (
                id, utilisateur, mdp_hash, nom, role, commune_id, actif,
                date_creation, date_derniere_connexion
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id,
                $id,
                $passwordHash ?? password_hash('motdepasse-securise', PASSWORD_DEFAULT),
                'Nom ' . $id,
                $role,
                in_array($role, ['administrateur', 'gestionnaire'], true) ? 'commune-1' : null,
                $active,
                $createdAt ?? time(),
                $lastLogin,
            ]
        );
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

    private function controller(Engine $app, SimplePdo $db, Session $session): AdminAccountController
    {
        return new AdminAccountController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        );
    }
}
