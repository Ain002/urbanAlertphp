<?php
class LignesCommandeModel extends Model
{
    protected $table = 'lignes_commande';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (commande_id, produit_id, quantite, prix_unitaire, taux_tva, total_ligne) VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire, :taux_tva, :total_ligne)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET commande_id = :commande_id, produit_id = :produit_id, quantite = :quantite, prix_unitaire = :prix_unitaire, taux_tva = :taux_tva, total_ligne = :total_ligne WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
