<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;

class AdminAccountController
{
    private const PAGE_SIZE = 10;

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

    public function index(): void
    {
        $admin = $this->requireAdministrator();
        if ($admin === null) {
            return;
        }

        $query = $this->app->request()->query;
        $errors = [];
        $filters = [
            'actif' => $this->inputString($query->actif ?? '', 'Filtre actif', $errors),
            'role' => $this->inputString($query->role ?? '', 'Filtre rôle', $errors),
            'date_creation_min' => $this->inputString(
                $query->date_creation_min ?? '',
                'Date minimale de création',
                $errors
            ),
            'date_creation_max' => $this->inputString(
                $query->date_creation_max ?? '',
                'Date maximale de création',
                $errors
            ),
            'date_derniere_connexion_min' => $this->inputString(
                $query->date_derniere_connexion_min ?? '',
                'Date minimale de dernière connexion',
                $errors
            ),
            'date_derniere_connexion_max' => $this->inputString(
                $query->date_derniere_connexion_max ?? '',
                'Date maximale de dernière connexion',
                $errors
            ),
        ];

        $conditions = [];
        $parameters = [];
        if ($filters['actif'] !== '') {
            if (!in_array($filters['actif'], ['0', '1'], true)) {
                $errors[] = 'Le filtre actif est invalide.';
            } else {
                $conditions[] = 'c.actif = ?';
                $parameters[] = (int) $filters['actif'];
            }
        }

        if ($filters['role'] !== '') {
            if (!$this->hasRole($filters['role'])) {
                $errors[] = 'Le rôle sélectionné est invalide.';
            } else {
                $conditions[] = 'c.`role` = ?';
                $parameters[] = $filters['role'];
            }
        }

        $createdMin = $this->dateFilter($filters['date_creation_min'], 'Date minimale de création', $errors);
        $createdMax = $this->dateFilter($filters['date_creation_max'], 'Date maximale de création', $errors);
        $loginMin = $this->dateFilter(
            $filters['date_derniere_connexion_min'],
            'Date minimale de dernière connexion',
            $errors
        );
        $loginMax = $this->dateFilter(
            $filters['date_derniere_connexion_max'],
            'Date maximale de dernière connexion',
            $errors
        );

        if ($createdMin !== null && $createdMax !== null
            && $filters['date_creation_min'] > $filters['date_creation_max']) {
            $errors[] = 'La date minimale de création doit précéder la date maximale.';
            $createdMin = null;
            $createdMax = null;
        }
        if ($loginMin !== null && $loginMax !== null
            && $filters['date_derniere_connexion_min'] > $filters['date_derniere_connexion_max']) {
            $errors[] = 'La date minimale de dernière connexion doit précéder la date maximale.';
            $loginMin = null;
            $loginMax = null;
        }

        if ($createdMin !== null) {
            $conditions[] = 'c.date_creation >= ?';
            $parameters[] = $createdMin;
        }
        if ($createdMax !== null) {
            $conditions[] = 'c.date_creation < ?';
            $parameters[] = $this->nextDayTimestamp($createdMax);
        }
        if ($loginMin !== null) {
            $conditions[] = 'c.date_derniere_connexion >= ?';
            $parameters[] = $loginMin;
        }
        if ($loginMax !== null) {
            $conditions[] = 'c.date_derniere_connexion < ?';
            $parameters[] = $this->nextDayTimestamp($loginMax);
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->db->fetchRow('SELECT COUNT(*) AS total FROM compte c' . $where, $parameters);
        $totalAccounts = (int) ($count['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalAccounts / self::PAGE_SIZE));
        $requestedPage = $this->inputString($query->page ?? '1', 'Page', $errors);
        $currentPage = ctype_digit($requestedPage) ? max(1, (int) $requestedPage) : 1;
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PAGE_SIZE;

        $accounts = $this->db->fetchAll(
            'SELECT c.id, c.utilisateur, c.nom, c.prenom, c.email, c.telephone,
                    c.`role`, r.libelle AS role_libelle, c.actif, c.date_creation,
                    c.date_derniere_connexion, cm.nom AS commune
             FROM compte c
             JOIN roles r ON r.id = c.`role`
             LEFT JOIN commune cm ON cm.id = c.commune_id'
             . $where
             . ' ORDER BY c.date_creation DESC, c.id ASC LIMIT ? OFFSET ?',
            array_merge($parameters, [self::PAGE_SIZE, $offset])
        );

        $notice = $this->session->get('admin_accounts_notice');
        $this->session->delete('admin_accounts_notice');

        $this->app->render('admin/accounts/index', array_merge([
            'accounts' => $accounts,
            'roles' => $this->roles(),
            'filters' => $filters,
            'errors' => $errors,
            'notice' => is_string($notice) ? $notice : null,
            'total_accounts' => $totalAccounts,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'base_url' => $this->config->baseUrl(),
            'wideMain' => true,
        ], $this->layoutData()));
    }

    public function newForm(): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }

        $this->renderForm('create', null, $this->emptyValues(), [], false);
    }

    public function create(): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page.');
            return;
        }

        $request = $this->app->request()->data;
        $errors = [];
        $values = [
            'nom' => $this->inputString($request->nom ?? '', 'Nom', $errors),
            'prenom' => $this->inputString($request->prenom ?? '', 'Prénom', $errors),
            'utilisateur' => $this->inputString($request->utilisateur ?? '', 'Nom d’utilisateur', $errors),
            'email' => $this->inputString($request->email ?? '', 'E-mail', $errors),
            'telephone' => $this->inputString($request->telephone ?? '', 'Téléphone', $errors),
            'commune_id' => $this->inputString($request->commune_id ?? '', 'Commune', $errors),
            'role' => $this->inputString($request->role ?? '', 'Rôle', $errors),
        ];
        $password = $this->inputString($request->mdp ?? '', 'Mot de passe', $errors);
        $confirmation = $this->inputString(
            $request->mdp_confirmation ?? '',
            'Confirmation du mot de passe',
            $errors
        );
        $errors = array_merge(
            $errors,
            $this->validateAccountValues($values, true),
            $this->validatePassword($password, $confirmation, true)
        );

        if ($errors !== []) {
            $this->renderForm('create', null, $values, $errors, false);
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
                    $values['role'],
                    $values['commune_id'] === '' ? null : $values['commune_id'],
                ]
            );
        } catch (PDOException $exception) {
            if (!$this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }
            $this->renderForm(
                'create',
                null,
                $values,
                ['Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).'],
                false
            );
            return;
        }

        $this->session->set('admin_accounts_notice', 'Le compte a été créé.');
        $this->app->redirect($this->accountsUrl());
    }

    public function editForm(string $id): void
    {
        $admin = $this->requireAdministrator();
        if ($admin === null) {
            return;
        }

        $account = $this->findAccount($id);
        if ($account === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $this->renderForm(
            'edit',
            $account,
            $this->valuesFromAccount($account),
            [],
            (string) $admin['id'] === $id
        );
    }

    public function update(string $id): void
    {
        $admin = $this->requireAdministrator();
        if ($admin === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page.');
            return;
        }

        $account = $this->findAccount($id);
        if ($account === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $isSelf = (string) $admin['id'] === $id;
        $request = $this->app->request()->data;
        $errors = [];
        $values = $this->valuesFromAccount($account);
        if ($isSelf) {
            $role = $this->inputString($request->role ?? $account['role'], 'Rôle', $errors);
            $active = $this->inputString($request->actif ?? (string) $account['actif'], 'État', $errors);
            if ($role !== (string) $account['role'] || $active !== (string) $account['actif']) {
                $errors[] = 'Vous ne pouvez pas désactiver votre compte ni modifier votre propre rôle.';
            }
        } else {
            $values['role'] = $this->inputString($request->role ?? '', 'Rôle', $errors);
            $values['actif'] = $this->inputString($request->actif ?? '', 'État', $errors);
            $values['commune_id'] = $this->inputString(
                $request->commune_id ?? $account['commune_id'] ?? '',
                'Commune',
                $errors
            );
            if (!$this->hasRole($values['role'])) {
                $errors[] = 'Le rôle sélectionné est invalide.';
            }
            if (!in_array($values['actif'], ['0', '1'], true)) {
                $errors[] = 'L’état du compte est invalide.';
            }
            $errors = array_merge(
                $errors,
                $this->validateRoleCommune($values['role'], $values['commune_id'])
            );
        }

        $password = $this->inputString($request->mdp ?? '', 'Mot de passe', $errors);
        $confirmation = $this->inputString(
            $request->mdp_confirmation ?? '',
            'Confirmation du mot de passe',
            $errors
        );
        $errors = array_merge($errors, $this->validatePassword($password, $confirmation, false));

        if ($errors !== []) {
            $this->renderForm('edit', $account, $values, $errors, $isSelf);
            return;
        }

        if ($isSelf) {
            if ($password !== '') {
                $this->db->runQuery(
                    'UPDATE compte SET mdp_hash = ? WHERE id = ?',
                    [password_hash($password, PASSWORD_DEFAULT), $id]
                );
            }
        } elseif ($password === '') {
            $this->db->runQuery(
                'UPDATE compte SET `role` = ?, actif = ?, commune_id = ? WHERE id = ?',
                [
                    $values['role'],
                    (int) $values['actif'],
                    $values['commune_id'] === '' ? null : $values['commune_id'],
                    $id,
                ]
            );
        } else {
            $this->db->runQuery(
                'UPDATE compte SET `role` = ?, actif = ?, commune_id = ?, mdp_hash = ? WHERE id = ?',
                [
                    $values['role'],
                    (int) $values['actif'],
                    $values['commune_id'] === '' ? null : $values['commune_id'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $id,
                ]
            );
        }

        $this->session->set('admin_accounts_notice', 'Le compte a été modifié.');
        $this->app->redirect($this->accountsUrl());
    }

    private function requireAdministrator(): ?Collection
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
     * @param array<string,string> $values
     * @return array<int,string>
     */
    private function validateAccountValues(array $values, bool $isCreate): array
    {
        $errors = [];
        if ($values['nom'] === '' || $values['prenom'] === '' || $values['utilisateur'] === '') {
            $errors[] = 'Veuillez remplir le nom, le prénom et le nom d’utilisateur.';
        }

        foreach ([
            'nom' => 100,
            'prenom' => 100,
            'utilisateur' => 64,
            'email' => 254,
            'telephone' => 32,
        ] as $field => $maximum) {
            if (!$this->isWithinLength($values[$field], $maximum)) {
                $errors[] = 'Un ou plusieurs champs dépassent la longueur autorisée.';
                break;
            }
        }

        if ($values['email'] !== '' && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'L’adresse e-mail n’est pas valide.';
        }
        if (!$this->hasRole($values['role'])) {
            $errors[] = 'Le rôle sélectionné est invalide.';
        }
        $errors = array_merge(
            $errors,
            $this->validateRoleCommune($values['role'], $values['commune_id'])
        );

        if ($isCreate) {
            $duplicateUsername = $this->db->fetchRow(
                'SELECT id FROM compte WHERE utilisateur = ?',
                [$values['utilisateur']]
            );
            $duplicateEmail = $values['email'] === ''
                ? null
                : $this->db->fetchRow('SELECT id FROM compte WHERE email = ?', [$values['email']]);
            if ($duplicateUsername !== null || $duplicateEmail !== null) {
                $errors[] = 'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).';
            }
        }

        return $errors;
    }

    /**
     * @return array<int,string>
     */
    private function validateRoleCommune(string $role, string $communeId): array
    {
        $errors = [];
        if (in_array($role, ['gestionnaire', 'administrateur'], true) && $communeId === '') {
            $errors[] = 'Une commune est obligatoire pour ce rôle.';
        }
        if (
            $communeId !== ''
            && $this->db->fetchRow('SELECT id FROM commune WHERE id = ?', [$communeId]) === null
        ) {
            $errors[] = 'La commune sélectionnée est invalide.';
        }
        return $errors;
    }

    /**
     * @return array<int,string>
     */
    private function validatePassword(string $password, string $confirmation, bool $required): array
    {
        if ($password === '') {
            if ($confirmation !== '') {
                return ['Les mots de passe ne correspondent pas.'];
            }
            return $required ? ['Veuillez définir un mot de passe.'] : [];
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            return ['Le mot de passe doit contenir entre 12 et 72 octets.'];
        }
        if ($password !== $confirmation) {
            return ['Les mots de passe ne correspondent pas.'];
        }
        return [];
    }

    /**
     * @return array<string,string>
     */
    private function emptyValues(): array
    {
        return [
            'nom' => '',
            'prenom' => '',
            'utilisateur' => '',
            'email' => '',
            'telephone' => '',
            'commune_id' => '',
            'role' => 'citoyen',
            'actif' => '1',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function valuesFromAccount(Collection $account): array
    {
        $values = $this->emptyValues();
        foreach (['nom', 'prenom', 'utilisateur', 'email', 'telephone', 'commune_id', 'role'] as $field) {
            $values[$field] = (string) ($account[$field] ?? '');
        }
        $values['actif'] = (string) $account['actif'];
        return $values;
    }

    /**
     * @param array<string,string> $values
     * @param array<int,string> $errors
     */
    private function renderForm(
        string $mode,
        ?Collection $account,
        array $values,
        array $errors,
        bool $isSelf
    ): void {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('admin_accounts_csrf', $csrfToken);
        $this->app->render('admin/accounts/form', array_merge([
            'mode' => $mode,
            'account' => $account,
            'values' => $values,
            'errors' => $errors,
            'isSelf' => $isSelf,
            'csrfToken' => $csrfToken,
            'roles' => $this->roles(),
            'communes' => $this->db->fetchAll('SELECT id, nom FROM commune ORDER BY nom COLLATE NOCASE'),
            'base_url' => $this->config->baseUrl(),
            'wideMain' => true,
        ], $this->layoutData()));
    }

    private function findAccount(string $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT c.id, c.utilisateur, c.nom, c.prenom, c.email, c.telephone,
                    c.`role`, r.libelle AS role_libelle, c.commune_id,
                    cm.nom AS commune, c.actif, c.date_creation, c.date_derniere_connexion
             FROM compte c
             JOIN roles r ON r.id = c.`role`
             LEFT JOIN commune cm ON cm.id = c.commune_id
             WHERE c.id = ?',
            [$id]
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    private function roles(): array
    {
        return $this->db->fetchAll('SELECT id, libelle FROM roles ORDER BY libelle COLLATE NOCASE');
    }

    private function hasRole(string $role): bool
    {
        return $role !== ''
            && $this->db->fetchRow('SELECT id FROM roles WHERE id = ?', [$role]) !== null;
    }

    private function hasValidCsrfToken(): bool
    {
        $providedValue = $this->app->request()->data->csrf_token ?? '';
        $provided = is_string($providedValue) ? $providedValue : '';
        $expected = (string) $this->session->get('admin_accounts_csrf', '');
        $this->session->delete('admin_accounts_csrf');
        return $expected !== '' && hash_equals($expected, $provided);
    }

    /**
     * @param array<int,string> $errors
     */
    private function inputString(mixed $value, string $label, array &$errors): string
    {
        if ($value === null) {
            return '';
        }
        if (!is_scalar($value)) {
            $errors[] = $label . ' est invalide.';
            return '';
        }
        return trim((string) $value);
    }

    /**
     * @param array<int,string> $errors
     */
    private function dateFilter(string $value, string $label, array &$errors): ?int
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            $errors[] = $label . ' est invalide.';
            return null;
        }

        return $date->getTimestamp();
    }

    private function nextDayTimestamp(int $timestamp): int
    {
        return (new DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->modify('+1 day')
            ->getTimestamp();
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

    /**
     * @return array<string,mixed>
     */
    private function layoutData(): array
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

    private function accountsUrl(): string
    {
        return $this->config->baseUrl() . 'admin/comptes';
    }
}
