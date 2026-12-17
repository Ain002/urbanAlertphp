<?php
class VerificationsEmailModel extends Model
{
    protected $table = 'verifications_email';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (utilisateur_id, jeton_hash, expire_le, verifie_le, cree_le) VALUES (:utilisateur_id, :jeton_hash, :expire_le, :verifie_le, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET utilisateur_id = :utilisateur_id, jeton_hash = :jeton_hash, expire_le = :expire_le, verifie_le = :verifie_le WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
