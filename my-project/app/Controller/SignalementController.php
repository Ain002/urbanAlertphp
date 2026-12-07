<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Commune;
use App\Model\Probleme;
use App\Model\Signalement;
use App\Model\TypeProbleme;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class SignalementController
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

    public function newForm(): void
    {
        if (!$this->requireCitizen()) {
            return;
        }

        $this->renderForm();
    }

    public function create(): void
    {
        if (!$this->requireCitizen()) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page.');
            return;
        }

        $values = $this->readFormValues();
        $error = $this->validateFormValues($values);
        if ($error !== null) {
            $this->renderForm($values, $error);
            return;
        }

        $user = $this->session->get('auth_user');
        $this->saveSignalement($values, (string) $user['id']);

        $this->session->set('signalement_success', 'Signalement enregistré.');
        $this->app->redirect('/signalement/nouveau');
    }

    private function hasValidCsrfToken(): bool
    {
        $requestToken = (string) ($this->app->request()->data->csrf_token ?? '');
        $sessionToken = (string) $this->session->get('csrf_token', '');
        $this->session->delete('csrf_token');

        return $sessionToken !== '' && hash_equals($sessionToken, $requestToken);
    }

    private function readFormValues(): array
    {
        $request = $this->app->request()->data;

        return [
            'commune_id' => trim((string) ($request->commune_id ?? '')),
            'type_probleme_code' => trim((string) ($request->type_probleme_code ?? '')),
            'latitude' => trim((string) ($request->latitude ?? '')),
            'longitude' => trim((string) ($request->longitude ?? '')),
            'description' => trim((string) ($request->description ?? '')),
        ];
    }

    private function validateFormValues(array $values): ?string
    {
        if ($values['commune_id'] === '' || $values['type_probleme_code'] === '') {
            return 'Choisissez une commune et un type de problème.';
        }

        if (!$this->hasValidCoordinates($values)) {
            return 'Saisissez des coordonnées valides.';
        }

        $communeExists = (new Commune($this->db))->existsById($values['commune_id']);
        $typeExists = (new TypeProbleme($this->db))->existsByCode($values['type_probleme_code']);

        if (!$communeExists || !$typeExists) {
            return 'La commune ou le type choisi n’existe plus. Rechargez le formulaire.';
        }

        return null;
    }

    private function hasValidCoordinates(array $values): bool
    {
        $latitude = filter_var($values['latitude'], FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($values['longitude'], FILTER_VALIDATE_FLOAT);

        return $latitude !== false && $latitude >= -90 && $latitude <= 90
            && $longitude !== false && $longitude >= -180 && $longitude <= 180;
    }

    private function saveSignalement(array $values, string $authorId): void
    {
        $problemId = bin2hex(random_bytes(16));
        $reportId = bin2hex(random_bytes(16));
        $latitude = (float) $values['latitude'];
        $longitude = (float) $values['longitude'];

        $this->db->beginTransaction();
        try {
            (new Probleme($this->db))->copyFrom([
                'id' => $problemId,
                'commune_id' => $values['commune_id'],
                'type_probleme_code' => $values['type_probleme_code'],
                'latitude' => $latitude,
                'longitude' => $longitude,
            ])->insert();

            (new Signalement($this->db))->copyFrom([
                'id' => $reportId,
                'probleme_id' => $problemId,
                'auteur_id' => $authorId,
                'type_probleme_code' => $values['type_probleme_code'],
                'description' => $values['description'] !== '' ? $values['description'] : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ])->insert();

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    private function requireCitizen(): bool
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user)) {
            $this->app->redirect('/connexion');
            return false;
        }

        if (($user['role'] ?? null) !== 'citoyen') {
            $this->app->halt(403, 'Seuls les citoyens peuvent créer un signalement.');
            return false;
        }

        return true;
    }

    private function renderForm(array $values = [], ?string $error = null): void
    {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $success = $this->session->get('signalement_success');
        $this->session->delete('signalement_success');

        $this->app->render('signalement/new', [
            'csrfToken' => $csrfToken,
            'communes' => (new Commune($this->db))->orderByColumn('nom')->findAll(),
            'typesProblemes' => (new TypeProbleme($this->db))->orderByColumn('libelle')->findAll(),
            'values' => $values,
            'error' => $error,
            'success' => $success,
        ]);
    }
}
