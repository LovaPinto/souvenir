<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\GestionnaireController;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class GestionnaireControllerTest extends TestCase
{
    public function testDashboardRendersManagerNavigationAndSessionUser(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/dashboard',
                $this->callback(static function (array $data): bool {
                    return $data['active_section'] === 'dashboard'
                        && count($data['menu_items']) === 9
                        && $data['utilisateur']['prenom'] === 'Aina'
                        && $data['csrf_token'] === 'csrf-value';
                })
            );

        $session = $this->createMock(Session::class);
        $session->method('get')
            ->with('utilisateur')
            ->willReturn(['id' => 7, 'prenom' => 'Aina']);
        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('generate')->willReturn('csrf-value');

        (new GestionnaireController($app, $session, $csrfToken))->index();
    }

    public function testKnownSectionRendersWithoutManagementData(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/section',
                $this->callback(static function (array $data): bool {
                    return $data['active_section'] === 'produits'
                        && $data['heading'] === 'Gestion des produits';
                })
            );

        $session = $this->createMock(Session::class);
        $session->method('get')->willReturn(['id' => 7]);
        $csrfToken = $this->createMock(CsrfToken::class);

        (new GestionnaireController($app, $session, $csrfToken))->section('produits');
    }

    public function testUnknownSectionReturnsNotFound(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Page introuvable.');

        $session = $this->createMock(Session::class);
        $csrfToken = $this->createMock(CsrfToken::class);

        (new GestionnaireController($app, $session, $csrfToken))->section('inconnu');
    }
}
