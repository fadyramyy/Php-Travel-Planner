<?php

use PHPUnit\Framework\TestCase;

final class AuthenticationTest extends TestCase
{
    private string $testEmail = 'unit_auth_test@example.com';

    protected function setUp(): void
    {
        unset($_SESSION['user']);
        db()->prepare('DELETE FROM users WHERE email = ?')->execute([$this->testEmail]);
    }

    protected function tearDown(): void
    {
        db()->prepare('DELETE FROM users WHERE email = ?')->execute([$this->testEmail]);
        unset($_SESSION['user']);
    }

    public function testPasswordIsStoredAsHash(): void
    {
        $plainPassword = 'test12345';
        $hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT);

        $this->assertNotSame($plainPassword, $hashedPassword);
        $this->assertTrue(password_verify($plainPassword, $hashedPassword));
    }

    public function testWrongPasswordIsRejected(): void
    {
        $hashedPassword = password_hash('correctPassword', PASSWORD_BCRYPT);

        $this->assertFalse(password_verify('wrongPassword', $hashedPassword));
    }

    public function testRegisterStoresUserWithHashedPassword(): void
    {
        $plainPassword = 'test12345';
        $hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT);

        $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->execute(['Unit Auth User', $this->testEmail, $hashedPassword, 'member']);

        $select = db()->prepare('SELECT * FROM users WHERE email = ?');
        $select->execute([$this->testEmail]);
        $user = $select->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($user);
        $this->assertSame('Unit Auth User', $user['name']);
        $this->assertSame('member', $user['role']);
        $this->assertNotSame($plainPassword, $user['password']);
        $this->assertTrue(password_verify($plainPassword, $user['password']));
    }

    public function testLoginSucceedsWithCorrectPassword(): void
    {
        $plainPassword = 'test12345';
        $hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT);

        db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute(['Unit Auth User', $this->testEmail, $hashedPassword, 'member']);

        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$this->testEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($user);
        $this->assertTrue(password_verify($plainPassword, $user['password']));
    }

    public function testLoginFailsWithIncorrectPassword(): void
    {
        $plainPassword = 'test12345';
        $hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT);

        db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute(['Unit Auth User', $this->testEmail, $hashedPassword, 'member']);

        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$this->testEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($user);
        $this->assertFalse(password_verify('wrong-password', $user['password']));
    }
}
