<?php

declare(strict_types=1);

namespace Larafony\Mail\Symfony;

use Larafony\Framework\Mail\Message\Email as LarafonyEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Converts Larafony Email to Symfony Email.
 *
 * Allows building emails using Mailable classes, then converting to Symfony Email
 * for adding attachments, embedded images, or other Symfony-specific features.
 *
 * Example:
 * ```php
 * $larafonyEmail = (new WelcomeMail($user))->build();
 * $symfonyEmail = EmailConverter::toSymfony($larafonyEmail)
 *     ->attachFromPath('/path/to/terms.pdf')
 *     ->priority(Email::PRIORITY_HIGH);
 * $transport->sendSymfonyEmail($symfonyEmail);
 * ```
 */
final class EmailConverter
{
    /**
     * Convert Larafony Email to Symfony Email.
     */
    public static function toSymfony(LarafonyEmail $message): Email
    {
        $email = new Email();

        if ($message->from !== null) {
            $email->from(new Address($message->from->email, $message->from->name ?? ''));
        }

        foreach ($message->to as $address) {
            $email->addTo(new Address($address->email, $address->name ?? ''));
        }

        foreach ($message->cc as $address) {
            $email->addCc(new Address($address->email, $address->name ?? ''));
        }

        foreach ($message->bcc as $address) {
            $email->addBcc(new Address($address->email, $address->name ?? ''));
        }

        if ($message->replyTo !== null) {
            $email->replyTo(new Address($message->replyTo->email, $message->replyTo->name ?? ''));
        }

        if ($message->subject !== null) {
            $email->subject($message->subject);
        }

        if ($message->textBody !== null) {
            $email->text($message->textBody);
        }

        if ($message->htmlBody !== null) {
            $email->html($message->htmlBody);
        }

        return $email;
    }
}
