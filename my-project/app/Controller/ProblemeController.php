<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Intervention;
use DateTimeImmutable;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProblemeController
{
    private const PAGE_SIZE = 3;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $query = $this->app->request()->query->getData();
        $typeOptions = $this->db->fetchAll(
            'SELECT code, libelle FROM type_probleme ORDER BY libelle COLLATE NOCASE'
        );
        $communeOptions = $this->db->fetchAll(
            'SELECT id, nom FROM commune ORDER BY nom COLLATE NOCASE'
        );
        $statusOptions = $this->db->fetchAll(
            'SELECT code, libelle FROM statut_probleme ORDER BY ordre'
        );
        $typeCodes = [];
        foreach ($typeOptions as $option) {
            $typeCodes[] = (string) $option['code'];
        }
        $communeIds = [];
        foreach ($communeOptions as $option) {
            $communeIds[] = (string) $option['id'];
        }
        $statusCodes = [];
        foreach ($statusOptions as $option) {
            $statusCodes[] = (string) $option['code'];
        }
        $filters = $this->normalizeFilters($query, $typeCodes, $communeIds, $statusCodes);
        if ($filters === false) {
            $this->app->halt(400, 'Un ou plusieurs filtres sont invalides.');
            return;
        }

        $currentPage = $this->pageNumber($query['page'] ?? null);
        $filterConditions = [];
        $filterParameters = [];
        if ($filters['type'] !== '') {
            $filterConditions[] = 'probleme.type_probleme_code = ?';
            $filterParameters[] = $filters['type'];
        }
        if ($filters['commune'] !== '') {
            $filterConditions[] = 'probleme.commune_id = ?';
            $filterParameters[] = $filters['commune'];
        }
        if ($filters['statut'] !== '') {
            $filterConditions[] = 'probleme.statut_code = ?';
            $filterParameters[] = $filters['statut'];
        }
        if ($filters['date_min'] !== '') {
            $filterConditions[] = 'probleme.date_creation >= ?';
            $filterParameters[] = (new DateTimeImmutable($filters['date_min']))->getTimestamp();
        }
        if ($filters['date_max'] !== '') {
            $filterConditions[] = 'probleme.date_creation < ?';
            $filterParameters[] = (new DateTimeImmutable($filters['date_max']))
                ->modify('+1 day')
                ->getTimestamp();
        }
        $filterSql = $filterConditions === [] ? '' : ' WHERE ' . implode(' AND ', $filterConditions);
        $countRows = $this->db->fetchAll(
            'SELECT COUNT(*) AS total FROM probleme' . $filterSql,
            $filterParameters
        );
        $totalProblems = (int) $countRows[0]['total'];
        $totalPages = max(1, (int) ceil($totalProblems / self::PAGE_SIZE));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PAGE_SIZE;

        $rows = $this->db->fetchAll(
            'WITH problemes_page AS (
                 SELECT type.libelle AS type_libelle,
                        COALESCE(
                            (SELECT signalement.description FROM signalement
                              JOIN signalement_probleme
                                ON signalement_probleme.signalement_id = signalement.id
                              WHERE signalement_probleme.probleme_id = probleme.id
                                AND signalement.visibilite = \'publie\'
                              ORDER BY signalement.date_creation DESC LIMIT 1),
                            probleme.titre
                        ) AS description,
                        commune.nom AS commune,
                        probleme.latitude,
                        probleme.longitude,
                        statut.libelle AS statut_libelle,
                        probleme.date_creation,
                        probleme.date_maj,
                        probleme.id AS probleme_id_internal,
                        (SELECT COUNT(*) FROM commentaire
                          WHERE commentaire.probleme_id = probleme.id
                            AND commentaire.visibilite = \'public\') AS commentaires_count
                   FROM probleme
                   JOIN type_probleme AS type
                     ON type.code = probleme.type_probleme_code
                   JOIN commune
                     ON commune.id = probleme.commune_id
                   JOIN statut_probleme AS statut
                     ON statut.code = probleme.statut_code
                  ' . $filterSql . '
                  ORDER BY probleme.date_maj DESC, probleme.date_creation DESC, probleme.id DESC
                  LIMIT ? OFFSET ?
             )
             SELECT problemes_page.*
               FROM problemes_page
              ORDER BY problemes_page.date_maj DESC, problemes_page.date_creation DESC,
                       problemes_page.probleme_id_internal DESC',
            array_merge($filterParameters, [self::PAGE_SIZE, $offset])
        );

        $problemes = [];
        foreach ($rows as $row) {
            $problemes[] = [
                'form_id' => (string) $row['probleme_id_internal'],
                'type_libelle' => (string) $row['type_libelle'],
                'description' => $row['description'] === null ? null : (string) $row['description'],
                'commune' => (string) $row['commune'],
                'latitude' => (float) $row['latitude'],
                'longitude' => (float) $row['longitude'],
                'statut_libelle' => (string) $row['statut_libelle'],
                'date_creation' => (int) $row['date_creation'],
                'commentaires_count' => (int) $row['commentaires_count'],
            ];
        }

        $this->app->render('problemes/index', [
            'problemes' => $problemes,
            'type_options' => $typeOptions,
            'commune_options' => $communeOptions,
            'status_options' => $statusOptions,
            'filters' => $filters,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'previous_page_url' => $currentPage > 1
                ? $this->problemListUrl($currentPage - 1, $filters)
                : null,
            'next_page_url' => $currentPage < $totalPages
                ? $this->problemListUrl($currentPage + 1, $filters)
                : null,
            'auth_user' => $this->session->get('auth_user'),
            'logout_csrf' => $this->logoutToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $rows = $this->db->fetchAll(
            'SELECT type.libelle AS type_libelle,
                    COALESCE(
                        (SELECT signalement.description FROM signalement
                          JOIN signalement_probleme
                            ON signalement_probleme.signalement_id = signalement.id
                          WHERE signalement_probleme.probleme_id = probleme.id
                            AND signalement.visibilite = \'publie\'
                          ORDER BY signalement.date_creation DESC LIMIT 1),
                        probleme.titre
                    ) AS description,
                    auteur.nom AS nom_personne,
                    auteur.telephone AS contact,
                    commune.nom AS commune,
                    probleme.latitude,
                    probleme.longitude,
                    statut.libelle AS statut_libelle,
                    probleme.statut_code,
                    probleme.date_creation,
                    probleme.commune_id AS commune_id
               FROM probleme
               JOIN type_probleme AS type
                 ON type.code = probleme.type_probleme_code
               JOIN commune
                 ON commune.id = probleme.commune_id
               JOIN statut_probleme AS statut
                 ON statut.code = probleme.statut_code
               LEFT JOIN signalement AS detail_signalement
                 ON detail_signalement.id = (
                    SELECT signalement.id FROM signalement
                     JOIN signalement_probleme
                       ON signalement_probleme.signalement_id = signalement.id
                     WHERE signalement_probleme.probleme_id = probleme.id
                       AND signalement.visibilite = \'publie\'
                     ORDER BY signalement.date_creation DESC LIMIT 1
                 )
               LEFT JOIN compte AS auteur ON auteur.id = detail_signalement.auteur_id
              WHERE probleme.id = ?',
            [$id]
        );

        if ($rows === []) {
            $this->app->halt(404, 'Problème introuvable.');
            return;
        }

        $row = $rows[0];
        $canManageProblem = $this->canManageProblem((string) $id);
        $consultants = [];
        $interventions = [];

        if ($canManageProblem) {
            $consultants = $this->db->fetchAll(
                'SELECT DISTINCT compte.id, compte.utilisateur, compte.nom,
                        specialite.code AS specialite_code,
                        specialite.libelle AS specialite_libelle
                   FROM compte
                   JOIN consultant_commune ON consultant_commune.compte_id = compte.id
                   JOIN consultant_specialite ON consultant_specialite.compte_id = compte.id
                   JOIN specialite ON specialite.code = consultant_specialite.specialite_code
                  WHERE compte.role = ? AND compte.actif = 1
                    AND consultant_commune.commune_id = ?
                  ORDER BY compte.nom, specialite.libelle',
                ['consultant', (string) $row['commune_id']]
            );

            $interventions = $this->db->fetchAll(
                'SELECT intervention.description_besoin, intervention.statut,
                        specialite.libelle AS specialite_libelle,
                        compte.nom AS consultant_nom
                   FROM intervention
                   JOIN specialite ON specialite.code = intervention.specialite_code
                   JOIN compte ON compte.id = intervention.consultant_id
                  WHERE intervention.probleme_id = ?
                  ORDER BY intervention.date_demande DESC',
                [(string) $id]
            );
        }

        $latitude = (float) $row['latitude'];
        $longitude = (float) $row['longitude'];
        $latitudeText = number_format($latitude, 6, '.', '');
        $longitudeText = number_format($longitude, 6, '.', '');
        $bbox = implode(',', [
            number_format(max(-180.0, $longitude - 0.005), 6, '.', ''),
            number_format(max(-90.0, $latitude - 0.005), 6, '.', ''),
            number_format(min(180.0, $longitude + 0.005), 6, '.', ''),
            number_format(min(90.0, $latitude + 0.005), 6, '.', ''),
        ]);
        $mapUrl = 'https://www.openstreetmap.org/export/embed.html?' . http_build_query([
            'bbox' => $bbox,
            'layer' => 'mapnik',
            'marker' => $latitudeText . ',' . $longitudeText,
        ], '', '&', PHP_QUERY_RFC3986);

        $this->app->render('problemes/show', [
            'probleme' => [
                'type_libelle' => (string) $row['type_libelle'],
                'description' => $row['description'] === null ? null : (string) $row['description'],
                'commune' => (string) $row['commune'],
                'latitude' => $latitude,
                'longitude' => $longitude,
                'statut_libelle' => (string) $row['statut_libelle'],
                'date_creation' => (int) $row['date_creation'],
                'nom_personne' => $row['nom_personne'] === null ? null : (string) $row['nom_personne'],
                'contact' => $row['contact'] === null ? null : (string) $row['contact'],
                'statut_code' => (string) $row['statut_code'],
            ],
            'map_url' => $mapUrl,
            'problem_id' => (string) $id,
            'photo_url' => $this->publicPhotoUrl((string) $id),
            'csrf_token' => $this->csrfToken(),
            'status_options' => $this->db->fetchAll(
                'SELECT code, libelle FROM statut_probleme ORDER BY ordre'
            ),
            'can_change_status' => $canManageProblem,
            'consultants' => $consultants,
            'interventions' => $interventions,
            'auth_user' => $this->session->get('auth_user'),
            'logout_csrf' => $this->logoutToken(),
        ]);
    }

    /** @param string|int $id */
    public function photo($id): void
    {
        $attachment = $this->db->fetchRow(
            "SELECT piece_jointe.chemin, piece_jointe.mime_type
               FROM piece_jointe
               JOIN signalement ON signalement.id = piece_jointe.signalement_id
               JOIN signalement_probleme
                 ON signalement_probleme.signalement_id = signalement.id
              WHERE signalement_probleme.probleme_id = ? AND signalement.visibilite = 'publie'
                AND piece_jointe.mime_type IN ('image/jpeg', 'image/png', 'image/webp')
              ORDER BY piece_jointe.date_ajout DESC
              LIMIT 1",
            [$id]
        );
        if ($attachment === null) {
            $this->app->halt(404, 'Photo introuvable.');
            return;
        }
        $path = (string) $attachment['chemin'];
        if (strpos($path, 'storage/signalements/') !== 0 || !is_file($path)) {
            $this->app->halt(404, 'Photo introuvable.');
            return;
        }
        $response = $this->app->response();
        $response->header('Content-Type', (string) $attachment['mime_type']);
        $response->header('Cache-Control', 'public, max-age=300');
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->write((string) file_get_contents($path));
    }

    private function publicPhotoUrl(string $problemId): ?string
    {
        $attachment = $this->db->fetchRow(
            "SELECT piece_jointe.id
               FROM piece_jointe
               JOIN signalement ON signalement.id = piece_jointe.signalement_id
               JOIN signalement_probleme
                 ON signalement_probleme.signalement_id = signalement.id
              WHERE signalement_probleme.probleme_id = ? AND signalement.visibilite = 'publie'
                AND piece_jointe.mime_type IN ('image/jpeg', 'image/png', 'image/webp')
              ORDER BY piece_jointe.date_ajout DESC
              LIMIT 1",
            [$problemId]
        );
        return $attachment === null
            ? null
            : $this->config->baseUrl() . 'problemes/' . rawurlencode($problemId) . '/photo';
    }

    /** @param string|int $id */
    public function comments($id): void
    {
        $problem = $this->db->fetchRow(
            'SELECT p.id, p.commune_id, t.libelle AS type_libelle, c.nom AS commune
               FROM probleme p
               JOIN type_probleme t ON t.code = p.type_probleme_code
               JOIN commune c ON c.id = p.commune_id
              WHERE p.id = ?',
            [$id]
        );
        if ($problem === null) {
            $this->app->halt(404, 'Problème introuvable.');
            return;
        }

        $user = $this->session->get('auth_user');
        $canSeeInternal = is_array($user)
            && in_array($user['role'] ?? null, ['consultant', 'gestionnaire', 'administrateur'], true)
            && $this->userCanAccessCommune($user, (string) $problem['commune_id']);
        $visibility = $canSeeInternal ? "('public', 'interne')" : "('public')";
        $comments = $this->db->fetchAll(
            'SELECT commentaire.texte, commentaire.visibilite, commentaire.date_creation,
                    compte.utilisateur AS auteur
               FROM commentaire
               LEFT JOIN compte ON compte.id = commentaire.auteur_id
              WHERE commentaire.probleme_id = ?
                AND commentaire.visibilite IN ' . $visibility . '
              ORDER BY commentaire.date_creation DESC, commentaire.id DESC',
            [$id]
        );

        $this->app->render('problemes/comments', [
            'probleme' => $problem,
            'commentaires' => $comments,
            'csrf_token' => $this->csrfToken(),
            'auth_user' => $user,
            'logout_csrf' => $this->logoutToken(),
        ]);
    }

    /** @param string|int $id */
    public function changeStatus($id): void
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user) || ($user['role'] ?? null) !== 'gestionnaire' || !isset($user['id'], $user['commune_id'])) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires de commune.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $problem = $this->db->fetchRow('SELECT commune_id FROM probleme WHERE id = ?', [$id]);
        if ($problem === null) {
            $this->app->halt(404, 'Problème introuvable.');
            return;
        }
        if ((string) ($user['commune_id'] ?? '') !== (string) $problem['commune_id']) {
            $this->app->halt(403, 'Ce problème appartient à une autre commune.');
            return;
        }

        $data = $this->app->request()->data;
        $status = trim((string) ($data->statut_code ?? ''));
        $reason = trim((string) ($data->motif ?? ''));
        if ($this->db->fetchRow('SELECT code FROM statut_probleme WHERE code = ?', [$status]) === null) {
            $this->app->halt(400, 'Statut invalide.');
            return;
        }
        if ($status === 'bloque' && $reason === '') {
            $this->app->halt(400, 'Un motif est obligatoire pour le statut bloqué.');
            return;
        }
        if (mb_strlen($reason) > 1000) {
            $this->app->halt(400, 'Le motif ne peut dépasser 1 000 caractères.');
            return;
        }

        $this->db->runQuery(
            'INSERT INTO historique_statut_probleme (probleme_id, statut_code, auteur_id, motif)
             VALUES (?, ?, ?, ?)',
            [(string) $id, $status, (string) $user['id'], $reason !== '' ? $reason : null]
        );
        $this->app->redirect('/problemes/' . rawurlencode((string) $id));
    }

    /** @param string|int $id */
    public function assignIntervention($id): void
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user) || ($user['role'] ?? null) !== 'gestionnaire' || !isset($user['id'], $user['commune_id'])) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires de commune.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $problem = $this->db->fetchRow('SELECT commune_id FROM probleme WHERE id = ?', [$id]);
        if ($problem === null) {
            $this->app->halt(404, 'Problème introuvable.');
            return;
        }
        if ((string) $user['commune_id'] !== (string) $problem['commune_id']) {
            $this->app->halt(403, 'Ce problème appartient à une autre commune.');
            return;
        }

        $data = $this->app->request()->data;
        $affectation = trim((string) ($data->consultant_affectation ?? ''));
        $selection = explode('|', $affectation, 2);
        $description = trim((string) ($data->description_besoin ?? ''));
        if (count($selection) !== 2 || $selection[0] === '' || $selection[1] === '') {
            $this->app->halt(400, 'Choisissez un consultant et une spécialité.');
            return;
        }
        if (preg_match('/\A.{1,2000}\z/us', $description) !== 1) {
            $this->app->halt(400, 'Décrivez le besoin en 1 à 2 000 caractères.');
            return;
        }

        $eligible = $this->db->fetchRow(
            'SELECT compte.id
               FROM compte
               JOIN consultant_commune ON consultant_commune.compte_id = compte.id
               JOIN consultant_specialite ON consultant_specialite.compte_id = compte.id
              WHERE compte.id = ? AND compte.role = ? AND compte.actif = 1
                AND consultant_commune.commune_id = ?
                AND consultant_specialite.specialite_code = ?',
            [$selection[0], 'consultant', (string) $problem['commune_id'], $selection[1]]
        );
        if ($eligible === null) {
            $this->app->halt(400, 'Ce consultant ne couvre pas cette commune et cette spécialité.');
            return;
        }

        (new Intervention($this->db))->copyFrom([
            'probleme_id' => (string) $id,
            'specialite_code' => $selection[1],
            'description_besoin' => $description,
            'consultant_id' => $selection[0],
            'demande_par' => (string) $user['id'],
        ])->insert();

        $this->app->redirect('/problemes/' . rawurlencode((string) $id));
    }

    public function addComment(): void
    {
        $data = $this->app->request()->data->getData();
        $providedToken = $data['csrf_token'] ?? null;
        $expectedToken = $this->session->get('probleme_comment_csrf');

        if (
            !is_string($expectedToken)
            || !is_string($providedToken)
            || !hash_equals($expectedToken, $providedToken)
        ) {
            $this->app->halt(403, 'Jeton de sécurité invalide.');
            return;
        }

        $problemId = $data['probleme_id'] ?? null;
        $rawText = $data['texte'] ?? null;
        if (!is_string($problemId) || trim($problemId) === '') {
            $this->app->halt(400, 'Problème invalide.');
            return;
        }

        $text = is_string($rawText) ? trim($rawText) : '';
        if ($text === '' || preg_match('/\A.{1,2000}\z/us', $text) !== 1) {
            $this->app->halt(400, 'Le commentaire doit contenir entre 1 et 2 000 caractères.');
            return;
        }

        if ($this->db->fetchAll('SELECT id FROM probleme WHERE id = ?', [$problemId]) === []) {
            $this->app->halt(404, 'Problème introuvable.');
            return;
        }

        $typeRows = $this->db->fetchAll('SELECT code FROM type_probleme');
        $communeRows = $this->db->fetchAll('SELECT id FROM commune');
        $statusRows = $this->db->fetchAll('SELECT code FROM statut_probleme');
        $typeCodes = [];
        foreach ($typeRows as $row) {
            $typeCodes[] = (string) $row['code'];
        }
        $communeIds = [];
        foreach ($communeRows as $row) {
            $communeIds[] = (string) $row['id'];
        }
        $statusCodes = [];
        foreach ($statusRows as $row) {
            $statusCodes[] = (string) $row['code'];
        }
        $filters = $this->normalizeFilters($data, $typeCodes, $communeIds, $statusCodes);
        if ($filters === false) {
            $this->app->halt(400, 'Un ou plusieurs filtres sont invalides.');
            return;
        }

        $user = $this->session->get('auth_user');
        $problem = $this->db->fetchRow('SELECT commune_id FROM probleme WHERE id = ?', [$problemId]);
        $sameCommuneAgent = is_array($user)
            && isset($user['id'], $user['commune_id'])
            && $problem !== null
            && (string) $user['commune_id'] === (string) $problem['commune_id'];
        $authorId = $sameCommuneAgent ? (string) $user['id'] : null;
        $visibility = 'public';
        $this->db->runQuery(
            'INSERT INTO commentaire (probleme_id, auteur_id, texte, visibilite) VALUES (?, ?, ?, ?)',
            [$problemId, $authorId, $text, $visibility]
        );

        $returnTo = $data['return_to'] ?? null;
        if (
            is_string($returnTo)
            && preg_match('/\A\/problemes\/' . preg_quote($problemId, '/') . '\/commentaires\z/', $returnTo) === 1
        ) {
            $response = $this->app->response();
            $response->clearBody();
            $response->status(303);
            $response->header('Location', $this->config->baseUrl() . ltrim($returnTo, '/'));
            $response->send();
            return;
        }

        $response = $this->app->response();
        $response->clearBody();
        $response->status(303);
        $response->header(
            'Location',
            $this->problemListUrl($this->pageNumber($data['page'] ?? null), $filters)
        );
        $response->send();
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('probleme_comment_csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('probleme_comment_csrf', $token);
        }
        return $token;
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

    private function hasValidCsrfToken(): bool
    {
        $data = $this->app->request()->data;
        $provided = (string) ($data->csrf_token ?? '');
        $expected = (string) $this->session->get('probleme_comment_csrf', '');
        return $expected !== '' && hash_equals($expected, $provided);
    }

    private function canManageProblem(string $problemId): bool
    {
        $user = $this->session->get('auth_user');
        if (
            !is_array($user)
            || ($user['role'] ?? null) !== 'gestionnaire'
            || !isset($user['id'], $user['commune_id'])
        ) {
            return false;
        }

        $problem = $this->db->fetchRow('SELECT commune_id FROM probleme WHERE id = ?', [$problemId]);
        return $problem !== null && (string) $user['commune_id'] === (string) $problem['commune_id'];
    }

    /** @param array<string, mixed> $user */
    private function userCanAccessCommune(array $user, string $communeId): bool
    {
        if (in_array($user['role'] ?? null, ['gestionnaire', 'administrateur'], true)) {
            return (string) ($user['commune_id'] ?? '') === $communeId;
        }
        return ($user['role'] ?? null) === 'consultant'
            && $this->db->fetchRow(
                'SELECT compte_id FROM consultant_commune WHERE compte_id = ? AND commune_id = ?',
                [(string) ($user['id'] ?? ''), $communeId]
            ) !== null;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string> $typeCodes
     * @param list<string> $communeIds
     * @param list<string> $statusCodes
     * @return array{type: string, commune: string, statut: string, date_min: string, date_max: string}|false
     */
    private function normalizeFilters(
        array $input,
        array $typeCodes,
        array $communeIds,
        array $statusCodes
    ) {
        $type = $this->filterOption($input['type'] ?? null, $typeCodes);
        $commune = $this->filterOption($input['commune'] ?? null, $communeIds);
        $status = $this->filterOption($input['statut'] ?? null, $statusCodes);
        $dateMin = $this->filterDate($input['date_min'] ?? null);
        $dateMax = $this->filterDate($input['date_max'] ?? null);

        if (
            $type === false
            || $commune === false
            || $status === false
            || $dateMin === false
            || $dateMax === false
            || ($dateMin !== '' && $dateMax !== '' && $dateMin > $dateMax)
        ) {
            return false;
        }

        return [
            'type' => $type,
            'commune' => $commune,
            'statut' => $status,
            'date_min' => $dateMin,
            'date_max' => $dateMax,
        ];
    }

    /**
     * @param mixed $value
     * @param list<string> $allowedValues
     * @return string|false
     */
    private function filterOption($value, array $allowedValues)
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (!is_string($value) || !in_array($value, $allowedValues, true)) {
            return false;
        }

        return $value;
    }

    /**
     * @param mixed $value
     * @return string|false
     */
    private function filterDate($value)
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (!is_string($value) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) !== 1) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            return false;
        }

        return $value;
    }

    /**
     * @param array{type: string, commune: string, statut: string, date_min: string, date_max: string} $filters
     */
    private function problemListUrl(int $page, array $filters): string
    {
        $parameters = [];
        if ($filters['type'] !== '') {
            $parameters['type'] = $filters['type'];
        }
        if ($filters['commune'] !== '') {
            $parameters['commune'] = $filters['commune'];
        }
        if ($filters['statut'] !== '') {
            $parameters['statut'] = $filters['statut'];
        }
        if ($filters['date_min'] !== '') {
            $parameters['date_min'] = $filters['date_min'];
        }
        if ($filters['date_max'] !== '') {
            $parameters['date_max'] = $filters['date_max'];
        }
        if ($page > 1) {
            $parameters['page'] = $page;
        }

        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        $url = $this->config->baseUrl() . 'problemes';

        return $query === '' ? $url : $url . '?' . $query;
    }

    /**
     * @param mixed $value
     */
    private function pageNumber($value): int
    {
        if (!is_string($value) && !is_int($value)) {
            return 1;
        }

        $page = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return is_int($page) ? $page : 1;
    }
}
