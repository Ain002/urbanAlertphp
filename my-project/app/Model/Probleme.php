<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for a collective problem in UrbanAlert.
 *
 * @property string      $id
 * @property string      $commune_id
 * @property string      $type_probleme_code
 * @property string|null $titre
 * @property float       $latitude
 * @property float       $longitude
 * @property string      $statut_code
 * @property int         $date_creation Unix timestamp
 * @property int         $date_maj Unix timestamp
 */
class Probleme extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'probleme');
    }
}
