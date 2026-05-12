<?php
require_once __DIR__ . '/BaseModel.php';

class Poll extends BaseModel {
    public function create(int $tripId, int $createdBy, string $question, string $deadline, array $options): int {
        $this->db->beginTransaction();
        $stmt = $this->db->prepare('INSERT INTO polls(trip_id,created_by,question,deadline) VALUES(?,?,?,?)');
        $stmt->execute([$tripId,$createdBy,$question,$deadline]);
        $pollId = (int)$this->db->lastInsertId();
        $optStmt = $this->db->prepare('INSERT INTO poll_options(poll_id,option_text) VALUES(?,?)');
        foreach ($options as $option) if (trim($option) !== '') $optStmt->execute([$pollId,trim($option)]);
        $this->db->commit();
        return $pollId;
    }

    public function vote(int $pollId, int $optionId, int $userId): bool {
        $stmt = $this->db->prepare('INSERT INTO votes(poll_id,option_id,user_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE option_id=VALUES(option_id)');
        return $stmt->execute([$pollId,$optionId,$userId]);
    }

    public function close(int $pollId): bool {
        $stmt = $this->db->prepare("UPDATE polls SET status='closed' WHERE id=?");
        return $stmt->execute([$pollId]);
    }

    public function results(int $pollId): array {
        $stmt = $this->db->prepare('SELECT po.id, po.option_text, COUNT(v.id) votes FROM poll_options po LEFT JOIN votes v ON v.option_id=po.id WHERE po.poll_id=? GROUP BY po.id, po.option_text ORDER BY votes DESC');
        $stmt->execute([$pollId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
