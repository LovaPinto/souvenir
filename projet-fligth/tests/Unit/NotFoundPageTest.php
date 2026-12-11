<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class NotFoundPageTest extends TestCase
{
    public function testNotFoundTemplateRenders404Page(): void
    {
        $views = dirname(__DIR__, 2) . '/app/views';
        $twig = new Environment(new FilesystemLoader($views));

        $html = $twig->render('errors/404.twig', [
            'title' => 'Page introuvable',
            'csp_nonce' => 'test-nonce',
            'base_url' => '/',
        ]);

        $this->assertStringContainsString('404', $html);
        $this->assertStringContainsString('Page introuvable', $html);
        $this->assertStringContainsString('nonce="test-nonce"', $html);
        $this->assertStringContainsString('href="/souvenirs"', $html);
    }

    public function testServicesRegistersCustomNotFoundHandler(): void
    {
        $services = file_get_contents(dirname(__DIR__, 2) . '/app/config/services.php');

        $this->assertNotFalse($services);
        $this->assertStringContainsString("map('notFound'", $services);
        $this->assertStringContainsString("'errors/404'", $services);
    }
}
