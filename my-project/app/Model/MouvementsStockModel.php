<?php
class MouvementsStockModel extends Model
{
    protected $table = 'mouvements_stock';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (produit_id, delta, raison, utilisateur_id, cree_le) VALUES (:produit_id, :delta, :raison, :utilisateur_id, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET produit_id = :produit_id, delta = :delta, raison = :raison, utilisateur_id = :utilisateur_id WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
