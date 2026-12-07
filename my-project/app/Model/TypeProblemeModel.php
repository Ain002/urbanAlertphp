<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class TypeProblemeModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return array<int, Collection> */
    public function getTypesProblemes(): array
    {
        return $this->db->fetchAll('SELECT code, libelle FROM type_probleme ORDER BY libelle');
    }

    public function existsByCode(string $code): bool
    {
        return $this->db->fetchField('SELECT code FROM type_probleme WHERE code = ?', [$code]) !== false;
    }
}
