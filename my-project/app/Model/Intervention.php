<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property string $id
 * @property string $probleme_id
 * @property string $specialite_code
 * @property string $description_besoin
 * @property string $consultant_id
 * @property string|null $prestataire_id
 * @property string|null $demande_par
 * @property string $statut
 * @property string|null $rapport_consultant
 * @property int|null $date_visite
 * @property int|null $date_debut_prevue
 * @property int|null $date_fin_prevue
 * @property int|null $date_fin_reelle
 * @property int $publique
 * @property int $date_demande
 * @property int $date_maj
 */

class Intervention extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'intervention');
    }
}