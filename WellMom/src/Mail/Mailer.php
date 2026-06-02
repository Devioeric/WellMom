<?php

declare(strict_types=1);

namespace WellMom\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Thin wrapper around PHPMailer that reads SMTP credentials from the .env file.
 * Replaces the manual require_once calls that previously pointed to includes/PHPMailer/.
 */
class Mailer
{
    /**
     * Returns a pre-configured PHPMailer instance.
     * Throws Exception if SMTP credentials are missing from .env.
     *
     * @throws Exception
     * @throws \RuntimeException
     */
    public static function create(): PHPMailer
    {
        foreach (['SMTP_HOST', 'SMTP_PORT', 'SMTP_USER', 'SMTP_PASS', 'SMTP_FROM', 'SMTP_FROM_NAME'] as $key) {
            if (empty($_ENV[$key])) {
                throw new \RuntimeException("Missing required .env key: {$key}");
            }
        }

        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host       = (string)$_ENV['SMTP_HOST'];
        $mail->SMTPAuth   = true;
        $mail->Username   = (string)$_ENV['SMTP_USER'];
        $mail->Password   = (string)$_ENV['SMTP_PASS'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)$_ENV['SMTP_PORT'];

        $mail->setFrom((string)$_ENV['SMTP_FROM'], (string)$_ENV['SMTP_FROM_NAME']);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        return $mail;
    }
}
