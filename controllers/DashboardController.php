<?php
class DashboardController {
    public function getDashboardData(): array {
        requireLogin();
        $uid = user()['id'];

        $tripCount = db()->prepare('SELECT COUNT(*) FROM trip_members WHERE user_id=?');
        $tripCount->execute([$uid]);

        $activityCount = db()->prepare('SELECT COUNT(*) FROM activities a JOIN trip_members tm ON tm.trip_id=a.trip_id WHERE tm.user_id=?');
        $activityCount->execute([$uid]);

        $expenseTotal = db()->prepare('SELECT COALESCE(SUM(e.amount),0) FROM expenses e JOIN trip_members tm ON tm.trip_id=e.trip_id WHERE tm.user_id=?');
        $expenseTotal->execute([$uid]);

        $notifications = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 5');
        $notifications->execute([$uid]);

        return [
            'trip_count' => (int)$tripCount->fetchColumn(),
            'activity_count' => (int)$activityCount->fetchColumn(),
            'expense_total' => (float)$expenseTotal->fetchColumn(),
            'notifications' => $notifications->fetchAll(PDO::FETCH_ASSOC)
        ];
    }
}
?>
