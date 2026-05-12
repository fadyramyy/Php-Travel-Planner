<?php
class AdminController {
    public function handleUserActions(): void {
        requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['role'])) {
            db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$_POST['role'], (int)$_POST['id']]);
            audit('Admin Update User Role', 'User #' . (int)$_POST['id'] . ' became ' . $_POST['role']);
            header('Location: users.php');
            exit;
        }

        if (isset($_GET['delete'])) {
            db()->prepare('DELETE FROM users WHERE id=?')->execute([(int)$_GET['delete']]);
            audit('Admin Delete User', 'User #' . (int)$_GET['delete']);
            header('Location: users.php');
            exit;
        }
    }

    public function listUsers(): array {
        return db()->query('SELECT * FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
