<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Commune;
use App\Model\Probleme;
use App\Model\Signalement;
use App\Model\TypeProbleme;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\UploadedFile;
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
        $files = $this->app->request()->getUploadedFiles();
        $photo = $files['photo'] ?? null;
        if ($photo instanceof UploadedFile && $photo->getError() === UPLOAD_ERR_NO_FILE) {
            $photo = null;
        }
        if ($error === null && $photo !== null && (!$photo instanceof UploadedFile || $this->validatePhoto($photo) !== null)) {
            $error = $photo instanceof UploadedFile
                ? $this->validatePhoto($photo)
                : 'Photo invalide.';
        }
        if ($error !== null) {
            $this->renderForm($values, $error);
            return;
        }

        $user = $this->session->get('auth_user');
        $this->saveSignalement($values, (string) $user['id'], $photo instanceof UploadedFile ? $photo : null);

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

    /** @return array<string, mixed> */
    private function readFormValues(): array
    {
        $request = $this->app->request()->data;
        $typeCodes = $request->type_probleme_codes ?? [];
        if (is_array($typeCodes)) {
            foreach ($typeCodes as $typeCode) {
                if (!is_string($typeCode)) {
                    $typeCodes = [];
                    break;
                }
            }
        } else {
            $typeCodes = [];
        }

        return [
            'commune_id' => trim((string) ($request->commune_id ?? '')),
            'type_probleme_codes' => array_values(array_map(
                static fn (string $typeCode): string => trim($typeCode),
                $typeCodes
            )),
            'latitude' => trim((string) ($request->latitude ?? '')),
            'longitude' => trim((string) ($request->longitude ?? '')),
            'description' => trim((string) ($request->description ?? '')),
        ];
    }

    /** @param array<string, mixed> $values */
    private function validateFormValues(array $values): ?string
    {
        if (
            $values['commune_id'] === ''
            || !is_array($values['type_probleme_codes'])
            || $values['type_probleme_codes'] === []
        ) {
            return 'Choisissez une commune et ajoutez au moins un problème.';
        }

        if (!$this->hasValidCoordinates($values)) {
            return 'Saisissez des coordonnées valides.';
        }

        $communeExists = (new Commune($this->db))->existsById($values['commune_id']);
        $typeModel = new TypeProbleme($this->db);
        $typeExists = true;
        foreach ($values['type_probleme_codes'] as $typeCode) {
            if (!is_string($typeCode) || $typeCode === '') {
                return 'Choisissez un type de problème pour chaque problème ajouté.';
            }
            if (!$typeModel->existsByCode($typeCode)) {
                $typeExists = false;
                break;
            }
        }

        if (!$communeExists || !$typeExists) {
            return 'La commune ou un type choisi n’existe plus. Rechargez le formulaire.';
        }

        return null;
    }

    /** @param array<string, mixed> $values */
    private function hasValidCoordinates(array $values): bool
    {
        $latitude = filter_var($values['latitude'], FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($values['longitude'], FILTER_VALIDATE_FLOAT);

        return $latitude !== false && $latitude >= -90 && $latitude <= 90
            && $longitude !== false && $longitude >= -180 && $longitude <= 180;
    }

    /** @param array<string, mixed> $values */
    private function saveSignalement(array $values, string $authorId, ?UploadedFile $photo): void
    {
        $typeCodes = $values['type_probleme_codes'];
        $problemIds = [];
        foreach ($typeCodes as $typeCode) {
            $problemIds[] = bin2hex(random_bytes(16));
        }
        $reportId = bin2hex(random_bytes(16));
        $latitude = (float) $values['latitude'];
        $longitude = (float) $values['longitude'];

        $storedPhoto = null;
        $this->db->beginTransaction();
        try {
            foreach ($typeCodes as $index => $typeCode) {
                (new Probleme($this->db))->copyFrom([
                    'id' => $problemIds[$index],
                    'commune_id' => $values['commune_id'],
                    'type_probleme_code' => $typeCode,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ])->insert();
            }

            (new Signalement($this->db))->copyFrom([
                'id' => $reportId,
                'probleme_id' => $problemIds[0],
                'auteur_id' => $authorId,
                'type_probleme_code' => $typeCodes[0],
                'description' => $values['description'] !== '' ? $values['description'] : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ])->insert();

            $link = $this->db->prepare(
                'INSERT INTO signalement_probleme (signalement_id, probleme_id) VALUES (?, ?)'
            );
            foreach ($problemIds as $problemId) {
                $link->execute([$reportId, $problemId]);
            }

            if ($photo !== null) {
                $storedPhoto = $this->storePhoto($photo);
                $this->db->runQuery(
                    'INSERT INTO piece_jointe (signalement_id, chemin, nom_original, mime_type, taille_octets, ajoute_par)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $reportId,
                        $storedPhoto['path'],
                        basename($photo->getClientFilename()),
                        $storedPhoto['mime'],
                        $storedPhoto['size'],
                        $authorId,
                    ]
                );
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            if ($storedPhoto !== null && is_file($storedPhoto['path'])) {
                unlink($storedPhoto['path']);
            }
            throw $exception;
        }
    }

    private function validatePhoto(UploadedFile $photo): ?string
    {
        if ($photo->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($photo->getError() !== UPLOAD_ERR_OK || $photo->getSize() < 1 || $photo->getSize() > 5 * 1024 * 1024) {
            return 'La photo doit faire au maximum 5 Mo.';
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($photo->getTempName());
        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            ? null
            : 'Choisissez une image JPEG, PNG ou WebP.';
    }

    /** @return array{path: string, mime: string, size: int} */
    private function storePhoto(UploadedFile $photo): array
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($photo->getTempName());
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
        $directory = 'storage/signalements';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier des photos.');
        }
        $path = $directory . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        $photo->moveTo($path);
        return ['path' => $path, 'mime' => $mime, 'size' => filesize($path) ?: 0];
    }

    private function requireCitizen(): bool
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user)) {
            $this->app->redirect('/connexion?redirect=%2Fsignalement%2Fnouveau');
            return false;
        }

        if (($user['role'] ?? null) !== 'citoyen') {
            $this->app->halt(403, 'Seuls les citoyens peuvent créer un signalement.');
            return false;
        }

        return true;
    }

    /** @param array<string, mixed> $values */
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
            'auth_user' => $this->session->get('auth_user'),
            'logout_csrf' => $this->logoutToken(),
        ]);
    }

    private function logoutToken(): string
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user)) {
            return '';
        }
        $token = $this->session->get('logout_csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('logout_csrf', $token);
        }
        return $token;
    }
}
