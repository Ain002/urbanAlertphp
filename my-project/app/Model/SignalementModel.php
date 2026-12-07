<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class SignalementModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function create(
        string $id,
        string $problemeId,
        string $auteurId,
        string $typeProblemeCode,
        ?string $description,
        float $latitude,
        float $longitude
    ): void {
        $this->db->runQuery(
            'INSERT INTO signalement (id, probleme_id, auteur_id, type_probleme_code, description, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$id, $problemeId, $auteurId, $typeProblemeCode, $description, $latitude, $longitude]
        );
    }
}
