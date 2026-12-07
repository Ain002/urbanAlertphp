<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class CommuneModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return array<int, Collection> */
    public function getCommunes(): array
    {
        return $this->db->fetchAll('SELECT id, nom FROM commune ORDER BY nom');
    }

    public function existsById(string $id): bool
    {
        return $this->db->fetchField('SELECT id FROM commune WHERE id = ?', [$id]) !== false;
    }
}
