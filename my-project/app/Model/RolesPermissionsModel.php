<?php
class RolesPermissionsModel extends Model
{
    protected $table = 'roles_permissions';

    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} (role_id, permission_id) VALUES (:role_id, :permission_id)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table} SET role_id = :new_role_id, permission_id = :new_permission_id WHERE role_id = :role_id AND permission_id = :permission_id";
        $stmt = $this->db->prepare($sql);
        $data['new_role_id'] = $data['role_id'];
        $data['new_permission_id'] = $data['permission_id'];
        $data['role_id'] = $id['role_id'];
        $data['permission_id'] = $id['permission_id'];
        return $stmt->execute($data);
    }

    public function find($id): array|false
    {
        $sql = "SELECT * FROM {$this->table} WHERE role_id = :role_id AND permission_id = :permission_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($id);
        $row = $stmt->fetch();
        return is_array($row) ? $row : false;
    }

    public function delete($id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE role_id = :role_id AND permission_id = :permission_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($id);
    }
}
