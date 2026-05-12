<?php

use PHPUnit\Framework\TestCase;

final class AuthorizationTest extends TestCase
{
    private string $ownerEmail = 'unit_owner_test@example.com';
    private string $memberEmail = 'unit_member_test@example.com';
    private ?int $ownerId = null;
    private ?int $memberId = null;
    private ?int $tripId = null;

    protected function setUp(): void
    {
        unset($_SESSION['user']);
        $this->cleanTestData();

        $password = password_hash('test12345', PASSWORD_BCRYPT);

        db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute(['Unit Owner', $this->ownerEmail, $password, 'member']);
        $this->ownerId = (int) db()->lastInsertId();

        db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute(['Unit Member', $this->memberEmail, $password, 'member']);
        $this->memberId = (int) db()->lastInsertId();

        db()->prepare('INSERT INTO trips (name, destination, start_date, end_date, budget, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute(['Unit Trip', 'Test City', '2026-05-01', '2026-05-07', 1000, 'Planning', $this->ownerId]);
        $this->tripId = (int) db()->lastInsertId();
    }

    protected function tearDown(): void
    {
        $this->cleanTestData();
        unset($_SESSION['user']);
    }

    private function cleanTestData(): void
    {
        db()->prepare('DELETE FROM users WHERE email IN (?, ?)')->execute([$this->ownerEmail, $this->memberEmail]);
    }

    public function testSessionStoresLoggedInUser(): void
    {
        $_SESSION['user'] = [
            'id' => $this->memberId,
            'name' => 'Unit Member',
            'email' => $this->memberEmail,
            'role' => 'member'
        ];

        $this->assertTrue(isLogged());
        $this->assertSame('member', user()['role']);
    }

    public function testNormalUserIsNotAdmin(): void
    {
        $_SESSION['user'] = [
            'id' => $this->memberId,
            'name' => 'Unit Member',
            'email' => $this->memberEmail,
            'role' => 'member'
        ];

        $this->assertNotSame('admin', user()['role']);
    }

    public function testAdminRoleIsRecognized(): void
    {
        $_SESSION['user'] = [
            'id' => 999999,
            'name' => 'Unit Admin',
            'email' => 'unit_admin_test@example.com',
            'role' => 'admin'
        ];

        $this->assertSame('admin', user()['role']);
        $this->assertSame('admin', currentTripRole($this->tripId));
        $this->assertTrue(canManageTrip($this->tripId));
    }

    public function testTripMemberRoleIsDetected(): void
    {
        db()->prepare('INSERT INTO trip_members (trip_id, user_id, role) VALUES (?, ?, ?)')
            ->execute([$this->tripId, $this->memberId, 'member']);

        $_SESSION['user'] = [
            'id' => $this->memberId,
            'name' => 'Unit Member',
            'email' => $this->memberEmail,
            'role' => 'member'
        ];

        $this->assertSame('member', currentTripRole($this->tripId));
        $this->assertFalse(canManageTrip($this->tripId));
    }

    public function testEditorCanManageTrip(): void
    {
        db()->prepare('INSERT INTO trip_members (trip_id, user_id, role) VALUES (?, ?, ?)')
            ->execute([$this->tripId, $this->memberId, 'editor']);

        $_SESSION['user'] = [
            'id' => $this->memberId,
            'name' => 'Unit Member',
            'email' => $this->memberEmail,
            'role' => 'member'
        ];

        $this->assertSame('editor', currentTripRole($this->tripId));
        $this->assertTrue(canManageTrip($this->tripId));
    }

    public function testNonTripMemberHasNoTripAccessRole(): void
    {
        $_SESSION['user'] = [
            'id' => $this->memberId,
            'name' => 'Unit Member',
            'email' => $this->memberEmail,
            'role' => 'member'
        ];

        $this->assertNull(currentTripRole($this->tripId));
        $this->assertFalse(canManageTrip($this->tripId));
    }
}
