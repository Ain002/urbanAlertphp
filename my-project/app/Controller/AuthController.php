<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class AuthController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private Config $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function loginForm(): void
    {
        $success = null;
        if ($this->session->get('registration_success') === true) {
            $success = 'Inscription réussie. Vous pouvez maintenant vous connecter.';
            $this->session->delete('registration_success');
        }

        $this->renderLoginForm(
            null,
            $this->safeRedirect((string) ($this->app->request()->query->redirect ?? '/problemes')),
            $success
        );
    }

    public function registerForm(): void
    {
        $this->renderRegistrationForm(null, []);
    }

    private function renderLoginForm(
        ?string $error = null,
        string $redirect = '/problemes',
        ?string $success = null
    ): void
    {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('auth/login', [
            'csrfToken' => $csrfToken,
            'error' => $error,
            'redirect' => $redirect,
            'success' => $success,
        ]);
    }

    /**
     * @param array{nom?: string, prenom?: string, utilisateur?: string, email?: string, telephone?: string, commune_id?: string} $values
     */
    private function renderRegistrationForm(?string $error, array $values): void
    {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('registration_csrf_token', $csrfToken);

        $this->app->render('auth/register', [
            'csrfToken' => $csrfToken,
            'error' => $error,
            'values' => $values,
            'communes' => $this->db->fetchAll('SELECT id, nom FROM commune ORDER BY nom COLLATE NOCASE'),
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
            'SELECT id, utilisateur, mdp_hash, nom, `role`, commune_id FROM compte WHERE utilisateur = ? AND actif = 1',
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
        $redirect = $this->safeRedirect((string) ($request->redirect ?? '/problemes'));
        $this->app->redirect($redirect);
    }

    public function register(): void
    {
        $request = $this->app->request()->data;
        $csrfToken = (string) ($request->csrf_token ?? '');
        $expectedToken = (string) $this->session->get('registration_csrf_token', '');
        $this->session->delete('registration_csrf_token');

        if ($expectedToken === '' || !hash_equals($expectedToken, $csrfToken)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page d’inscription.');
            return;
        }

        $values = [
            'nom' => trim((string) ($request->nom ?? '')),
            'prenom' => trim((string) ($request->prenom ?? '')),
            'utilisateur' => trim((string) ($request->utilisateur ?? '')),
            'email' => trim((string) ($request->email ?? '')),
            'telephone' => trim((string) ($request->telephone ?? '')),
            'commune_id' => trim((string) ($request->commune_id ?? '')),
        ];
        $password = (string) ($request->mdp ?? '');
        $passwordConfirmation = (string) ($request->mdp_confirmation ?? '');

        $error = $this->validateRegistration($values, $password, $passwordConfirmation);
        if ($error !== null) {
            $this->renderRegistrationForm($error, $values);
            return;
        }

        $duplicateUsername = $this->db->fetchRow(
            'SELECT id FROM compte WHERE utilisateur = ?',
            [$values['utilisateur']]
        );
        $duplicateEmail = $values['email'] === ''
            ? null
            : $this->db->fetchRow('SELECT id FROM compte WHERE email = ?', [$values['email']]);
        if ($duplicateUsername !== null || $duplicateEmail !== null) {
            $this->renderRegistrationForm(
                'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).',
                $values
            );
            return;
        }

        try {
            $this->db->runQuery(
                'INSERT INTO compte (
                    id, utilisateur, mdp_hash, nom, prenom, email, telephone, `role`, commune_id
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    bin2hex(random_bytes(16)),
                    $values['utilisateur'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $values['nom'],
                    $values['prenom'],
                    $values['email'] === '' ? null : $values['email'],
                    $values['telephone'] === '' ? null : $values['telephone'],
                    'citoyen',
                    $values['commune_id'],
                ]
            );
        } catch (PDOException $exception) {
            if (!$this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $this->renderRegistrationForm(
                'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).',
                $values
            );
            return;
        }

        $this->session->set('registration_success', true);
        $this->app->redirect($this->config->baseUrl() . 'connexion');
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
            return '/problemes';
        }
        return $path;
    }

    private function showLoginError(string $redirect): void
    {
        $this->renderLoginForm('Identifiants invalides.', $redirect);
    }

    /**
     * @param array{nom: string, prenom: string, utilisateur: string, email: string, telephone: string, commune_id: string} $values
     */
    private function validateRegistration(array $values, string $password, string $passwordConfirmation): ?string
    {
        if (
            $values['nom'] === ''
            || $values['prenom'] === ''
            || $values['utilisateur'] === ''
            || $values['commune_id'] === ''
        ) {
            return 'Veuillez remplir tous les champs obligatoires.';
        }

        if (
            !$this->isWithinLength($values['nom'], 100)
            || !$this->isWithinLength($values['prenom'], 100)
            || !$this->isWithinLength($values['utilisateur'], 64)
            || !$this->isWithinLength($values['email'], 254)
            || !$this->isWithinLength($values['telephone'], 32)
        ) {
            return 'Un ou plusieurs champs dépassent la longueur autorisée.';
        }

        if ($values['email'] !== '' && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            return 'L’adresse e-mail n’est pas valide.';
        }

        if (strlen($password) < 12 || strlen($password) > 72) {
            return 'Le mot de passe doit contenir entre 12 et 72 octets.';
        }

        if ($password !== $passwordConfirmation) {
            return 'Les mots de passe ne correspondent pas.';
        }

        if ($this->db->fetchRow('SELECT id FROM commune WHERE id = ?', [$values['commune_id']]) === null) {
            return 'Veuillez choisir une commune valide.';
        }

        return null;
    }

    private function isWithinLength(string $value, int $maximum): bool
    {
        return preg_match('/\A.{0,' . $maximum . '}\z/us', $value) === 1;
    }

    private function isUniqueConstraintViolation(PDOException $exception): bool
    {
        if ((string) $exception->getCode() !== '23000') {
            return false;
        }

        $driverCode = $exception->errorInfo[1] ?? null;
        return in_array((int) $driverCode, [19, 1062], true);
    }
}
