<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\GestionnaireClientController;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class GestionnaireClientControllerTest extends TestCase
{
    public function testInvalidCsrfTokenStopsClientCreation(): void
    {
        $app = $this->appMock([
            'csrf' => 'wrong-token',
            'nom' => 'Rakoto',
            'prenom' => 'Aina',
            'adresse' => 'Lot II M 12',
        ]);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Formulaire invalide. Rechargez la page et réessayez.');

        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('wrong-token')->willReturn(false);

        $controller = $this->controller($app, $this->database(), $csrfToken, $this->formToken(true));
        $controller->enregistrer();
    }

    public function testMissingFormTokenStopsClientCreation(): void
    {
        $app = $this->appMock([
            'csrf' => 'valid-token',
            'form_token' => 'already-used',
            'nom' => 'Rakoto',
            'prenom' => 'Aina',
            'adresse' => 'Lot II M 12',
        ]);
        $app->expects($this->once())
            ->method('halt')
            ->with(
                403,
                'Ce formulaire a déjà été envoyé ou a expiré. Rechargez la page.'
            );

        $controller = $this->controller(
            $app,
            $this->database(),
            $this->csrfToken(true),
            $this->formToken(false)
        );
        $controller->enregistrer();
    }

    public function testInvalidInputIsPreservedAndFieldErrorsAreRendered(): void
    {
        /** @var array<string, mixed>|null $rendered */
        $rendered = null;
        $renderedView = '';

        $app = $this->appMock([
            'csrf' => 'valid-token',
            'form_token' => 'form-token',
            'nom' => '   ',
            'prenom' => 'Aina',
            'email' => 'not-an-email',
            'telephone' => '034',
            'adresse' => '',
            'ville' => 'Antananarivo',
            'notes' => 'Client fidèle',
        ]);
        $app->expects($this->never())->method('redirect');
        $app->method('render')->willReturnCallback(
            static function (string $view, array $data) use (&$rendered, &$renderedView): void {
                $renderedView = $view;
                $rendered = $data;
            }
        );

        $controller = $this->controller(
            $app,
            $this->database(),
            $this->csrfToken(true),
            $this->formToken(true)
        );
        $controller->enregistrer();

        self::assertSame('gestionnaire/clients/formulaire', $renderedView);
        self::assertIsArray($rendered);
        $erreurs = $rendered['erreurs'];
        self::assertIsArray($erreurs);
        self::assertArrayHasKey('nom', $erreurs);
        self::assertArrayHasKey('email', $erreurs);
        self::assertArrayHasKey('adresse', $erreurs);
        $valeurs = $rendered['valeurs'];
        self::assertIsArray($valeurs);
        self::assertSame('Aina', $valeurs['prenom']);
        self::assertSame('Antananarivo', $valeurs['ville']);
        self::assertSame('Client fidèle', $valeurs['notes']);
    }

    public function testValidClientIsCreatedAndRedirectedToItsDetail(): void
    {
        $app = $this->appMock([
            'csrf' => 'valid-token',
            'form_token' => 'form-token',
            'nom' => 'Rakoto',
            'prenom' => 'Aina',
            'email' => 'Aina.Rakoto@Example.com',
            'telephone' => '0340000000',
            'adresse' => 'Lot II M 12',
            'ville' => 'Antananarivo',
            'notes' => '',
        ]);
        $app->method('get')->with('flight.base_url')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/clients/1');

        $session = $this->sessionMock();
        $session->expects($this->once())
            ->method('set')
            ->with('gestionnaire_success', 'Le client a été ajouté.');

        $db = $this->database();
        $controller = new GestionnaireClientController(
            $app,
            $db,
            $session,
            $this->csrfToken(true),
            $this->formToken(true)
        );
        $controller->enregistrer();

        $statement = $db->query(
            "SELECT nom, prenom, email FROM client WHERE id = 1"
        );
        self::assertNotFalse($statement);
        $client = $statement->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($client);
        self::assertSame('Rakoto', $client['nom']);
        self::assertSame('Aina', $client['prenom']);
        self::assertSame('aina.rakoto@example.com', $client['email']);
    }

    /**
     * @param array<string, string> $data
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function appMock(array $data): Engine
    {
        $request = new class ($data) {
            /** @var \ArrayObject<string, string> */
            public $data;

            /**
             * @param array<string, string> $data
             */
            public function __construct(array $data)
            {
                $this->data = new \ArrayObject($data);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'halt', 'redirect', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
        $app->method('halt')->willReturn(null);
        $app->method('redirect')->willReturn(null);
        $app->method('render')->willReturn(null);

        return $app;
    }

    private function controller(
        Engine $app,
        SimplePdo $db,
        CsrfToken $csrfToken,
        FormToken $formToken
    ): GestionnaireClientController {
        return new GestionnaireClientController(
            $app,
            $db,
            $this->sessionMock(),
            $csrfToken,
            $formToken
        );
    }

    private function csrfToken(bool $valid): CsrfToken
    {
        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->willReturn($valid);
        $csrfToken->method('generate')->willReturn('csrf-token');

        return $csrfToken;
    }

    private function formToken(bool $valid): FormToken
    {
        $formToken = $this->createMock(FormToken::class);
        $formToken->method('consume')->willReturn($valid);
        $formToken->method('isValid')->willReturn($valid);
        $formToken->method('generate')->willReturn('form-token');

        return $formToken;
    }

    /**
     * @return Session&\PHPUnit\Framework\MockObject\MockObject
     */
    private function sessionMock(): Session
    {
        $session = $this->createMock(Session::class);
        $session->method('get')->willReturnCallback(
            static function (string $key): mixed {
                return $key === 'utilisateur' ? ['id' => 1, 'nom' => 'Test'] : null;
            }
        );

        return $session;
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT COLLATE NOCASE,
                telephone TEXT,
                adresse TEXT NOT NULL,
                ville TEXT,
                notes TEXT,
                utilisateur_id INTEGER,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_modification TEXT,
                deleted_at TEXT
            )'
        );

        return $db;
    }
}
