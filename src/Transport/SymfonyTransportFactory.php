<?php

declare(strict_types=1);

namespace Larafony\Mail\Symfony\Transport;

/**
 * Factory for creating pre-configured Symfony transport instances.
 *
 * Provides convenient methods for common transport configurations.
 */
final class SymfonyTransportFactory
{
    /**
     * Create SMTP transport.
     *
     * @param string $host SMTP server hostname
     * @param int $port SMTP port (587 for TLS, 465 for SSL)
     * @param string|null $username SMTP username
     * @param string|null $password SMTP password
     * @param string $encryption Encryption type (tls, ssl, or empty)
     */
    public static function smtp(
        string $host,
        int $port = 587,
        ?string $username = null,
        ?string $password = null,
        string $encryption = 'tls',
    ): SymfonyTransport {
        $auth = '';
        if ($username !== null && $password !== null) {
            $auth = urlencode($username) . ':' . urlencode($password) . '@';
        }

        $dsn = sprintf(
            'smtp://%s%s:%d%s',
            $auth,
            $host,
            $port,
            $encryption !== '' ? '?encryption=' . $encryption : ''
        );

        return SymfonyTransport::fromDsn($dsn);
    }

    /**
     * Create sendmail transport.
     */
    public static function sendmail(?string $command = null): SymfonyTransport
    {
        $dsn = 'sendmail://default';
        if ($command !== null) {
            $dsn .= '?command=' . urlencode($command);
        }

        return SymfonyTransport::fromDsn($dsn);
    }

    /**
     * Create native PHP mail() transport.
     */
    public static function native(): SymfonyTransport
    {
        return SymfonyTransport::fromDsn('native://default');
    }

    /**
     * Create null transport for testing.
     */
    public static function null(): SymfonyTransport
    {
        return SymfonyTransport::fromDsn('null://null');
    }

    /**
     * Create Mailgun API transport.
     *
     * @param string $apiKey Mailgun API key
     * @param string $domain Mailgun domain
     * @param string $region Region (us or eu)
     */
    public static function mailgun(
        string $apiKey,
        string $domain,
        string $region = 'us',
    ): SymfonyTransport {
        $dsn = sprintf(
            'mailgun+api://%s@%s?domain=%s',
            urlencode($apiKey),
            $region === 'eu' ? 'api.eu.mailgun.net' : 'default',
            urlencode($domain)
        );

        return SymfonyTransport::fromDsn($dsn);
    }

    /**
     * Create Amazon SES API transport.
     *
     * @param string $accessKey AWS access key
     * @param string $secretKey AWS secret key
     * @param string $region AWS region
     */
    public static function ses(
        string $accessKey,
        string $secretKey,
        string $region = 'us-east-1',
    ): SymfonyTransport {
        $dsn = sprintf(
            'ses+api://%s:%s@%s',
            urlencode($accessKey),
            urlencode($secretKey),
            $region
        );

        return SymfonyTransport::fromDsn($dsn);
    }

    /**
     * Create Postmark API transport.
     *
     * @param string $apiToken Postmark server API token
     */
    public static function postmark(string $apiToken): SymfonyTransport
    {
        $dsn = sprintf('postmark+api://%s@default', urlencode($apiToken));

        return SymfonyTransport::fromDsn($dsn);
    }

    /**
     * Create SendGrid API transport.
     *
     * @param string $apiKey SendGrid API key
     */
    public static function sendgrid(string $apiKey): SymfonyTransport
    {
        $dsn = sprintf('sendgrid+api://%s@default', urlencode($apiKey));

        return SymfonyTransport::fromDsn($dsn);
    }
}
