<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

class SettingsController
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function index(): void
    {
        $user = $this->session->get('auth_user');
        $logoutToken = (string) $this->session->get('logout_csrf', '');
        if (is_array($user) && $logoutToken === '') {
            $logoutToken = bin2hex(random_bytes(32));
            $this->session->set('logout_csrf', $logoutToken);
        }
        $this->app->render('settings/index', [
            'auth_user' => is_array($user) ? $user : null,
            'logout_csrf' => $logoutToken,
        ]);
    }
}
