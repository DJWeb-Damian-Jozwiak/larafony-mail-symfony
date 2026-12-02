<?php

declare(strict_types=1);

namespace Larafony\Mail\Symfony\Tests\Transport;

use Larafony\Mail\Symfony\Transport\SymfonyTransport;
use Larafony\Mail\Symfony\Transport\SymfonyTransportFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SymfonyTransportFactory::class)]
final class SymfonyTransportFactoryTest extends TestCase
{
    public function testCreatesNullTransport(): void
    {
        $transport = SymfonyTransportFactory::null();

        $this->assertInstanceOf(SymfonyTransport::class, $transport);
    }

    public function testCreatesNativeTransport(): void
    {
        $transport = SymfonyTransportFactory::native();

        $this->assertInstanceOf(SymfonyTransport::class, $transport);
    }

    public function testCreatesSendmailTransport(): void
    {
        $transport = SymfonyTransportFactory::sendmail();

        $this->assertInstanceOf(SymfonyTransport::class, $transport);
    }

    public function testCreatesSendmailTransportWithCustomCommand(): void
    {
        $transport = SymfonyTransportFactory::sendmail('/usr/sbin/sendmail -bs');

        $this->assertInstanceOf(SymfonyTransport::class, $transport);
    }
}
