<?php
class TripController {
    public function handleTripsPageActions(): void {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_trip_id'])) {
            $this->deleteTrip((int)$_POST['delete_trip_id']);
            header('Location: trips.php');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tripId = $this->createTrip($_POST);
            header('Location: trip_details.php?id=' . $tripId);
            exit;
        }
    }

    public function createTrip(array $data): int {
        $stmt = db()->prepare('INSERT INTO trips(name,destination,start_date,end_date,budget,created_by) VALUES(?,?,?,?,?,?)');
        $stmt->execute([
            $data['name'],
            $data['destination'],
            $data['start_date'],
            $data['end_date'],
            $data['budget'] ?: 0,
            user()['id']
        ]);
        $tripId = (int)db()->lastInsertId();
        db()->prepare('INSERT INTO trip_members(trip_id,user_id,role) VALUES(?,?,?)')->execute([$tripId, user()['id'], 'organizer']);
        audit('Create Trip', $data['name']);
        return $tripId;
    }

    public function deleteTrip(int $tripId): void {
        if (in_array(currentTripRole($tripId), ['admin','organizer'])) {
            $trip = getTrip($tripId);
            db()->prepare('DELETE FROM trips WHERE id=?')->execute([$tripId]);
            audit('Delete Trip', $trip ? $trip['name'] : ('Trip #' . $tripId));
        }
    }

    public function listTripsForCurrentUser(): array {
        if (user()['role'] === 'admin') {
            $stmt = db()->query('SELECT t.*, u.name creator FROM trips t JOIN users u ON u.id=t.created_by ORDER BY t.id DESC');
        } else {
            $stmt = db()->prepare('SELECT t.*, u.name creator, tm.role member_role FROM trips t JOIN trip_members tm ON tm.trip_id=t.id JOIN users u ON u.id=t.created_by WHERE tm.user_id=? ORDER BY t.id DESC');
            $stmt->execute([user()['id']]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function handleTripDetailsActions(int $tripId, array $trip): string {
        $message = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_email']) && canManageTrip($tripId)) {
            $message = $this->addMember($tripId, $trip, trim($_POST['member_email']), $_POST['member_role']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_member_role']) && canManageTrip($tripId)) {
            $message = $this->updateMemberRole($tripId, (int)$_POST['member_user_id'], $_POST['new_role']);
        }

        return $message;
    }

    public function addMember(int $tripId, array $trip, string $email, string $role): string {
        $stmt = db()->prepare('SELECT id,name FROM users WHERE email=?');
        $stmt->execute([$email]);
        $newUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$newUser) {
            return 'No registered user found with this email. Ask them to register first.';
        }

        db()->prepare('INSERT IGNORE INTO trip_members(trip_id,user_id,role) VALUES(?,?,?)')->execute([$tripId, $newUser['id'], $role]);
        notifyUser($newUser['id'], 'You were added to trip: ' . $trip['name']);
        audit('Add Trip Member', $newUser['name'] . ' to ' . $trip['name']);
        return 'Member added successfully.';
    }

    public function updateMemberRole(int $tripId, int $memberUserId, string $newRole): string {
        if (in_array($newRole, ['organizer','editor','member'])) {
            db()->prepare('UPDATE trip_members SET role=? WHERE trip_id=? AND user_id=?')->execute([$newRole, $tripId, $memberUserId]);
            audit('Update Member Role', 'User #' . $memberUserId . ' became ' . $newRole);
            return 'Member role updated.';
        }
        return 'Invalid role selected.';
    }

    public function getMembers(int $tripId): array {
        $stmt = db()->prepare('SELECT u.id,u.name,u.email,tm.role FROM trip_members tm JOIN users u ON u.id=tm.user_id WHERE tm.trip_id=? ORDER BY FIELD(tm.role,"organizer","editor","member"),u.name');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStats(int $tripId): array {
        $stats = [];
        foreach (['activities','polls','expenses','documents'] as $table) {
            $stmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE trip_id=?");
            $stmt->execute([$tripId]);
            $stats[$table] = $stmt->fetchColumn();
        }
        return $stats;
    }
}
?>
