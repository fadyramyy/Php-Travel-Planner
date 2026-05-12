<?php
require_once __DIR__ . '/BaseModel.php';

class Activity extends BaseModel {
    public function add(int $tripId, int $createdBy, string $name, string $date, string $start, string $end, string $location, string $status='Pending'): bool {
        $stmt = $this->db->prepare('INSERT INTO activities(trip_id,created_by,name,activity_date,start_time,end_time,location,status) VALUES(?,?,?,?,?,?,?,?)');
        return $stmt->execute([$tripId,$createdBy,$name,$date,$start,$end,$location,$status]);
    }

    public function hasConflict(int $tripId, string $date, string $start, string $end): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM activities WHERE trip_id=? AND activity_date=? AND status!='Rejected' AND (? < end_time AND ? > start_time)");
        $stmt->execute([$tripId,$date,$start,$end]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function approve(int $activityId): bool {
        $stmt = $this->db->prepare("UPDATE activities SET status='Confirmed' WHERE id=?");
        return $stmt->execute([$activityId]);
    }

    public function reject(int $activityId): bool {
        $stmt = $this->db->prepare("UPDATE activities SET status='Rejected' WHERE id=?");
        return $stmt->execute([$activityId]);
    }

    public function rsvp(int $activityId, int $userId, string $response): bool {
        $stmt = $this->db->prepare('INSERT INTO activity_rsvps(activity_id,user_id,response) VALUES(?,?,?) ON DUPLICATE KEY UPDATE response=VALUES(response)');
        return $stmt->execute([$activityId,$userId,$response]);
    }

    public function addComment(int $activityId, int $userId, string $content): bool {
        $stmt = $this->db->prepare('INSERT INTO activity_comments(activity_id,user_id,content) VALUES(?,?,?)');
        return $stmt->execute([$activityId,$userId,$content]);
    }

    public function listByTrip(int $tripId): array {
        $stmt = $this->db->prepare('SELECT a.*,u.name creator FROM activities a JOIN users u ON u.id=a.created_by WHERE a.trip_id=? ORDER BY activity_date,start_time');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
