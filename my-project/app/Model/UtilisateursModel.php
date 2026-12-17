<?php
class UtilisateursModel extends Model
{
    protected $table = 'utilisateurs';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (email, mot_de_passe_hash, nom, role_id, email_verifie, actif, tentatives_echec, verrouille_jusqu_a, cree_le, maj_le) VALUES (:email, :mot_de_passe_hash, :nom, :role_id, :email_verifie, :actif, :tentatives_echec, :verrouille_jusqu_a, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET email = :email, mot_de_passe_hash = :mot_de_passe_hash, nom = :nom, role_id = :role_id, email_verifie = :email_verifie, actif = :actif, tentatives_echec = :tentatives_echec, verrouille_jusqu_a = :verrouille_jusqu_a, maj_le = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}