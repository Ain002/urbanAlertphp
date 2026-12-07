<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

class RoleTestController
{
    private const ROLES = [
        'citoyen',
        'consultant',
        'gestionnaire',
        'administrateur',
        'prestataire',
    ];

    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function show(string $role): void
    {
        if (!in_array($role, self::ROLES, true)) {
            $this->app->halt(404, 'Page de test introuvable.');
            return;
        }

        $user = $this->session->get('auth_user');
        if (!is_array($user)) {
            $this->app->redirect('/connexion');
            return;
        }

        if (($user['role'] ?? null) !== $role) {
            $this->app->halt(403, 'Accès refusé pour ce rôle.');
            return;
        }

        $this->app->render('auth/role-test', [
            'user' => $user,
            'role' => $role,
        ]);
    }
}
