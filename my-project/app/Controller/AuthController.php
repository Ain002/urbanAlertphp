<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function loginForm(): void
    {
        $this->renderLoginForm();
    }

    private function renderLoginForm(?string $error = null): void
    {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('auth/login', [
            'csrfToken' => $csrfToken,
            'error' => $error,
        ]);
    }

    public function login(): void
    {
        $request = $this->app->request()->data;
        $csrfToken = (string) ($request->csrf_token ?? '');
        $expectedToken = (string) $this->session->get('csrf_token', '');
        $this->session->delete('csrf_token');

        if ($expectedToken === '' || !hash_equals($expectedToken, $csrfToken)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page de connexion.');
            return;
        }

        $username = trim((string) ($request->utilisateur ?? ''));
        $password = (string) ($request->mdp ?? '');

        $account = $this->db->fetchRow(
            'SELECT id, utilisateur, mdp_hash, nom, role, commune_id FROM compte WHERE utilisateur = ? AND actif = 1',
            [$username]
        );

        if ($account === null || !password_verify($password, (string) $account['mdp_hash'])) {
            $this->showLoginError();
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('auth_user', [
            'id' => (string) $account['id'],
            'utilisateur' => (string) $account['utilisateur'],
            'nom' => (string) $account['nom'],
            'role' => (string) $account['role'],
            'commune_id' => $account['commune_id'],
        ]);

        $this->db->runQuery(
            'UPDATE compte SET date_derniere_connexion = ? WHERE id = ?',
            [time(), (string) $account['id']]
        );

        $this->app->redirect('/espace-test/' . rawurlencode((string) $account['role']));
    }

    private function showLoginError(): void
    {
        $this->renderLoginForm('Nom d’utilisateur ou mot de passe invalide.');
    }
}
