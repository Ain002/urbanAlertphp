<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

abstract class AdminController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Session $session;
    protected Config $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    protected function requireAdministrator(): ?Collection
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user) || !isset($user['id'])) {
            $this->app->redirect($this->config->baseUrl() . 'connexion');
            return null;
        }

        $account = $this->db->fetchRow(
            'SELECT id, `role`, actif FROM compte WHERE id = ?',
            [(string) $user['id']]
        );
        if ($account === null || (int) $account['actif'] !== 1) {
            $this->session->delete('auth_user');
            $this->session->delete('logout_csrf');
            $this->session->regenerate(true);
            $this->app->redirect($this->config->baseUrl() . 'connexion');
            return null;
        }
        if ((string) $account['role'] !== 'administrateur') {
            $this->app->halt(403, 'Accès réservé aux administrateurs.');
            return null;
        }

        $user['role'] = (string) $account['role'];
        $this->session->set('auth_user', $user);
        return $account;
    }

    /**
     * @return array<string,mixed>
     */
    protected function layoutData(): array
    {
        $user = $this->session->get('auth_user');
        $logoutToken = (string) $this->session->get('logout_csrf', '');
        if (is_array($user) && $logoutToken === '') {
            $logoutToken = bin2hex(random_bytes(32));
            $this->session->set('logout_csrf', $logoutToken);
        }

        return [
            'auth_user' => is_array($user) ? $user : null,
            'logout_csrf' => $logoutToken,
        ];
    }
}
