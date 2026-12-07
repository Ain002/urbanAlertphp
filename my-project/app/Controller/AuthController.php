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
        $this->renderLoginForm(null, $this->safeRedirect((string) ($this->app->request()->query->redirect ?? '')));
    }

    private function renderLoginForm(?string $error = null, string $redirect = '/'): void
    {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('auth/login', [
            'csrfToken' => $csrfToken,
            'error' => $error,
            'redirect' => $redirect,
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
            $this->showLoginError($this->safeRedirect((string) ($request->redirect ?? '')));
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

        $this->session->set('logout_csrf', bin2hex(random_bytes(32)));
        $redirect = $this->safeRedirect((string) ($request->redirect ?? ''));
        $this->app->redirect($redirect === '/' ? '/espace-test/' . rawurlencode((string) $account['role']) : $redirect);
    }

    public function logout(): void
    {
        $data = $this->app->request()->data;
        $provided = (string) ($data->csrf_token ?? '');
        $expected = (string) $this->session->get('logout_csrf', '');
        if ($expected === '' || !hash_equals($expected, $provided)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $this->session->delete('auth_user');
        $this->session->delete('logout_csrf');
        $this->session->regenerate(true);
        $this->app->redirect('/');
    }

    private function safeRedirect(string $path): string
    {
        if ($path === '' || $path[0] !== '/' || strncmp($path, '//', 2) === 0 || strpos($path, '\\') !== false) {
            return '/';
        }
        return $path;
    }

    private function showLoginError(string $redirect): void
    {
        $this->renderLoginForm('Identifiants invalides.', $redirect);
    }
}
