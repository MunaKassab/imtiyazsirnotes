
<?php

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/email-service.php';

function otp_secret(): string
{
    $path = __DIR__ . '/private/otp_secret.php';

    if (!is_file($path)) {
        throw new RuntimeException('OTP secret configuration missing.');
    }

    $secret = require $path;

    if (!is_string($secret) || strlen($secret) !== 64) {
        throw new RuntimeException('OTP secret configuration invalid.');
    }

    return $secret;
}


function request_admin_otp(
    PDO $pdo,
    ?int $adminId,
    string $email,
    string $purpose
): bool {

    $allowed = [
        'register',
        'login',
        'email_verify',
        'password_reset',
        'owner_recovery'
    ];

    $email = strtolower(trim($email));

    if (
        !in_array($purpose, $allowed, true) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        return false;
    }

    $secret = otp_secret();

    // Maximum 5 OTP requests in 15 minutes.
    $limit = $pdo->prepare("
        SELECT COUNT(*)
        FROM admin_otp_challenges
        WHERE email = ?
          AND purpose = ?
          AND created_at >= NOW() - INTERVAL 15 MINUTE
    ");

    $limit->execute([$email, $purpose]);

    if ((int)$limit->fetchColumn() >= 5) {
        return false;
    }

    // Resend cooldown: 25 seconds.
    $recent = $pdo->prepare("
        SELECT COUNT(*)
        FROM admin_otp_challenges
        WHERE email = ?
          AND purpose = ?
          AND consumed_at IS NULL
          AND resend_after > NOW()
    ");

    $recent->execute([$email, $purpose]);

    if ((int)$recent->fetchColumn() > 0) {
        return false;
    }

    $otp = (string) random_int(100000, 999999);

    $hash = hash_hmac(
        'sha256',
        $otp,
        $secret
    );

    $pdo->beginTransaction();

    try {

        // Consume previous unused OTPs.
        $expire = $pdo->prepare("
            UPDATE admin_otp_challenges
            SET consumed_at = NOW()
            WHERE email = ?
              AND purpose = ?
              AND consumed_at IS NULL
        ");

        $expire->execute([$email, $purpose]);

        // Create new OTP with 5-minute expiry.
        $insert = $pdo->prepare("
            INSERT INTO admin_otp_challenges
            (
                admin_id,
                email,
                purpose,
                otp_hash,
                expires_at,
                attempts,
                resend_after
            )
            VALUES (
                ?, ?, ?, ?,
                DATE_ADD(NOW(), INTERVAL 5 MINUTE),
                0,
                DATE_ADD(NOW(), INTERVAL 25 SECOND)
            )
        ");

        $insert->execute([
            $adminId,
            $email,
            $purpose,
            $hash
        ]);

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('OTP challenge creation failed: ' . $e->getMessage());

        return false;
    }

    $safeOtp = htmlspecialchars(
        $otp,
        ENT_QUOTES,
        'UTF-8'
    );

    $body = "
        <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:20px'>
            <h2>Imtiyaz Sir Notes</h2>

            <p>Your security verification code is:</p>

            <div style='font-size:32px;font-weight:bold;letter-spacing:8px;padding:15px;background:#f1f5fb;text-align:center'>
                {$safeOtp}
            </div>

            <p>This code expires in <strong>5 minutes</strong>.</p>

            <p>Never share this code with anyone.</p>

            <small>
                If you did not request this code, you can ignore this email.
            </small>
        </div>
    ";

    $sent = send_security_email(
        $email,
        'Your Imtiyaz Sir Notes verification code',
        $body
    );

    if (!$sent) {

        $cancel = $pdo->prepare("
            UPDATE admin_otp_challenges
            SET consumed_at = NOW()
            WHERE email = ?
              AND purpose = ?
              AND otp_hash = ?
        ");

        $cancel->execute([
            $email,
            $purpose,
            $hash
        ]);

        return false;
    }

    return true;
}


function verify_admin_otp(
    PDO $pdo,
    string $email,
    string $purpose,
    string $otp
): array {

    $email = strtolower(trim($email));

    $allowed = [
        'register',
        'login',
        'email_verify',
        'password_reset',
        'owner_recovery'
    ];

    if (
        !in_array($purpose, $allowed, true) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9]{6}$/', $otp)
    ) {
        return [
            'success' => false,
            'admin_id' => null
        ];
    }

    // Check expiry directly using MySQL NOW().
    // This avoids PHP/MySQL timezone mismatch.
    $stmt = $pdo->prepare("
        SELECT
            id,
            admin_id,
            otp_hash,
            attempts
        FROM admin_otp_challenges
        WHERE email = ?
          AND purpose = ?
          AND consumed_at IS NULL
          AND expires_at > NOW()
          AND attempts < 5
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->execute([
        $email,
        $purpose
    ]);

    $challenge = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$challenge) {
        return [
            'success' => false,
            'admin_id' => null
        ];
    }

    $submittedHash = hash_hmac(
        'sha256',
        $otp,
        otp_secret()
    );

    // Wrong OTP.
    if (!hash_equals($challenge['otp_hash'], $submittedHash)) {

        $wrong = $pdo->prepare("
            UPDATE admin_otp_challenges
            SET
                attempts = attempts + 1,
                consumed_at = CASE
                    WHEN attempts + 1 >= 5 THEN NOW()
                    ELSE consumed_at
                END
            WHERE id = ?
              AND consumed_at IS NULL
              AND expires_at > NOW()
              AND attempts < 5
        ");

        $wrong->execute([
            $challenge['id']
        ]);

        return [
            'success' => false,
            'admin_id' => null
        ];
    }

    // Correct OTP: consume it only once.
    $consume = $pdo->prepare("
        UPDATE admin_otp_challenges
        SET consumed_at = NOW()
        WHERE id = ?
          AND consumed_at IS NULL
          AND expires_at > NOW()
          AND attempts < 5
    ");

    $consume->execute([
        $challenge['id']
    ]);

    if ($consume->rowCount() !== 1) {
        return [
            'success' => false,
            'admin_id' => null
        ];
    }

    return [
        'success' => true,
        'admin_id' => $challenge['admin_id'] === null
            ? null
            : (int)$challenge['admin_id']
    ];
}
