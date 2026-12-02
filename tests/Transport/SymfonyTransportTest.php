<?php

declare(strict_types=1);

namespace Larafony\Mail\Symfony\Tests\Transport;

use Larafony\Framework\Mail\Address;
use Larafony\Framework\Mail\Contracts\TransportContract;
use Larafony\Framework\Mail\Message\Email as LarafonyEmail;
use Larafony\Mail\Symfony\Transport\SymfonyTransport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[CoversClass(SymfonyTransport::class)]
final class SymfonyTransportTest extends TestCase
{
    public function testImplementsTransportContract(): void
    {
        $transport = SymfonyTransport::fromDsn('null://null');

        $this->assertInstanceOf(TransportContract::class, $transport);
    }

    public function testCreatesFromDsn(): void
    {
        $transport = SymfonyTransport::fromDsn('null://null');

        $this->assertInstanceOf(SymfonyTransport::class, $transport);
    }

    public function testCreatesFromMailer(): void
    {
        $mailer = $this->createStub(MailerInterface::class);

        $transport = SymfonyTransport::fromMailer($mailer);

        $this->assertInstanceOf(SymfonyTransport::class, $transport);
    }

    public function testExposesMailerInstance(): void
    {
        $transport = SymfonyTransport::fromDsn('null://null');

        $this->assertInstanceOf(MailerInterface::class, $transport->getMailer());
    }

    public function testSendsLarafonyEmail(): void
    {
        $sentEmail = null;

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send')
            ->willReturnCallback(function (Email $email) use (&$sentEmail): void {
                $sentEmail = $email;
            });

        $transport = SymfonyTransport::fromMailer($mailer);

        $email = new LarafonyEmail(
            from: new Address('sender@example.com', 'Sender'),
            to: [new Address('recipient@example.com', 'Recipient')],
            subject: 'Test Subject',
            textBody: 'Test Body',
            htmlBody: '<p>Test Body</p>',
        );

        $transport->send($email);

        $this->assertNotNull($sentEmail);
        $this->assertSame('Test Subject', $sentEmail->getSubject());
        $this->assertSame('Test Body', $sentEmail->getTextBody());
        $this->assertSame('<p>Test Body</p>', $sentEmail->getHtmlBody());
    }

    public function testConvertsAllRecipients(): void
    {
        $sentEmail = null;

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send')
            ->willReturnCallback(function (Email $email) use (&$sentEmail): void {
                $sentEmail = $email;
            });

        $transport = SymfonyTransport::fromMailer($mailer);

        $email = new LarafonyEmail(
            from: new Address('sender@example.com'),
            to: [
                new Address('to1@example.com'),
                new Address('to2@example.com'),
            ],
            cc: [new Address('cc@example.com')],
            bcc: [new Address('bcc@example.com')],
            replyTo: new Address('reply@example.com'),
            subject: 'Test',
        );

        $transport->send($email);

        $this->assertNotNull($sentEmail);
        $this->assertCount(2, $sentEmail->getTo());
        $this->assertCount(1, $sentEmail->getCc());
        $this->assertCount(1, $sentEmail->getBcc());
        $this->assertCount(1, $sentEmail->getReplyTo());
    }

    public function testSendsSymfonyEmailDirectly(): void
    {
        $sentEmail = null;

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send')
            ->willReturnCallback(function (Email $email) use (&$sentEmail): void {
                $sentEmail = $email;
            });

        $transport = SymfonyTransport::fromMailer($mailer);

        $email = (new Email())
            ->from('sender@example.com')
            ->to('recipient@example.com')
            ->subject('Direct Symfony Email')
            ->text('Body');

        $transport->sendSymfonyEmail($email);

        $this->assertNotNull($sentEmail);
        $this->assertSame('Direct Symfony Email', $sentEmail->getSubject());
    }

    public function testHandlesEmptyOptionalFields(): void
    {
        $sentEmail = null;

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send')
            ->willReturnCallback(function (Email $email) use (&$sentEmail): void {
                $sentEmail = $email;
            });

        $transport = SymfonyTransport::fromMailer($mailer);

        $email = new LarafonyEmail(
            from: new Address('sender@example.com'),
            to: [new Address('recipient@example.com')],
        );

        $transport->send($email);

        $this->assertNotNull($sentEmail);
        $this->assertNull($sentEmail->getSubject());
    }
}
