<?php
// verification emails, needs config.php first
require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

// returns ['ok' => bool, 'message' => pop-up text]
function sendVerification($conn, $userId, $email, $username) {
    global $mailSettings, $siteUrl;

    // only the token's SHA-256 is stored
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

    $stmt = $conn->prepare("UPDATE Users SET user_verifyToken = ?, user_verifyExpires = ? WHERE user_id = ?");
    $stmt->bind_param("ssi", $tokenHash, $expires, $userId);
    $stmt->execute();
    $stmt->close();

    $link = "$siteUrl/registration/verify-email.php?token=$token";

    // test mode: log and show the link
    if ($mailSettings['username'] == "") {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir);
        }
        // keep logs/ private
        if (!file_exists("$logDir/.htaccess")) {
            file_put_contents("$logDir/.htaccess", "Require all denied\n");
        }
        file_put_contents("$logDir/mail.log", date('Y-m-d H:i:s') . "  to $email  $link\n", FILE_APPEND);
        return ['ok' => true, 'link' => $link,
                'message' => "Email isn't set up yet (see config.php), so the link wasn't emailed. Use this one instead:"];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $mailSettings['host'];
        $mail->Port       = $mailSettings['port'];
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Username   = $mailSettings['username'];
        $mail->Password   = $mailSettings['password'];
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($mailSettings['username'], $mailSettings['fromName']);
        $mail->addAddress($email, $username);
        $mail->Subject = 'Verify your PetSense email';

        $safeName = htmlspecialchars($username);
        $mail->isHTML(true);
        $mail->Body = "
            <p>Hi $safeName,</p>
            <p>Please confirm this is your email address by opening the link below. It works for 24 hours.</p>
            <p><a href=\"$link\">Verify my email</a></p>
            <p>If you didn't sign up for PetSense, you can ignore this email.</p>";
        $mail->AltBody = "Hi $username,\n\nPlease confirm this is your email address by opening this link (it works for 24 hours):\n$link\n\nIf you didn't sign up for PetSense, you can ignore this email.";

        $mail->send();
        return ['ok' => true, 'message' => "We've sent a verification link to $email. Open it to finish signing up."];
    } catch (MailException) { // see $mail->ErrorInfo
        error_log("PetSense verification email to $email failed: " . $mail->ErrorInfo);
        return ['ok' => false, 'message' => "Your account was made, but the verification email couldn't be sent. Try 'Resend verification email' on the login page."];
    }
}
?>
