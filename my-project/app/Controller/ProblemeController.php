<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProblemeController
{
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
        $csrfToken = $this->session->get('probleme_comment_csrf');
        if (!is_string($csrfToken)) {
            $csrfToken = bin2hex(random_bytes(32));
            $this->session->set('probleme_comment_csrf', $csrfToken);
        }

        $rows = $this->db->fetchAll(
            'SELECT type.libelle AS type_libelle,
                    probleme.titre AS description,
                    commune.nom AS commune,
                    probleme.latitude,
                    probleme.longitude,
                    statut.libelle AS statut_libelle,
                 probleme.date_creation,
                 probleme.id AS probleme_id_internal,
                 commentaire.auteur_id,
                 auteur.nom AS auteur_nom,
                 auteur.prenom AS auteur_prenom,
                 commentaire.texte AS commentaire_texte,
                 commentaire.date_creation AS commentaire_date
               FROM probleme
               JOIN type_probleme AS type
                 ON type.code = probleme.type_probleme_code
               JOIN commune
                 ON commune.id = probleme.commune_id
               JOIN statut_probleme AS statut
                 ON statut.code = probleme.statut_code
               LEFT JOIN commentaire
                 ON commentaire.probleme_id = probleme.id
                AND commentaire.visibilite = \'public\'
               LEFT JOIN compte AS auteur
                 ON auteur.id = commentaire.auteur_id
              ORDER BY probleme.date_maj DESC, probleme.date_creation DESC,
                       commentaire.date_creation DESC, commentaire.id DESC'
        );

        $problemes = [];
        $problemeIndexes = [];
        foreach ($rows as $row) {
            $problemId = (string) $row['probleme_id_internal'];
            if (!isset($problemeIndexes[$problemId])) {
                $problemeIndexes[$problemId] = count($problemes);
                $problemes[] = [
                    'form_id' => $problemId,
                    'type_libelle' => (string) $row['type_libelle'],
                    'description' => $row['description'] === null ? null : (string) $row['description'],
                    'commune' => (string) $row['commune'],
                    'latitude' => (float) $row['latitude'],
                    'longitude' => (float) $row['longitude'],
                    'statut_libelle' => (string) $row['statut_libelle'],
                    'date_creation' => (int) $row['date_creation'],
                    'commentaires' => [],
                ];
            }

            if ($row['commentaire_texte'] !== null) {
                $auteur = $row['auteur_id'] === null
                    ? 'utilisateur anonyme'
                    : trim((string) $row['auteur_prenom'] . ' ' . (string) $row['auteur_nom']);

                $problemeIndex = $problemeIndexes[$problemId];
                $problemes[$problemeIndex]['commentaires'][] = [
                    'auteur' => $auteur,
                    'date_creation' => (int) $row['commentaire_date'],
                    'texte' => (string) $row['commentaire_texte'],
                ];
            }
        }

        $this->app->render('problemes/index', [
            'problemes' => $problemes,
            'csrf_token' => $csrfToken,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $rows = $this->db->fetchAll(
            'SELECT type.libelle AS type_libelle,
                    probleme.titre AS description,
                    commune.nom AS commune,
                    probleme.latitude,
                    probleme.longitude,
                    statut.libelle AS statut_libelle,
                    probleme.date_creation
               FROM probleme
               JOIN type_probleme AS type
                 ON type.code = probleme.type_probleme_code
               JOIN commune
                 ON commune.id = probleme.commune_id
               JOIN statut_probleme AS statut
                 ON statut.code = probleme.statut_code
              WHERE probleme.id = ?',
            [$id]
        );

        if ($rows === []) {
            $this->app->halt(404, 'Problème introuvable.');
            return;
        }

        $row = $rows[0];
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
            ],
            'map_url' => $mapUrl,
        ]);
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

        $statement = $this->db->prepare(
            "INSERT INTO commentaire (probleme_id, auteur_id, texte, visibilite)
             VALUES (?, NULL, ?, 'public')"
        );
        $statement->execute([$problemId, $text]);

        $response = $this->app->response();
        $response->clearBody();
        $response->status(303);
        $response->header('Location', $this->config->baseUrl() . 'problemes');
        $response->send();
    }
}
