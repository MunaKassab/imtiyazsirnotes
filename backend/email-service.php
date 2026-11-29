
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function send_security_email(
    string $to,
    string $subject,
    string $body
): bool {

    $configPath = __DIR__ . '/private/mail_config.php';

    if (!is_file($configPath)) {
        error_log('Private Gmail configuration not found.');
        return false;
    }

    $config = require $configPath;

    if (
        empty($config['username']) ||
        empty($config['password']) ||
        $config['username'] === 'YOUR_GMAIL@gmail.com' ||
        $config['password'] === 'YOUR_16_CHARACTER_APP_PASSWORD'
    ) {
        error_log('Gmail configuration is incomplete.');
        return false;
    }

    try {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = $config['host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = preg_replace(
            '/\s+/',
            '',
            trim((string)$config['password'])
        );

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)($config['port'] ?? 587);
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 20;

        $mail->setFrom(
            $config['username'],
            'Imtiyaz Sir Notes Security'
        );

        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->AltBody = strip_tags(
            str_replace(
                ['<br>', '<br/>', '<br />'],
                "\n",
                $body
            )
        );

        return $mail->send();

    } catch (Throwable $e) {

        $error = 'SMTP ERROR: ' . $e->getMessage();

        if (isset($mail)) {
            $error .= ' | Mailer: ' . $mail->ErrorInfo;
        }

        error_log($error);

        @file_put_contents(
            __DIR__ . '/private/mail-error.log',
            date('Y-m-d H:i:s') . ' ' . $error . PHP_EOL,
            FILE_APPEND
        );

        return false;
    }
}
