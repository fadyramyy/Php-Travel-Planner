<?php
require_once __DIR__ . '/BaseModel.php';

class Document extends BaseModel {
    public function save(int $tripId, ?int $activityId, int $uploadedBy, string $title, string $filename, string $type, bool $isSensitive): bool {
        $stmt = $this->db->prepare('INSERT INTO documents(trip_id,activity_id,uploaded_by,title,filename,type,is_sensitive) VALUES(?,?,?,?,?,?,?)');
        return $stmt->execute([$tripId,$activityId,$uploadedBy,$title,$filename,$type,$isSensitive ? 1 : 0]);
    }

    public function canView(array $document, int $userId, string $tripRole): bool {
        if (!$document['is_sensitive']) return true;
        return (int)$document['uploaded_by'] === $userId || in_array($tripRole, ['admin','organizer']);
    }

    public function listByTrip(int $tripId): array {
        $stmt = $this->db->prepare('SELECT d.*,u.name uploader,a.name activity_name FROM documents d JOIN users u ON u.id=d.uploaded_by LEFT JOIN activities a ON a.id=d.activity_id WHERE d.trip_id=? ORDER BY d.id DESC');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
