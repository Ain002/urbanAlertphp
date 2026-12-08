<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property string $id
 * @property string $probleme_id
 * @property string $auteur_id
 * @property string $type_probleme_code
 * @property string|null $description
 * @property float $latitude
 * @property float $longitude
 * @property string $visibilite
 * @property string|null $modere_par
 * @property int|null $date_moderation
 * @property string|null $motif_moderation
 * @property int $date_creation
 */
class Signalement extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'signalement');
    }
}
