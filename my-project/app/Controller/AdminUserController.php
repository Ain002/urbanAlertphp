<?php

declare(strict_types=1);

namespace App\Controller;

use InvalidArgumentException;

final class AdminUserController extends BaseGrossisteController
{
    public function index(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $query = $this->app->request()->query->getData();
        $search = trim($this->stringValue($query, 'q'));
        $role = $this->stringValue($query, 'role_id');
        $active = $this->stringValue($query, 'active');
        $error = '';
        if (strlen($search) > 100) {
            $search = '';
            $error = 'La recherche est limitée à 100 caractères.';
        }
        $roleId = null;
        if ($role !== '') {
            $parsedRole = filter_var($role, FILTER_VALIDATE_INT);
            $allowedRoleIds = array_map('intval', array_column($this->grossiste->adminRoles(), 'id'));
            if ($parsedRole === false || !in_array($parsedRole, $allowedRoleIds, true)) {
                $error = 'Filtre de rôle invalide.';
                $role = '';
            } else {
                $roleId = $parsedRole;
            }
        }
        if (!in_array($active, ['', '0', '1'], true)) {
            $error = 'Filtre d’état invalide.';
            $active = '';
        }
        $page = filter_var($this->stringValue($query, 'page'), FILTER_VALIDATE_INT);
        $page = $page === false || $page === null || $page < 1 ? 1 : $page;
        $filters = ['q' => $search, 'role_id' => $role, 'active' => $active];
        $result = $this->grossiste->adminUserPage(
            $search,
            $roleId,
            $active === '' ? null : $active === '1',
            $page
        );

        $this->renderPage('admin_users', array_merge($result, [
            'title' => 'Utilisateurs',
            'roles' => $this->grossiste->adminRoles(),
            'filters' => $filters,
            'pagination_query' => http_build_query($filters, '', '&', PHP_QUERY_RFC3986),
            'error' => $error,
        ]));
    }

    public function createForm(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->renderForm(null, ['role_id' => '2']);
    }

    /**
     * @param string|int $id
     */
    public function editForm($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $userId = (int) $id;
        $user = $this->grossiste->adminUser($userId);
        if ($user === null) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $this->renderForm($userId, [
            'name' => (string) $user['nom'],
            'email' => (string) $user['email'],
            'role_id' => (string) $user['role_id'],
            'active' => (int) $user['actif'] === 1,
        ]);
    }

    public function create(): void
    {
        $this->save(null);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $this->save((int) $id);
    }

    private function save(?int $userId): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }
        $data = $this->postData();
        $this->checkCsrf($data);
        $form = [
            'name' => $this->stringValue($data, 'name'),
            'email' => $this->stringValue($data, 'email'),
            'role_id' => $this->stringValue($data, 'role_id'),
            'active' => $this->stringValue($data, 'active') === '1',
        ];
        try {
            $roleId = $this->submittedInteger($data, 'role_id', 'rôle');
            if ($userId === null) {
                $this->grossiste->createManagedUser(
                    $form['name'],
                    $form['email'],
                    $this->stringValue($data, 'password'),
                    $roleId
                );
            } else {
                $this->grossiste->updateManagedUser(
                    $userId,
                    (int) $admin['id'],
                    $form['name'],
                    $form['email'],
                    $roleId,
                    $form['active'],
                    $this->stringValue($data, 'password')
                );
            }
        } catch (InvalidArgumentException $exception) {
            if ($userId !== null && $this->grossiste->adminUser($userId) === null) {
                $this->app->halt(404, 'Utilisateur introuvable.');
                return;
            }
            $this->renderForm($userId, $form, $exception->getMessage());
            return;
        }

        $this->flash($userId === null ? 'Utilisateur créé.' : 'Utilisateur mis à jour.');
        $this->app->redirect($this->path('/admin/utilisateurs'));
    }

    /**
     * @param array<string,mixed> $form
     */
    private function renderForm(?int $userId, array $form, string $error = ''): void
    {
        $this->renderPage('admin_user_form', [
            'title' => $userId === null ? 'Créer un utilisateur' : 'Modifier un utilisateur',
            'form' => $form,
            'roles' => $this->grossiste->adminRoles(),
            'user_id' => $userId,
            'form_action' => $this->path($userId === null
                ? '/admin/utilisateurs/ajouter'
                : '/admin/utilisateurs/' . $userId . '/modifier'),
            'error' => $error,
        ]);
    }
}
