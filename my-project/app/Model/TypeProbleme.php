<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property string $code
 * @property string $libelle
 * @property float|null $pu_mga
 */
class TypeProbleme extends ActiveRecord
{
    protected string $primaryKey = 'code';

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'type_probleme');
    }

    public function existsByCode(string $code): bool
    {
        $this->find($code);
        return $this->isHydrated();
    }
}
