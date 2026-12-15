<?php
class CommandesModel extends Model
{
    protected $table = 'commandes';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (reference, utilisateur_id, statut, total_ht, total_tva, total_ttc, note, cree_le, maj_le) VALUES (:reference, :utilisateur_id, :statut, :total_ht, :total_tva, :total_ttc, :note, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET reference = :reference, utilisateur_id = :utilisateur_id, statut = :statut, total_ht = :total_ht, total_tva = :total_tva, total_ttc = :total_ttc, note = :note, maj_le = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }

    public function delete($id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }


}
