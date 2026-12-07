<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for a problem status.
 *
 * @property string $code
 * @property string $libelle
 * @property int    $ordre
 * @property int    $est_final Boolean flag stored as 0 or 1
 */
class StatutProbleme extends ActiveRecord
{
    protected string $primaryKey = 'code';

    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'statut_probleme');
    }
}
