<?php
class AdressesModel extends Model
{
    protected $table = 'adresses';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (utilisateur_id, type, libelle, rue, ville, code_postal, pays, par_defaut, cree_le) VALUES (:utilisateur_id, :type, :libelle, :rue, :ville, :code_postal, :pays, :par_defaut, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET utilisateur_id = :utilisateur_id, type = :type, libelle = :libelle, rue = :rue, ville = :ville, code_postal = :code_postal, pays = :pays, par_defaut = :par_defaut WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
