<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class ProblemeModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function create(
        string $id,
        string $communeId,
        string $typeProblemeCode,
        float $latitude,
        float $longitude
    ): void {
        $this->db->runQuery(
            'INSERT INTO probleme (id, commune_id, type_probleme_code, latitude, longitude) VALUES (?, ?, ?, ?, ?)',
            [$id, $communeId, $typeProblemeCode, $latitude, $longitude]
        );
    }
}
