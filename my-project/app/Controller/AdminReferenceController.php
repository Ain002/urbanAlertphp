<?php

declare(strict_types=1);

namespace App\Controller;

use flight\util\Collection;
use PDOException;

class AdminReferenceController extends AdminController
{
    private const PAGE_SIZE = 10;

    public function index(string $type): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }

        $resource = $this->resource($type);
        if ($resource === null) {
            $this->app->halt(404, 'Référentiel introuvable.');
            return;
        }

        $query = $this->app->request()->query;
        $errors = [];
        $search = $this->inputString($query->q ?? '', 'Recherche', $errors);
        $finalFilter = $resource['has_final_filter']
            ? $this->inputString($query->est_final ?? '', 'Filtre final', $errors)
            : '';
        $filters = ['q' => $search, 'est_final' => $finalFilter];

        $conditions = [];
        $parameters = [];
        if ($search !== '') {
            $searchConditions = [];
            foreach ($resource['search_columns'] as $column) {
                $searchConditions[] = 'LOWER(' . $column . ') LIKE LOWER(?)';
                $parameters[] = '%' . $search . '%';
            }
            $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
        }
        if ($finalFilter !== '') {
            if (!in_array($finalFilter, ['0', '1'], true)) {
                $errors[] = 'Le filtre de statut final est invalide.';
            } else {
                $conditions[] = 'est_final = ?';
                $parameters[] = (int) $finalFilter;
            }
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM ' . $resource['table'] . $where,
            $parameters
        );
        $totalItems = (int) ($count['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalItems / self::PAGE_SIZE));
        $requestedPage = $this->inputString($query->page ?? '1', 'Page', $errors);
        $currentPage = ctype_digit($requestedPage) ? max(1, (int) $requestedPage) : 1;
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PAGE_SIZE;

        $records = $this->db->fetchAll(
            'SELECT * FROM ' . $resource['table'] . $where
            . ' ORDER BY ' . $resource['order_by'] . ' LIMIT ? OFFSET ?',
            array_merge($parameters, [self::PAGE_SIZE, $offset])
        );

        $notice = $this->session->get('admin_reference_notice');
        $this->session->delete('admin_reference_notice');
        $this->app->render('admin/references/index', array_merge([
            'type' => $type,
            'resource' => $resource,
            'records' => $records,
            'filters' => $filters,
            'errors' => $errors,
            'notice' => is_string($notice) ? $notice : null,
            'total_items' => $totalItems,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'base_url' => $this->config->baseUrl(),
            'wideMain' => true,
        ], $this->layoutData()));
    }

    public function newForm(string $type): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }
        if ($this->resource($type) === null) {
            $this->app->halt(404, 'Référentiel introuvable.');
            return;
        }

        $this->renderForm($type, 'create', null, $this->defaultValues($type), []);
    }

    public function create(string $type): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }
        $resource = $this->resource($type);
        if ($resource === null) {
            $this->app->halt(404, 'Référentiel introuvable.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page.');
            return;
        }

        $errors = [];
        $values = $this->readValues($type, $this->app->request()->data, true, $errors);
        $errors = array_merge($errors, $this->validateValues($type, $values, true, null));
        if ($errors !== []) {
            $this->renderForm($type, 'create', null, $values, $errors);
            return;
        }

        try {
            if ($type === 'communes') {
                $this->db->runQuery(
                    'INSERT INTO commune (id, nom, devise) VALUES (?, ?, ?)',
                    [bin2hex(random_bytes(16)), $values['nom'], $values['devise']]
                );
            } elseif ($type === 'types-problemes') {
                $this->db->runQuery(
                    'INSERT INTO type_probleme (code, libelle) VALUES (?, ?)',
                    [$values['code'], $values['libelle']]
                );
            } else {
                $this->db->runQuery(
                    'INSERT INTO statut_probleme (code, libelle, ordre, est_final) VALUES (?, ?, ?, ?)',
                    [$values['code'], $values['libelle'], (int) $values['ordre'], (int) $values['est_final']]
                );
            }
        } catch (PDOException $exception) {
            if (!$this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }
            $this->renderForm(
                $type,
                'create',
                null,
                $values,
                ['Le code ou l’ordre saisi est déjà utilisé.']
            );
            return;
        }

        $this->session->set('admin_reference_notice', $resource['singular'] . ' ajouté(e).');
        $this->app->redirect($this->resourceUrl($type));
    }

    public function editForm(string $type, string $key): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }
        $resource = $this->resource($type);
        if ($resource === null) {
            $this->app->halt(404, 'Référentiel introuvable.');
            return;
        }

        $record = $this->findRecord($resource, $key);
        if ($record === null) {
            $this->app->halt(404, 'Élément introuvable.');
            return;
        }

        $this->renderForm($type, 'edit', $record, $this->valuesFromRecord($type, $record), []);
    }

    public function update(string $type, string $key): void
    {
        if ($this->requireAdministrator() === null) {
            return;
        }
        $resource = $this->resource($type);
        if ($resource === null) {
            $this->app->halt(404, 'Référentiel introuvable.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page.');
            return;
        }

        $record = $this->findRecord($resource, $key);
        if ($record === null) {
            $this->app->halt(404, 'Élément introuvable.');
            return;
        }

        $errors = [];
        $values = $this->readValues($type, $this->app->request()->data, false, $errors);
        $errors = array_merge($errors, $this->validateValues($type, $values, false, $key));
        if ($errors !== []) {
            $this->renderForm($type, 'edit', $record, $values, $errors);
            return;
        }

        if ($type === 'communes') {
            $this->db->runQuery(
                'UPDATE commune SET nom = ?, devise = ? WHERE id = ?',
                [$values['nom'], $values['devise'], $key]
            );
        } elseif ($type === 'types-problemes') {
            $this->db->runQuery(
                'UPDATE type_probleme SET libelle = ? WHERE code = ?',
                [$values['libelle'], $key]
            );
        } else {
            $this->db->runQuery(
                'UPDATE statut_probleme SET libelle = ?, ordre = ?, est_final = ? WHERE code = ?',
                [$values['libelle'], (int) $values['ordre'], (int) $values['est_final'], $key]
            );
        }

        $this->session->set('admin_reference_notice', $resource['singular'] . ' modifié(e).');
        $this->app->redirect($this->resourceUrl($type));
    }

    /**
     * @return array{title:string,singular:string,table:string,key:string,search_columns:array<int,string>,order_by:string,has_final_filter:bool}|null
     */
    private function resource(string $type): ?array
    {
        $resources = [
            'communes' => [
                'title' => 'Communes',
                'singular' => 'Commune',
                'table' => 'commune',
                'key' => 'id',
                'search_columns' => ['nom', 'devise'],
                'order_by' => 'nom COLLATE NOCASE, id',
                'has_final_filter' => false,
            ],
            'types-problemes' => [
                'title' => 'Types de problème',
                'singular' => 'Type de problème',
                'table' => 'type_probleme',
                'key' => 'code',
                'search_columns' => ['code', 'libelle'],
                'order_by' => 'libelle COLLATE NOCASE, code',
                'has_final_filter' => false,
            ],
            'statuts' => [
                'title' => 'Statuts',
                'singular' => 'Statut',
                'table' => 'statut_probleme',
                'key' => 'code',
                'search_columns' => ['code', 'libelle'],
                'order_by' => 'ordre, code',
                'has_final_filter' => true,
            ],
        ];

        return $resources[$type] ?? null;
    }

    /**
     * @param Collection $request
     * @param array<int,string> $errors
     * @return array<string,string>
     */
    private function readValues(string $type, Collection $request, bool $isCreate, array &$errors): array
    {
        if ($type === 'communes') {
            return [
                'nom' => $this->inputString($request['nom'] ?? '', 'Nom', $errors),
                'devise' => $this->inputString($request['devise'] ?? '', 'Devise', $errors),
            ];
        }

        if ($type === 'types-problemes') {
            $values = [
                'libelle' => $this->inputString($request['libelle'] ?? '', 'Libellé', $errors),
            ];
            if ($isCreate) {
                $values['code'] = $this->inputString($request['code'] ?? '', 'Code', $errors);
            }
            return $values;
        }

        $values = [
            'libelle' => $this->inputString($request['libelle'] ?? '', 'Libellé', $errors),
            'ordre' => $this->inputString($request['ordre'] ?? '', 'Ordre', $errors),
            'est_final' => $this->inputString($request['est_final'] ?? '', 'Statut final', $errors),
        ];
        if ($isCreate) {
            $values['code'] = $this->inputString($request['code'] ?? '', 'Code', $errors);
        }
        return $values;
    }

    /**
     * @param array<string,string> $values
     * @return array<int,string>
     */
    private function validateValues(string $type, array $values, bool $isCreate, ?string $key): array
    {
        $errors = [];
        if ($type === 'communes') {
            if ($values['nom'] === '' || $values['devise'] === '') {
                $errors[] = 'Veuillez renseigner le nom et la devise.';
            }
            if (!$this->isWithinLength($values['nom'], 100) || !$this->isWithinLength($values['devise'], 10)) {
                $errors[] = 'Le nom ou la devise dépasse la longueur autorisée.';
            }
            return $errors;
        }

        if ($isCreate && !$this->isValidCode($values['code'] ?? '')) {
            $errors[] = 'Le code doit commencer par une lettre minuscule et ne contenir que des lettres, chiffres, tirets ou tirets bas.';
        }
        if ($values['libelle'] === '') {
            $errors[] = 'Veuillez renseigner le libellé.';
        } elseif (!$this->isWithinLength($values['libelle'], 100)) {
            $errors[] = 'Le libellé dépasse la longueur autorisée.';
        }

        if ($isCreate && isset($values['code'])) {
            $resource = $this->resource($type);
            if (
                $resource !== null
                && $this->db->fetchRow(
                    'SELECT ' . $resource['key'] . ' FROM ' . $resource['table'] . ' WHERE ' . $resource['key'] . ' = ?',
                    [$values['code']]
                ) !== null
            ) {
                $errors[] = 'Ce code est déjà utilisé.';
            }
        }

        if ($type === 'statuts') {
            if (
                !ctype_digit($values['ordre'])
                || (int) $values['ordre'] < 1
                || (int) $values['ordre'] > 2147483647
            ) {
                $errors[] = 'L’ordre doit être un entier positif.';
            } else {
                $sql = 'SELECT code FROM statut_probleme WHERE ordre = ?';
                $parameters = [(int) $values['ordre']];
                if ($key !== null) {
                    $sql .= ' AND code <> ?';
                    $parameters[] = $key;
                }
                if ($this->db->fetchRow($sql, $parameters) !== null) {
                    $errors[] = 'Cet ordre est déjà utilisé par un autre statut.';
                }
            }
            if (!in_array($values['est_final'], ['0', '1'], true)) {
                $errors[] = 'Veuillez choisir si ce statut est final.';
            }
        }

        return $errors;
    }

    /**
     * @return array<string,string>
     */
    private function defaultValues(string $type): array
    {
        if ($type === 'communes') {
            return ['nom' => '', 'devise' => 'MGA'];
        }
        if ($type === 'types-problemes') {
            return ['code' => '', 'libelle' => ''];
        }

        $nextOrder = (int) $this->db->fetchField(
            'SELECT COALESCE(MAX(ordre), 0) + 1 FROM statut_probleme'
        );
        return ['code' => '', 'libelle' => '', 'ordre' => (string) $nextOrder, 'est_final' => '0'];
    }

    /**
     * @return array<string,string>
     */
    private function valuesFromRecord(string $type, Collection $record): array
    {
        if ($type === 'communes') {
            return ['nom' => (string) $record['nom'], 'devise' => (string) $record['devise']];
        }
        if ($type === 'types-problemes') {
            return ['libelle' => (string) $record['libelle']];
        }
        return [
            'libelle' => (string) $record['libelle'],
            'ordre' => (string) $record['ordre'],
            'est_final' => (string) $record['est_final'],
        ];
    }

    /**
     * @param array<string,string> $values
     * @param array<int,string> $errors
     */
    private function renderForm(
        string $type,
        string $mode,
        ?Collection $record,
        array $values,
        array $errors
    ): void {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('admin_references_csrf', $csrfToken);
        $resource = $this->resource($type);
        if ($resource === null) {
            $this->app->halt(404, 'Référentiel introuvable.');
            return;
        }

        $this->app->render('admin/references/form', array_merge([
            'type' => $type,
            'mode' => $mode,
            'resource' => $resource,
            'record' => $record,
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $csrfToken,
            'base_url' => $this->config->baseUrl(),
            'wideMain' => true,
        ], $this->layoutData()));
    }

    /**
     * @param array{title:string,singular:string,table:string,key:string,search_columns:array<int,string>,order_by:string,has_final_filter:bool} $resource
     */
    private function findRecord(array $resource, string $key): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT * FROM ' . $resource['table'] . ' WHERE ' . $resource['key'] . ' = ?',
            [$key]
        );
    }

    private function hasValidCsrfToken(): bool
    {
        $providedValue = $this->app->request()->data->csrf_token ?? '';
        $provided = is_string($providedValue) ? $providedValue : '';
        $expected = (string) $this->session->get('admin_references_csrf', '');
        $this->session->delete('admin_references_csrf');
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

    private function isValidCode(string $code): bool
    {
        return preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $code) === 1;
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

    private function resourceUrl(string $type): string
    {
        return $this->config->baseUrl() . 'admin/' . rawurlencode($type);
    }
}
