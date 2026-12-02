<?php

declare(strict_types=1);

namespace Larafony\Mail\Symfony\ServiceProviders;

use Larafony\Framework\Container\Contracts\ContainerContract;
use Larafony\Framework\Container\ServiceProvider;
use Larafony\Framework\Mail\Contracts\MailerContract;
use Larafony\Framework\Mail\Contracts\TransportContract;
use Larafony\Framework\Mail\Mailer;
use Larafony\Framework\View\ViewManager;
use Larafony\Framework\Web\Config;
use Larafony\Mail\Symfony\Transport\SymfonyTransport;

/**
 * Service provider for Symfony Mailer integration.
 *
 * Registers SymfonyTransport as the TransportContract implementation,
 * replacing Larafony's native SmtpTransport with Symfony Mailer.
 *
 * Also creates a Mailer instance using the Symfony transport,
 * providing full compatibility with Larafony's mail system.
 *
 * Configuration is read from the 'mail' config key:
 * - mail.dsn: Full DSN string (takes precedence)
 * - mail.host, mail.port, mail.username, mail.password, mail.encryption
 */
class SymfonyMailerServiceProvider extends ServiceProvider
{
    public function providers(): array
    {
        return [
            TransportContract::class => SymfonyTransport::class,
            MailerContract::class => Mailer::class,
        ];
    }

    public function boot(ContainerContract $container): void
    {
        parent::boot($container);

        $dsn = $this->buildDsn();
        $transport = SymfonyTransport::fromDsn($dsn);

        /** @var ViewManager $viewManager */
        $viewManager = $container->get(ViewManager::class);

        $mailer = new Mailer($transport, $viewManager);

        $container->set(TransportContract::class, $transport);
        $container->set(SymfonyTransport::class, $transport);
        $container->set(MailerContract::class, $mailer);
        $container->set(Mailer::class, $mailer);
    }

    /**
     * Build DSN from configuration.
     */
    private function buildDsn(): string
    {
        $dsn = Config::get('mail.dsn');
        if ($dsn !== null) {
            return $dsn;
        }

        $host = Config::get('mail.host', 'localhost');
        $port = (int) Config::get('mail.port', 1025);
        $username = Config::get('mail.username');
        $password = Config::get('mail.password');
        $encryption = Config::get('mail.encryption');

        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            'tls' => 'smtp',
            default => 'smtp',
        };

        $auth = $username && $password
            ? urlencode($username) . ':' . urlencode($password) . '@'
            : '';

        return "{$scheme}://{$auth}{$host}:{$port}";
    }
}
