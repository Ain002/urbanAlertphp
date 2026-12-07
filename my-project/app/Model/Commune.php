<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for a commune.
 *
 * @property string $id
 * @property string $nom
 * @property string $devise
 * @property int    $date_creation Unix timestamp
 */
class Commune extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'commune');
    }
}
