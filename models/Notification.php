<?php
require_once __DIR__ . '/BaseModel.php';

class Notification extends BaseModel {
    public function send(int $userId, string $message): bool {
        $stmt = $this->db->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)');
        return $stmt->execute([$userId,$message]);
    }

    public function listUnread(int $userId): array {
        $stmt = $this->db->prepare('SELECT * FROM notifications WHERE user_id=? AND is_read=0 ORDER BY id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markRead(int $notificationId): bool {
        $stmt = $this->db->prepare('UPDATE notifications SET is_read=1 WHERE id=?');
        return $stmt->execute([$notificationId]);
    }
}
?>
