<?php
class PermissionsModel extends Model
{
    protected $table = 'permissions';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (code, libelle) VALUES (:code, :libelle)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET code = :code, libelle = :libelle WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
