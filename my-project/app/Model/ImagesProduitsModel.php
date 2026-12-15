<?php
class ImagesProduitsModel extends Model
{
    protected $table = 'images_produits';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (produit_id, url, alt, position) VALUES (:produit_id, :url, :alt, :position)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET produit_id = :produit_id, url = :url, alt = :alt, position = :position WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $data['id'] = $id;
        return $stmt->execute($data);
    }
}
