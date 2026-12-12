<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\AuthContext;
use App\Utils\CsrfToken;
use flight\Session;
use PHPUnit\Framework\TestCase;

class SidebarTest extends TestCase
{
    private ?Session $session = null;

    /** @var string|null */
    private $previousRequestUri;

    protected function setUp(): void
    {
        $this->previousRequestUri = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/souvenirs';
    }

    protected function tearDown(): void
    {
        if ($this->previousRequestUri === null) {
            unset($_SERVER['REQUEST_URI']);
        } else {
            $_SERVER['REQUEST_URI'] = $this->previousRequestUri;
        }
    }

    private function renderSidebar(string $role): string
    {
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $this->session->set('utilisateur', [
            'id' => 1,
            'prenom' => 'John',
            'role' => $role,
        ]);

        AuthContext::setSession($this->session);

        ob_start();
        require __DIR__ . '/../../app/views/layouts/sidebar.php';

        return (string) ob_get_clean();
    }

    public function testUserSidebarHidesAdminLinks(): void
    {
        $html = $this->renderSidebar('USER');

        $this->assertStringNotContainsString('Tableau de bord', $html);
        $this->assertStringNotContainsString('Mes catégories', $html);
        $this->assertStringNotContainsString('Journal des actions', $html);
        $this->assertStringContainsString('Mes souvenirs', $html);
        $this->assertStringContainsString('Déconnexion', $html);
        $this->assertStringContainsString('action="/logout"', $html);
    }

    public function testLogoutFormContainsValidCsrfToken(): void
    {
        $html = $this->renderSidebar('USER');
        self::assertInstanceOf(Session::class, $this->session);

        $token = $this->session->get('auth_csrf');
        self::assertIsString($token);
        self::assertStringContainsString(
            'name="csrf" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '"',
            $html
        );
        self::assertTrue((new CsrfToken($this->session))->isValid($token));
    }

    public function testAdminSidebarKeepsDashboardAndCategories(): void
    {
        $html = $this->renderSidebar('ADMIN');

        $this->assertStringContainsString('Tableau de bord', $html);
        $this->assertStringContainsString('Mes catégories', $html);
        $this->assertStringContainsString('Journal des actions', $html);
        $this->assertStringContainsString('Déconnexion', $html);
    }
}
