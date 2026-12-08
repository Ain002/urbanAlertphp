<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testSuccessfulLoginWithoutRedirectGoesToProblemsList(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO compte (id, utilisateur, mdp_hash, nom, prenom, role, commune_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                'account-1',
                'aicha',
                password_hash('motdepasse-securise', PASSWORD_DEFAULT),
                'Antananarivo',
                'Aïcha',
                'citoyen',
                'commune-1',
            ]
        );
        $session = new Session(['test_mode' => true]);
        $session->set('csrf_token', str_repeat('d', 64));
        $request = new Request();
        $request->data->setData([
            'csrf_token' => str_repeat('d', 64),
            'utilisateur' => 'aicha',
            'mdp' => 'motdepasse-securise',
        ]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/problemes');

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->login();

        $user = $session->get('auth_user');
        $this->assertIsArray($user);
        $this->assertSame('citoyen', $user['role']);
    }

    public function testRegistrationCreatesCitizenWithHashedPassword(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('registration_csrf_token', str_repeat('a', 64));
        $request = new Request();
        $request->data->setData($this->registrationData(str_repeat('a', 64)) + [
            'role' => 'administrateur',
        ]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/urban-alert/connexion');

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/urban-alert/']])
        ))->register();

        $account = $db->fetchRow('SELECT * FROM compte WHERE utilisateur = ?', ['aicha']);
        $this->assertNotNull($account);
        $this->assertSame('citoyen', $account['role']);
        $this->assertSame('Antananarivo', $account['nom']);
        $this->assertSame('Aïcha', $account['prenom']);
        $this->assertSame('commune-1', $account['commune_id']);
        $this->assertNull($account['email']);
        $this->assertNull($account['telephone']);
        $this->assertNotSame('motdepasse-securise', $account['mdp_hash']);
        $this->assertTrue(password_verify('motdepasse-securise', $account['mdp_hash']));
        $this->assertNull($session->get('auth_user'));
        $this->assertTrue($session->get('registration_success'));
    }

    public function testRegistrationRejectsMismatchedPasswords(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('registration_csrf_token', str_repeat('b', 64));
        $request = new Request();
        $data = $this->registrationData(str_repeat('b', 64));
        $data['mdp_confirmation'] = 'autremotdepasse-securise';
        $request->data->setData($data);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/register',
                $this->callback(static function (array $viewData): bool {
                    return $viewData['error'] === 'Les mots de passe ne correspondent pas.'
                        && $viewData['values']['utilisateur'] === 'aicha';
                })
            );

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->register();

        $count = $db->fetchRow('SELECT COUNT(*) AS total FROM compte');
        $this->assertNotNull($count);
        $this->assertSame(0, (int) $count['total']);
    }

    public function testRegistrationRejectsInvalidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('registration_csrf_token', str_repeat('c', 64));
        $request = new Request();
        $request->data->setData($this->registrationData('invalid-token'));
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton CSRF invalide. Rechargez la page d’inscription.');

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->register();

        $count = $db->fetchRow('SELECT COUNT(*) AS total FROM compte');
        $this->assertNotNull($count);
        $this->assertSame(0, (int) $count['total']);
    }

    /**
     * @return array<string, string>
     */
    private function registrationData(string $csrfToken): array
    {
        return [
            'csrf_token' => $csrfToken,
            'nom' => 'Antananarivo',
            'prenom' => 'Aïcha',
            'utilisateur' => 'aicha',
            'email' => '',
            'telephone' => '',
            'commune_id' => 'commune-1',
            'mdp' => 'motdepasse-securise',
            'mdp_confirmation' => 'motdepasse-securise',
        ];
    }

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
        $db->exec("INSERT INTO roles (id, libelle) VALUES ('citoyen', 'Citoyen')");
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
                actif INTEGER NOT NULL DEFAULT 1,
                date_creation INTEGER NOT NULL DEFAULT 0,
                date_derniere_connexion INTEGER
            )"
        );
        $db->exec("INSERT INTO commune (id, nom) VALUES ('commune-1', 'Antananarivo')");

        return $db;
    }
}
