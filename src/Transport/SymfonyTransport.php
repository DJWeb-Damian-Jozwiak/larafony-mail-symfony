<?php

declare(strict_types=1);

namespace Larafony\Mail\Symfony\Transport;

use Larafony\Framework\Mail\Contracts\TransportContract;
use Larafony\Framework\Mail\Exceptions\TransportError;
use Larafony\Framework\Mail\Message\Email as LarafonyEmail;
use Larafony\Mail\Symfony\EmailConverter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport as SymfonyTransportFactory;
use Symfony\Component\Mime\Email;

/**
 * Symfony Mailer transport adapter for Larafony.
 *
 * Integrates Symfony Mailer with Larafony's mail system, providing access
 * to all Symfony transport drivers (SMTP, sendmail, API-based services).
 *
 * Supported DSN formats:
 * - smtp://user:pass@smtp.example.com:587
 * - sendmail://default
 * - native://default
 * - null://null (for testing)
 * - API-based: mailgun+api://KEY@default, ses+api://ACCESS_KEY:SECRET_KEY@default
 *
 * Example usage:
 * ```php
 * // SMTP transport
 * $transport = SymfonyTransport::fromDsn('smtp://user:pass@smtp.example.com:587');
 *
 * // Send email
 * $email = (new Email())
 *     ->from(new Address('sender@example.com'))
 *     ->to(new Address('recipient@example.com'))
 *     ->subject('Hello!')
 *     ->text('Hello World');
 *
 * $transport->send($email);
 * ```
 */
final class SymfonyTransport implements TransportContract
{
    public function __construct(
        private readonly MailerInterface $mailer,
    ) {
    }

    /**
     * Create transport from Symfony Mailer DSN.
     *
     * @param string $dsn Transport DSN (e.g., smtp://user:pass@host:port)
     */
    public static function fromDsn(string $dsn): self
    {
        $transport = SymfonyTransportFactory::fromDsn($dsn);
        return new self(new \Symfony\Component\Mailer\Mailer($transport));
    }

    /**
     * Create transport with custom Symfony MailerInterface.
     */
    public static function fromMailer(MailerInterface $mailer): self
    {
        return new self($mailer);
    }

    /**
     * Get the underlying Symfony Mailer.
     */
    public function getMailer(): MailerInterface
    {
        return $this->mailer;
    }

    /**
     * Send a Larafony email message.
     *
     * Converts Larafony's Email to Symfony's Email and sends it.
     */
    public function send(LarafonyEmail $message): void
    {
        try {
            $email = EmailConverter::toSymfony($message);
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            throw new TransportError($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /**
     * Send a native Symfony Email directly.
     *
     * Use this when you need full control over the Symfony Email object.
     */
    public function sendSymfonyEmail(Email $email): void
    {
        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            throw new TransportError($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

}
