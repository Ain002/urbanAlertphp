<?

namespace App\Controller\api\v1;

use App\Model\CommandesModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandesModel::findAll();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $commande = CommandesModel::findById($id);
        if (!$commande)
        {
            Flight::json(['erreur' => 'Aucune commande trouvée'], 404);
            return;
        }

        Flight::json($liste, 200);
    }
}
