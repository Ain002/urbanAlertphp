<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property string $id
 * @property string $commune_id
 * @property string $type_probleme_code
 * @property string|null $titre
 * @property float $latitude
 * @property float $longitude
 * @property string $statut_code
 * @property int $date_creation
 * @property int $date_maj
 */
class Probleme extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'probleme');
    }
}
