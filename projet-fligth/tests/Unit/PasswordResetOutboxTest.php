<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DevelopmentEmailOutbox;
use LogicException;
use PHPUnit\Framework\TestCase;

class PasswordResetOutboxTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR . 'password_reset_outbox_' . bin2hex(random_bytes(8));
        mkdir($this->directory, 0775, true);
    }

    protected function tearDown(): void
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*');
        if ($files !== false) {
            foreach ($files as $file) {
                unlink($file);
            }
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testOutboxWritesTheLatestDevelopmentMessage(): void
    {
        $outbox = new DevelopmentEmailOutbox(
            new Config(['app' => ['env' => 'development']]),
            $this->directory
        );

        $outbox->deliverPasswordReset(
            'user@example.com',
            'https://example.test/mot-de-passe-reinitialiser?token=secret',
            '2026-12-11 12:30:00'
        );

        $contents = file_get_contents(
            $this->directory . DIRECTORY_SEPARATOR . 'password-reset-outbox.json'
        );
        $this->assertIsString($contents);
        $message = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('user@example.com', $message['to']);
        $this->assertSame(
            'https://example.test/mot-de-passe-reinitialiser?token=secret',
            $message['reset_url']
        );
    }

    public function testOutboxCannotExposeSimulatedLinksOutsideDevelopment(): void
    {
        $outbox = new DevelopmentEmailOutbox(
            new Config(['app' => ['env' => 'production']]),
            $this->directory
        );

        $this->expectException(LogicException::class);
        $outbox->deliverPasswordReset(
            'user@example.com',
            'https://example.test/reset',
            '2026-12-11 12:30:00'
        );
    }
}
