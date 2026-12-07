<?php
// Use the official PHPMailer namespaces
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Correct path to your PHPMailer source files
require_once 'PHPMailer-master/src/Exception.php';
require_once 'PHPMailer-master/src/PHPMailer.php';
require_once 'PHPMailer-master/src/SMTP.php';

$email_to = "bilal@a2zcreatorz.com";
$fromserver = "smtp@ablfunds.com";
$from_name = "No Reply";
$subject = "Test Email From ABL Funds";
$body = "<p>This is a testing email of ABL Funds</p>";

$mail = new PHPMailer(true); // Passing 'true' enables exceptions

try {
    // --- Server Settings ---
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;         // Enables detailed debug output for troubleshooting
    $mail->isSMTP();                               // Use SMTP
    $mail->Host       = 'server70.a2zcreatorz.ae'; // SMTP server
    $mail->SMTPAuth   = true;                      // Enable SMTP authentication
    $mail->AuthType   = 'LOGIN';
    $mail->Username   = 'smtp@ablfunds.com'; 
    $mail->Password   = '_UbeSMm^?CHS#}Vw';

   
    // --- Security Fixes ---
    // Use STARTTLS for Port 587
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
    $mail->Port       = 26;
    
    /**
     * BYPASS SSL VERIFICATION (The "Diamond Character" Fix)
     * If your server has a self-signed cert or ModSecurity is intercepting traffic,
     * the following block allows the handshake to complete.
     */
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    // --- Recipients ---
    $mail->setFrom($fromserver, $from_name);
    $mail->addAddress($email_to);
    $mail->addReplyTo($fromserver, $from_name);

    // --- Content ---
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $body;

    $mail->send();
    echo "<div style='color:green; border:1px solid green; padding:10px;'>
            <b>Success!</b> An email has been sent to $email_to.
          </div>";

} catch (Exception $e) {
    echo "<div style='color:red; border:1px solid red; padding:10px;'>
            <b>Email could not be sent.</b><br>
            Mailer Error: {$mail->ErrorInfo}
          </div>";
}
?>