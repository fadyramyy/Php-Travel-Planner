<?php
require_once __DIR__ . '/BaseModel.php';

class Trip extends BaseModel {
    public function create(string $name, string $destination, string $startDate, string $endDate, float $budget, int $createdBy): int {
        $stmt = $this->db->prepare('INSERT INTO trips(name,destination,start_date,end_date,budget,created_by) VALUES(?,?,?,?,?,?)');
        $stmt->execute([$name, $destination, $startDate, $endDate, $budget, $createdBy]);
        $tripId = (int)$this->db->lastInsertId();
        $this->addMember($tripId, $createdBy, 'organizer');
        return $tripId;
    }

    public function find(int $tripId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM trips WHERE id=?');
        $stmt->execute([$tripId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listForUser(int $userId, string $role): array {
        if ($role === 'admin') {
            return $this->db->query('SELECT t.*, u.name creator FROM trips t JOIN users u ON u.id=t.created_by ORDER BY t.id DESC')->fetchAll(PDO::FETCH_ASSOC);
        }
        $stmt = $this->db->prepare('SELECT t.*, u.name creator, tm.role member_role FROM trips t JOIN trip_members tm ON tm.trip_id=t.id JOIN users u ON u.id=t.created_by WHERE tm.user_id=? ORDER BY t.id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addMember(int $tripId, int $userId, string $role = 'member'): bool {
        $stmt = $this->db->prepare('INSERT IGNORE INTO trip_members(trip_id,user_id,role) VALUES(?,?,?)');
        return $stmt->execute([$tripId, $userId, $role]);
    }

    public function updateDetails(int $tripId, string $name, string $destination, string $startDate, string $endDate, float $budget): bool {
        $stmt = $this->db->prepare('UPDATE trips SET name=?, destination=?, start_date=?, end_date=?, budget=? WHERE id=?');
        return $stmt->execute([$name, $destination, $startDate, $endDate, $budget, $tripId]);
    }

    public function markAsSettled(int $tripId): bool {
        $stmt = $this->db->prepare("UPDATE trips SET status='Settled' WHERE id=?");
        return $stmt->execute([$tripId]);
    }

    public function members(int $tripId): array {
        $stmt = $this->db->prepare('SELECT u.id,u.name,u.email,tm.role FROM trip_members tm JOIN users u ON u.id=tm.user_id WHERE tm.trip_id=? ORDER BY tm.role');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
