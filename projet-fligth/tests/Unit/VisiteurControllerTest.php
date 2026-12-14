<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\VisiteurController;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class VisiteurControllerTest extends TestCase
{
    public function testHomeRendersThePublicVisitorPageWithCurrentUser(): void
    {
        $user = ['id' => 12, 'prenom' => 'Aina'];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'visiteur/index',
                $this->callback(static function (array $data) use ($user): bool {
                    return $data['utilisateur'] === $user
                        && $data['title'] === 'My Memories - Vos souvenirs, votre histoire';
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->method('get')
            ->willReturnCallback(static function (string $key) use ($user) {
                return $key === 'utilisateur' ? $user : null;
            });

        (new VisiteurController($app, $session, new CsrfToken($session)))->index();
    }

    public function testBoutiqueWithoutDatabaseShowsItsExplicitDependencyNotice(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'visiteur/boutique',
                $this->callback(static function (array $data): bool {
                    return $data['utilisateur'] === null
                        && $data['title'] === 'Boutique — My Memories'
                        && $data['catalogue_disponible'] === false;
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->method('get')->willReturn(null);

        (new VisiteurController($app, $session, new CsrfToken($session)))
            ->boutiqueIndisponible();
    }
}
