<?php
class ProduitsModel extends Model
{
    protected $table = 'produits';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (reference, nom, description, categorie_id, prix_ht, taux_tva, stock, quantite_mini, actif, cree_le, maj_le) VALUES (:reference, :nom, :description, :categorie_id, :prix_ht, :taux_tva, :stock, :quantite_mini, :actif, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET reference = :reference, nom = :nom, description = :description, categorie_id = :categorie_id, prix_ht = :prix_ht, taux_tva = :taux_tva, stock = :stock, quantite_mini = :quantite_mini, actif = :actif, maj_le = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
