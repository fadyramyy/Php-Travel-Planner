<?php
require_once __DIR__ . '/BaseModel.php';

class AuditLog extends BaseModel {
    public function record(?int $userId, string $action, string $details=''): bool {
        $stmt = $this->db->prepare('INSERT INTO audit_logs(user_id,action,details) VALUES(?,?,?)');
        return $stmt->execute([$userId,$action,$details]);
    }

    public function listRecent(int $limit=50): array {
        $stmt = $this->db->prepare('SELECT a.*,u.name user_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
