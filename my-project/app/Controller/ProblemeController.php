<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class ProblemeController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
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
              ORDER BY probleme.date_maj DESC, probleme.date_creation DESC'
        );

        $problemes = [];
        foreach ($rows as $row) {
            $problemes[] = [
                'type_libelle' => (string) $row['type_libelle'],
                'description' => $row['description'] === null ? null : (string) $row['description'],
                'commune' => (string) $row['commune'],
                'latitude' => (float) $row['latitude'],
                'longitude' => (float) $row['longitude'],
                'statut_libelle' => (string) $row['statut_libelle'],
                'date_creation' => (int) $row['date_creation'],
            ];
        }

        $this->app->render('problemes/index', [
            'problemes' => $problemes,
        ]);
    }
}
