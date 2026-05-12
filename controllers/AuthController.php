<?php
class AuthController {
    public function login(): string {
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = db()->prepare('SELECT * FROM users WHERE email=?');
            $stmt->execute([$_POST['email']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($_POST['password'], $user['password'])) {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
                header('Location: ../pages/dashboard.php');
                exit;
            }
            $err = 'Invalid email or password';
        }
        return $err;
    }

    public function register(): string {
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $check = db()->prepare('SELECT id FROM users WHERE email=?');
            $check->execute([$_POST['email']]);
            if ($check->fetch()) {
                return 'Email already exists.';
            }

            $hashedPassword = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $stmt = db()->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
            $stmt->execute([$_POST['name'], $_POST['email'], $hashedPassword, 'member']);
            header('Location: login.php');
            exit;
        }
        return $err;
    }

    public function logout(): void {
        session_unset();
        session_destroy();
        header('Location: login.php');
        exit;
    }
}
?>
