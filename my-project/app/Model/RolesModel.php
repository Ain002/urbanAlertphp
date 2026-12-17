<?php
class RolesModel extends Model
{
    protected $table = 'roles';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (nom, libelle) VALUES (:nom, :libelle)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET nom = :nom, libelle = :libelle WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
