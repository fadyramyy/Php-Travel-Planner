<?php
class PollController {
    public function handleActions(int $tripId): void {
        // Simulated automatic poll closing: every time the polls page opens, expired open polls are closed.
        $this->closeExpiredPolls($tripId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question'])) {
            $this->createPoll($tripId, $_POST);
            $this->redirect($tripId);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_poll_id']) && canManageTrip($tripId)) {
            $this->deletePoll($tripId, (int)$_POST['delete_poll_id']);
            $this->redirect($tripId);
        }

        if (isset($_GET['vote'])) {
            $this->vote((int)$_GET['poll'], (int)$_GET['vote']);
            $this->redirect($tripId);
        }

        if (isset($_GET['close']) && canManageTrip($tripId)) {
            $this->closePoll($tripId, (int)$_GET['close']);
            $this->redirect($tripId);
        }
    }

    private function redirect(int $tripId): void {
        header('Location: polls.php?trip_id=' . $tripId);
        exit;
    }

    public function closeExpiredPolls(int $tripId): void {
        db()->prepare('UPDATE polls SET status="closed" WHERE trip_id=? AND status="open" AND deadline < NOW()')->execute([$tripId]);
    }

    public function createPoll(int $tripId, array $data): void {
        db()->prepare('INSERT INTO polls(trip_id,created_by,question,deadline) VALUES(?,?,?,?)')->execute([$tripId, user()['id'], $data['question'], $data['deadline']]);
        $pollId = (int)db()->lastInsertId();
        foreach (preg_split('/\r\n|\r|\n/', $data['options']) as $option) {
            $option = trim($option);
            if ($option !== '') {
                db()->prepare('INSERT INTO poll_options(poll_id,option_text) VALUES(?,?)')->execute([$pollId, $option]);
            }
        }
        audit('Create Poll', $data['question']);
    }

    public function deletePoll(int $tripId, int $pollId): void {
        $check = db()->prepare('SELECT question FROM polls WHERE id=? AND trip_id=?');
        $check->execute([$pollId, $tripId]);
        $question = $check->fetchColumn();
        db()->prepare('DELETE FROM polls WHERE id=? AND trip_id=?')->execute([$pollId, $tripId]);
        audit('Delete Poll', $question ?: ('Poll #' . $pollId));
    }

    public function vote(int $pollId, int $optionId): void {
        db()->prepare('INSERT INTO votes(poll_id,option_id,user_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE option_id=VALUES(option_id)')->execute([$pollId, $optionId, user()['id']]);
    }

    public function closePoll(int $tripId, int $pollId): void {
        db()->prepare('UPDATE polls SET status="closed" WHERE id=? AND trip_id=?')->execute([$pollId, $tripId]);
    }

    public function listPolls(int $tripId): array {
        $stmt = db()->prepare('SELECT p.*,u.name creator,(SELECT COUNT(*) FROM votes v WHERE v.poll_id=p.id) total_votes FROM polls p JOIN users u ON u.id=p.created_by WHERE p.trip_id=? ORDER BY p.id DESC');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listOptions(int $pollId): array {
        $stmt = db()->prepare('SELECT o.*,COUNT(v.id) c FROM poll_options o LEFT JOIN votes v ON v.option_id=o.id WHERE o.poll_id=? GROUP BY o.id ORDER BY c DESC,o.id');
        $stmt->execute([$pollId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
