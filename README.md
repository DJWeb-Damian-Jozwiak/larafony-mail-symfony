# Larafony Symfony Mailer Bridge

This package provides integration between Larafony Framework and [Symfony Mailer](https://symfony.com/doc/current/mailer.html) - a powerful email sending component.

## Installation

```bash
composer require larafony/mail-symfony
```

### Optional transports

```bash
# Amazon SES
composer require symfony/amazon-mailer

# Mailgun
composer require symfony/mailgun-mailer

# Postmark
composer require symfony/postmark-mailer

# SendGrid
composer require symfony/sendgrid-mailer
```

## Usage

Register the service provider in your `bootstrap.php`:

```php
use Larafony\Mail\Symfony\ServiceProviders\SymfonyMailerServiceProvider;

$app->withServiceProviders([
    SymfonyMailerServiceProvider::class
]);
```

### Configuration

Create `config/mail.php`:

```php
use Larafony\Framework\Config\Environment\EnvReader;
return [
    'default' => EnvReader::read('MAIL_MAILER', 'smtp'),

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => EnvReader::read('MAIL_HOST', 'localhost'),
            'port' => EnvReader::read('MAIL_PORT', 587),
            'encryption' => EnvReader::read('MAIL_ENCRYPTION', 'tls'),
            'username' => EnvReader::read('MAIL_USERNAME'),
            'password' => EnvReader::read('MAIL_PASSWORD'),
        ],

        'ses' => [
            'transport' => 'ses',
            'region' => EnvReader::read('AWS_DEFAULT_REGION'),
        ],

        'mailgun' => [
            'transport' => 'mailgun',
            'domain' => EnvReader::read('MAILGUN_DOMAIN'),
            'secret' => EnvReader::read('MAILGUN_SECRET'),
        ],

        'sendgrid' => [
            'transport' => 'sendgrid',
            'api_key' => EnvReader::read('SENDGRID_API_KEY'),
        ],
    ],

    'from' => [
        'address' => EnvReader::read('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => EnvReader::read('MAIL_FROM_NAME', 'Larafony'),
    ],
];
```

### Option 1: Using Mailable (Recommended)

The declarative approach with Blade views - the Larafony way:

**Create a Mailable class:**

```php
// src/Mail/WelcomeMail.php
use Larafony\Framework\Mail\Mailable;
use Larafony\Framework\Mail\Envelope;
use Larafony\Framework\Mail\Content;
use Larafony\Framework\Mail\Address;

final class WelcomeMail extends Mailable
{
    public function __construct(
        private readonly User $user,
        private readonly string $activationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('noreply@example.com', 'Larafony App'),
            subject: 'Welcome to Larafony!',
        )->addTo(new Address($this->user->email, $this->user->name));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome',
            data: [
                'user' => $this->user,
                'activationUrl' => $this->activationUrl,
            ],
        );
    }
}
```

**Create the Blade view:**

```blade
{{-- resources/views/emails/welcome.blade.php --}}
<h1>Welcome, {{ $user->name }}!</h1>
<p>Thank you for joining us.</p>
<a href="{{ $activationUrl }}">Activate your account</a>
```

**Send from controller:**

```php
use Larafony\Framework\Mail\Contracts\MailerContract;
use Larafony\Framework\Routing\Advanced\UrlGenerator;
use Larafony\Framework\Web\Controller;
use Larafony\Framework\Routing\Advanced\Attributes\Route;
use Larafony\Framework\Http\Factories\ResponseFactory;
use Larafony\Framework\Events\Attributes\Listen;
use App\Mail\WelcomeMail;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;

final readonly class UserRegistered
{
    public function __construct(public User $user) {}
}

final readonly class UserRegisteredListener
{
    public function __construct(
        private MailerContract $mailer,
        private UrlGenerator $urlGenerator,
    ) {}

    #[Listen(event: UserRegistered::class)]
    public function onUserRegistered(UserRegistered $event): void
    {
        $user = $event->user;
        $activationUrl = $this->urlGenerator->route('activate', ['token' => $user->activation_token]);
        $this->mailer->send(new WelcomeMail($user, $activationUrl));
    }
}

final class AuthController extends Controller
{
    #[Route('/register', methods: ['POST'])]
    public function register(UserDto $dto, EventDispatcherInterface $dispatcher): ResponseInterface
    {
        $user = new User()->fill($dto->toArray())->save();
        $dispatcher->dispatch(new UserRegistered($user));
        return new ResponseFactory()->createJsonResponse(['registered' => true]);
    }
}
```

### Option 2: Direct Symfony Email (Simple cases)

For quick emails without views - use Symfony's Email directly:

```php
use Larafony\Mail\Symfony\Transport\SymfonyTransport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use Larafony\Framework\Web\Controller;
use Larafony\Framework\Routing\Advanced\Attributes\Route;
use Larafony\Framework\Http\Factories\ResponseFactory;

final class NotificationController extends Controller
{
    #[Route('/notify', methods: ['POST'])]
    public function notify(SymfonyTransport $transport): \Psr\Http\Message\ResponseInterface
    {
        $email = new Email()
            ->from(new Address('noreply@example.com', 'System'))
            ->to('admin@example.com')
            ->subject('Server Alert')
            ->text('CPU usage exceeded 90%')
            ->html('<strong>CPU usage exceeded 90%</strong>');

        $transport->sendSymfonyEmail($email);

        return new ResponseFactory()->createJsonResponse(['notified' => true]);
    }
}
```

### Option 3: Mailable with Attachments (EmailConverter)

Best of both worlds - use Mailable for content, then add Symfony features like attachments:

```php
use Larafony\Mail\Symfony\EmailConverter;
use Larafony\Mail\Symfony\Transport\SymfonyTransport;
use Larafony\Framework\View\ViewManager;
use Symfony\Component\Mime\Email;

final class InvoiceController extends Controller
{
    #[Route('/invoices/{id}/send', methods: ['POST'])]
    public function send(
        SymfonyTransport $transport,
        ViewManager $viewManager,
        int $id
    ): ResponseInterface {
        $invoice = Invoice::find($id);

        // Build email using Mailable (renders Blade view)
        $mailable = new InvoiceMail($invoice);
        $larafonyEmail = $mailable->withViewManager($viewManager)->build();

        // Convert to Symfony Email and add attachments
        $symfonyEmail = EmailConverter::toSymfony($larafonyEmail)
            ->attachFromPath(storage_path("invoices/{$invoice->number}.pdf"))
            ->priority(Email::PRIORITY_HIGH);

        $transport->sendSymfonyEmail($symfonyEmail);

        return new ResponseFactory()->createJsonResponse(['sent' => true]);
    }
}
```

### Advanced Symfony Email Features

```php
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;

// Multiple recipients with attachments
$email = new Email()
    ->from(new Address('sender@example.com', 'John Doe'))
    ->to('user1@example.com', 'user2@example.com')
    ->cc('manager@example.com')
    ->bcc('admin@example.com')
    ->replyTo('support@example.com')
    ->priority(Email::PRIORITY_HIGH)
    ->subject('Monthly Report')
    ->html($htmlContent)
    ->attachFromPath('/path/to/report.pdf')
    ->attachFromPath('/path/to/data.csv', 'monthly-data.csv', 'text/csv');

// Embedded images
$email->embedFromPath('/path/to/logo.png', 'logo')
      ->html('<img src="cid:logo"> <p>Your report is ready.</p>');

$transport->sendSymfonyEmail($email);
```

### Using Transport Factory

```php
use Larafony\Mail\Symfony\Transport\SymfonyTransportFactory;

// Create specific transports programmatically
$smtpTransport = SymfonyTransportFactory::smtp('smtp.example.com', 587, 'user', 'pass');
$mailgunTransport = SymfonyTransportFactory::mailgun($apiKey, $domain);
$sesTransport = SymfonyTransportFactory::ses($accessKey, $secretKey, 'eu-west-1');
$nullTransport = SymfonyTransportFactory::null(); // for testing
```

## Features

- **Mailable classes** - Declarative email building with Blade views
- **EmailConverter** - Convert Larafony Email to Symfony Email for adding attachments
- **Multiple transports** - SMTP, Amazon SES, Mailgun, Postmark, SendGrid
- **Transport factory** - Programmatic transport configuration
- **Attachments** - Files, inline images, raw content
- **HTML & Text** - Both formats in single email
- **DSN configuration** - Simple transport configuration via config or DSN string

## Why use this bridge?

While Larafony includes a built-in mailer, Symfony Mailer offers:

- Wide range of transport adapters
- Battle-tested MIME handling
- Excellent debugging tools
- Active Symfony ecosystem support
- Professional-grade email sending

## Learn How It's Built - From Scratch

Interested in **how Larafony is built step by step?**

Check out my full PHP 8.5 course, where I explain everything from architecture to implementation - no magic, just clean code.

Get it now at [masterphp.eu](https://masterphp.eu)

## License

MIT License. Larafony-mail-symfony is open-sourced software licensed under the [MIT license](https://opensource.org/license/MIT).
