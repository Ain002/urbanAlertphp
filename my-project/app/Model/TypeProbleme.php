<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for a problem type.
 *
 * @property string $code
 * @property string $libelle
 */
class TypeProbleme extends ActiveRecord
{
    protected string $primaryKey = 'code';

    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'type_probleme');
    }
}
