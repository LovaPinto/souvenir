<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\AuthContext;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthContextTest extends TestCase
{
    /**
     * @param array<string,mixed>|null $utilisateur
     */
    private function useSession(?array $utilisateur): void
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);

        if ($utilisateur !== null) {
            $session->set('utilisateur', $utilisateur);
        }

        AuthContext::setSession($session);
    }

    public function testReturnsNullWhenNoUserInSession(): void
    {
        $this->useSession(null);

        $this->assertNull(AuthContext::user());
        $this->assertFalse(AuthContext::isAuthenticated());
        $this->assertSame('', AuthContext::role());
        $this->assertFalse(AuthContext::isAdmin());
    }

    public function testDetectsUserRole(): void
    {
        $this->useSession([
            'id' => 10,
            'prenom' => 'John',
            'role' => 'USER',
        ]);

        $this->assertTrue(AuthContext::isAuthenticated());
        $this->assertSame('USER', AuthContext::role());
        $this->assertFalse(AuthContext::isAdmin());
    }

    public function testDetectsAdminRole(): void
    {
        $this->useSession([
            'id' => 1,
            'prenom' => 'Admin',
            'role' => 'admin',
        ]);

        $this->assertSame('ADMIN', AuthContext::role());
        $this->assertTrue(AuthContext::isAdmin());
    }
}
