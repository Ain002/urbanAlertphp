<?php
class CategoriesModel extends Model
{
    protected $table = 'categories';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (nom, slug, parent_id, active) VALUES (:nom, :slug, :parent_id, :active)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET nom = :nom, slug = :slug, parent_id = :parent_id, active = :active WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
