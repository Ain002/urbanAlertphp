<?php

class Model
{
    protected $db;
    protected $table;

    public function __construct($db)
    {
        $this->db = Flight::db();
    }

    // Récupérer tous les enregistrements
    public function findAll(): array
    {
        $sql = "SELECT * FROM {$this->table} Order By id DESC";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer un enregistrement par ID
    public function findById($id): array|false
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    // Supprimer un enregistrement
    public function delete($id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }
}
