<?php
class ActivityController {
    public function handleActions(int $tripId): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_activity_id']) && canManageTrip($tripId)) {
            $this->deleteActivity($tripId, (int)$_POST['delete_activity_id']);
            $this->redirect($tripId);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_activity_id'])) {
            $this->addComment($tripId, (int)$_POST['comment_activity_id'], trim($_POST['comment_content'] ?? ''));
            $this->redirect($tripId);
        }

        if (isset($_GET['approve']) && canManageTrip($tripId)) {
            $this->approve($tripId, (int)$_GET['approve']);
            $this->redirect($tripId);
        }

        if (isset($_GET['reject']) && canManageTrip($tripId)) {
            $this->reject($tripId, (int)$_GET['reject']);
            $this->redirect($tripId);
        }

        if (isset($_GET['rsvp'])) {
            $this->rsvp((int)$_GET['activity'], $_GET['rsvp']);
            $this->redirect($tripId);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
            $this->createActivity($tripId, $_POST);
            $this->redirect($tripId);
        }
    }

    private function redirect(int $tripId): void {
        header('Location: activities.php?trip_id=' . $tripId);
        exit;
    }

    public function deleteActivity(int $tripId, int $activityId): void {
        $check = db()->prepare('SELECT name FROM activities WHERE id=? AND trip_id=?');
        $check->execute([$activityId, $tripId]);
        $activityName = $check->fetchColumn();
        db()->prepare('DELETE FROM activities WHERE id=? AND trip_id=?')->execute([$activityId, $tripId]);
        audit('Delete Activity', $activityName ?: ('Activity #' . $activityId));
    }

    public function addComment(int $tripId, int $activityId, string $content): void {
        $check = db()->prepare('SELECT id FROM activities WHERE id=? AND trip_id=?');
        $check->execute([$activityId, $tripId]);
        if ($content !== '' && $check->fetchColumn()) {
            db()->prepare('INSERT INTO activity_comments(activity_id,user_id,content) VALUES(?,?,?)')->execute([$activityId, user()['id'], $content]);
            audit('Add Activity Comment', $content);
        }
    }

    public function approve(int $tripId, int $activityId): void {
        db()->prepare('UPDATE activities SET status="Confirmed" WHERE id=? AND trip_id=?')->execute([$activityId, $tripId]);
        audit('Approve Activity');
    }

    public function reject(int $tripId, int $activityId): void {
        db()->prepare('UPDATE activities SET status="Rejected" WHERE id=? AND trip_id=?')->execute([$activityId, $tripId]);
        audit('Reject Activity');
    }

    public function rsvp(int $activityId, string $response): void {
        db()->prepare('INSERT INTO activity_rsvps(activity_id,user_id,response) VALUES(?,?,?) ON DUPLICATE KEY UPDATE response=VALUES(response)')->execute([$activityId, user()['id'], $response]);
    }

    public function createActivity(int $tripId, array $data): void {
        $status = canManageTrip($tripId) && isset($data['confirm_now']) ? 'Confirmed' : 'Pending';
        db()->prepare('INSERT INTO activities(trip_id,created_by,name,activity_date,start_time,end_time,location,status) VALUES(?,?,?,?,?,?,?,?)')->execute([
            $tripId,
            user()['id'],
            $data['name'],
            $data['activity_date'],
            $data['start_time'],
            $data['end_time'],
            $data['location'],
            $status
        ]);
        audit('Add/Suggest Activity', $data['name']);
    }

    public function listActivities(int $tripId): array {
        $rows = db()->prepare('SELECT a.*,u.name creator,(SELECT response FROM activity_rsvps r WHERE r.activity_id=a.id AND r.user_id=?) my_rsvp FROM activities a JOIN users u ON u.id=a.created_by WHERE trip_id=? ORDER BY activity_date,start_time');
        $rows->execute([user()['id'], $tripId]);
        return $rows->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listComments(int $activityId): array {
        $comments = db()->prepare('SELECT c.*,u.name FROM activity_comments c JOIN users u ON u.id=c.user_id WHERE c.activity_id=? ORDER BY c.id DESC');
        $comments->execute([$activityId]);
        return $comments->fetchAll(PDO::FETCH_ASSOC);
    }

    public function checkConflict(int $tripId, string $date, string $start, string $end): array {
        $stmt = db()->prepare('SELECT name FROM activities WHERE trip_id=? AND activity_date=? AND status<>"Rejected" AND NOT(end_time<=? OR start_time>=?)');
        $stmt->execute([$tripId, $date, $start, $end]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return ['conflict' => count($rows) > 0, 'items' => $rows];
    }
}
?>
