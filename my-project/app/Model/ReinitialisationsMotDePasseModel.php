<?php
class ReinitialisationsMotDePasseModel extends Model
{
    protected $table = 'reinitialisations_mot_de_passe';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (utilisateur_id, jeton_hash, expire_le, utilise_le, cree_le) VALUES (:utilisateur_id, :jeton_hash, :expire_le, :utilise_le, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET utilisateur_id = :utilisateur_id, jeton_hash = :jeton_hash, expire_le = :expire_le, utilise_le = :utilise_le WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
