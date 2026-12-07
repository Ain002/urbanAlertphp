<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property string $id
 * @property string $nom
 * @property string $devise
 * @property int $date_creation
 */
class Commune extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'commune');
    }

    public function existsById(string $id): bool
    {
        $this->find($id);
        return $this->isHydrated();
    }
}
