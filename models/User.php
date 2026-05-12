<?php
require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel {
    public function register(string $name, string $email, string $password): bool {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
        return $stmt->execute([$name, $email, $hash, 'member']);
    }

    public function login(string $email, string $password): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($user && password_verify($password, $user['password'])) ? $user : null;
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listAll(): array {
        return $this->db->query('SELECT id,name,email,role,created_at FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(string $keyword): array {
        $stmt = $this->db->prepare('SELECT id,name,email,role,created_at FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY id DESC');
        $like = "%$keyword%";
        $stmt->execute([$like, $like]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRole(int $userId, string $role): bool {
        $stmt = $this->db->prepare('UPDATE users SET role=? WHERE id=?');
        return $stmt->execute([$role, $userId]);
    }

    public function delete(int $userId): bool {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id=?');
        return $stmt->execute([$userId]);
    }
}
?>
