<?php
// ══════════════════════════════════════════════════════
//  CONFIG  –  apni values yahan update karein
// ══════════════════════════════════════════════════════
define('ADMIN_EMAIL',       'leads@a2zcreatorz.com');
define('FROM_EMAIL',        'no-reply@a2zcreatorz.com');
define('FROM_NAME',         'Bitdefender Business Security');
define('RECAPTCHA_SECRET',  '6LdvLussAAAAAIlaCdC81wFCdPjZVUwFPZ7cRM1r');   // <-- Google se apni secret key yahan lagayein
define('RECAPTCHA_SITE',    '6LdvLussAAAAAG2E8WiIm0Wmn70n2zyNx-oI3J7I');     // <-- Google se apni site key yahan lagayein
// ══════════════════════════════════════════════════════

session_start();

$success = false;
$error   = false;

// ── PRG: show success/error message from previous POST ──
if (isset($_SESSION['form_success'])) {
    $success = $_SESSION['form_success'];
    unset($_SESSION['form_success']);
}
if (isset($_SESSION['form_error'])) {
    $error = $_SESSION['form_error'];
    unset($_SESSION['form_error']);
}

// ── Handle POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName        = htmlspecialchars(trim($_POST['full_name']        ?? ''));
    $companyName     = htmlspecialchars(trim($_POST['company_name']     ?? ''));
    $emailRaw        = trim($_POST['email'] ?? '');
    $email           = filter_var($emailRaw, FILTER_VALIDATE_EMAIL);
    $phone           = htmlspecialchars(trim($_POST['phone']            ?? ''));
    $numUsers        = htmlspecialchars(trim($_POST['num_users']        ?? ''));
    $productInterest = htmlspecialchars(trim($_POST['product_interest'] ?? ''));
    $pashaMembers    = htmlspecialchars(trim($_POST['pasha_membership'] ?? ''));
    $message         = htmlspecialchars(trim($_POST['message']          ?? ''));
    $agree           = isset($_POST['agree']);
    $recaptchaToken  = $_POST['g-recaptcha-response'] ?? '';

    // ── reCAPTCHA verify ──
    $recaptchaOk = false;
    if (!empty($recaptchaToken)) {
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'secret'   => RECAPTCHA_SECRET,
            'response' => $recaptchaToken,
            'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $resp = curl_exec($ch);
        curl_close($ch);
        if ($resp) {
            $data = json_decode($resp, true);
            $recaptchaOk = !empty($data['success']);
        }
    }

    if (!$recaptchaOk) {
        $_SESSION['form_error'] = 'reCAPTCHA verification failed. Please try again.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($fullName && $email && $companyName && $phone && $numUsers && $productInterest && $pashaMembers && $agree) {

        // ── Server-side: Pakistani phone (exactly 11 digits, starts with 0) ──
        if (!preg_match('/^0[0-9]{10}$/', $phone)) {
            $_SESSION['form_error'] = 'Phone number must be exactly 11 digits and start with 0 (e.g. 03001234567).';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        // ── Server-side: P@SHA format YYYY_X0000 ──
        if (!preg_match('/^\d{4}_[A-Z]\d{4}$/', $pashaMembers)) {
            $_SESSION['form_error'] = 'P@SHA Membership Number format is invalid. Expected format: 2026_C0370';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        // ── HTML email helper ──
        function sendHtmlMail($to, $subject, $htmlBody, $replyTo = '') {
            $headers  = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
            if ($replyTo) $headers .= "Reply-To: $replyTo\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            return mail($to, $subject, $htmlBody, $headers);
        }

date_default_timezone_set('Asia/Karachi');

        // ── 1. Admin notification email ──
        $adminHtml = "
        <html><body style='font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:20px;'>
        <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)'>
          <div style='background:#0a1628;padding:24px 30px;text-align:center;'>
            <h1 style='color:#fff;font-size:20px;margin:0;letter-spacing:1px;'>NEW QUOTATION REQUEST</h1>
            <p style='color:rgba(255,255,255,.55);font-size:12px;margin:5px 0 0;'>Bitdefender Business Security &mdash; " . date('d M Y, h:i A') . "</p>
          </div>
          <div style='padding:28px 30px;'>
            <table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse;'>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;width:38%'>Full Name</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#1a2240;font-weight:600'>$fullName</td></tr>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;'>Company Name</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#1a2240;font-weight:600'>$companyName</td></tr>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;'>Email Address</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;'><a href='mailto:$email' style='color:#1565d8;text-decoration:none;'>$email</a></td></tr>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;'>Phone Number</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#1a2240;font-weight:600'>$phone</td></tr>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;'>Number of Users</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#1a2240;font-weight:600'>$numUsers</td></tr>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;'>Product Interest</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#1a2240;font-weight:600'>$productInterest</td></tr>
              <tr><td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#888;'>P@SHA Membership Number</td>
                  <td style='padding:9px 0;border-bottom:1px solid #eee;font-size:13px;color:#1a2240;font-weight:600'>$pashaMembers</td></tr>
              <tr><td style='padding:9px 0;font-size:13px;color:#888;vertical-align:top;padding-top:12px;'>Message</td>
                  <td style='padding:9px 0;font-size:13px;color:#1a2240;padding-top:12px;'>" . (empty($message) ? '<em style=\"color:#bbb\">No message</em>' : nl2br($message)) . "</td></tr>
            </table>
          </div>
          <div style='background:#f4f6fb;padding:14px 30px;text-align:center;'>
            <p style='font-size:11px;color:#bbb;margin:0;'>This email was auto-generated from the Bitdefender Partner quotation form.</p>
          </div>
        </div></body></html>";

        // ── 2. Thank you email to user ──
        $userHtml = "
        <html><body style='font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:20px;'>
        <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)'>
          <div style='background:#0a1628;padding:30px;text-align:center;'>
            <h1 style='color:#fff;font-size:22px;margin:0 0 4px;'>Bitdefender<sup style=\"font-size:.55em\">&#174;</sup></h1>
            <p style='color:rgba(255,255,255,.45);font-size:10px;letter-spacing:3px;margin:0;text-transform:uppercase;'>Business Security</p>
          </div>
          <div style='padding:36px 30px;text-align:center;'>
            <div style='width:70px;height:70px;background:#eafaf1;border-radius:50%;margin:0 auto 20px;display:flex;align-items:center;justify-content:center;'>
              <span style='font-size:34px;'>&#10003;</span>
            </div>
            <h2 style='color:#1a2240;font-size:22px;margin:0 0 12px;'>Thank You, $fullName!</h2>
            <p style='color:#6b7a99;font-size:14px;line-height:1.7;margin:0 0 28px;'>
              Your quotation request has been received. Our team will review your requirements and get back to you within <strong style='color:#1565d8;'>24 hours</strong> with a tailored solution for your business.
            </p>
            <div style='background:#f4f6fb;border-radius:10px;padding:20px 24px;text-align:left;margin-bottom:28px;'>
              <p style='font-size:11px;color:#aaa;margin:0 0 12px;text-transform:uppercase;letter-spacing:.8px;font-weight:700;'>Request Summary</p>
              <table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse;'>
                <tr><td style='font-size:12px;color:#999;padding:5px 0;width:42%'>Company</td>
                    <td style='font-size:12px;color:#1a2240;font-weight:600;padding:5px 0;'>$companyName</td></tr>
                <tr><td style='font-size:12px;color:#999;padding:5px 0;'>Product Interest</td>
                    <td style='font-size:12px;color:#1a2240;font-weight:600;padding:5px 0;'>$productInterest</td></tr>
                <tr><td style='font-size:12px;color:#999;padding:5px 0;'>P@SHA Membership Number</td>
                    <td style='font-size:12px;color:#1a2240;font-weight:600;padding:5px 0;'>$pashaMembers</td></tr>
                <tr><td style='font-size:12px;color:#999;padding:5px 0;'>Number of Users</td>
                    <td style='font-size:12px;color:#1a2240;font-weight:600;padding:5px 0;'>$numUsers</td></tr>
                <tr><td style='font-size:12px;color:#999;padding:5px 0;'>Phone</td>
                    <td style='font-size:12px;color:#1a2240;font-weight:600;padding:5px 0;'>$phone</td></tr>
              </table>
            </div>
            <p style='font-size:13px;color:#6b7a99;'>Questions? Contact us at <a href='mailto:" . ADMIN_EMAIL . "' style='color:#1565d8;text-decoration:none;font-weight:600;'>" . ADMIN_EMAIL . "</a></p>
          </div>
          <div style='background:#cc0000;padding:16px 30px;text-align:center;'>
            <p style='color:rgba(255,255,255,.75);font-size:11px;margin:0;'>&copy; " . date('Y') . " Bitdefender Authorized Partner. All rights reserved.</p>
          </div>
        </div></body></html>";

        sendHtmlMail(ADMIN_EMAIL, "New Quotation Request from $fullName", $adminHtml, $email);
        sendHtmlMail($email, "Thank you for your Quotation Request – Bitdefender", $userHtml);

        $_SESSION['form_success'] = true;

    } else {
        $_SESSION['form_error'] = 'Please fill in all required fields and agree to the terms.';
    }

    // ── PRG: redirect so browser refresh does NOT resubmit ──
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitdefender Business Security – Request a Quotation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bd-dark:    #060e1f;
            --bd-navy:    #0a1628;
            --bd-accent:  #1565d8;
            --bd-bright:  #2d8cf0;
            --bd-red:     #cc0000;
            --bd-red-hov: #a80000;
            --bd-white:   #ffffff;
            --bd-off:     #f4f6fb;
            --bd-border:  #dde3ee;
            --bd-muted:   #6b7a99;
            --bd-text:    #1a2240;
        }
        html, body { height: 100%; }
        body { font-family: 'Barlow', sans-serif; background: var(--bd-dark); color: var(--bd-white); min-height: 100vh; }
        .page-wrapper { display: flex; flex-direction: column; min-height: 100vh; }

        /* ── LOGO BAR ── */
        .logo-bar {
            background: white;
            border-bottom: 1px solid rgba(255,255,255,.08);
            padding: .65rem 2rem;
            display: flex; align-items: center;
            justify-content: space-between; flex-wrap: wrap; gap: .5rem;
            border-bottom: 1px solid #e5e5e5;
        }
        
        .logo-left { display: flex; align-items: center; gap: .65rem; }
        .bd-badge-lg {
            background: var(--bd-red); color: #fff;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900; font-size: 1.45rem;
            width: 40px; height: 40px; border-radius: 50%;
            display: grid; place-items: center; flex-shrink: 0;
        }
        .bd-wordmark .bd-name {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: 1.3rem;
            color: var(--bd-white); letter-spacing: -.3px; line-height: 1;
        }
        .bd-wordmark .bd-name sup { font-size: .5em; vertical-align: super; }
        .bd-wordmark .bd-sub {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 600; font-size: .6rem;
            letter-spacing: 2.5px; color: rgba(255,255,255,.4);
            text-transform: uppercase;
        }
        .logo-right { display: flex; align-items: center; gap: .55rem; }
        .partner-sep {
            width: 1px; height: 28px; background: rgba(255,255,255,.15);
        }
        .partner-label {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: .62rem; font-weight: 600;
            letter-spacing: 2px; color: rgba(255,255,255,.35);
            text-transform: uppercase;
        }
        .partner-badge {
            background: var(--bd-accent);
            color: #fff;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: .78rem;
            letter-spacing: 1px; padding: .3rem .85rem;
            border-radius: 5px; text-transform: uppercase;
        }
        /* Replace .partner-badge with <img> if you have a logo:
           .partner-logo-img { height: 30px; width: auto; } */

        /* ── SPLIT ── */
        .split-layout { display: flex; flex: 1; }

        /* ── LEFT PANEL ── */
        .left-panel {
            width: 50%; min-width: 0;
            background: var(--bd-navy);
            display: flex; flex-direction: column;
            position: relative; overflow: hidden;
        }
        .left-panel .bg-image {
            position: absolute; inset: 0;
            background: url('images/left-img.jpg') center center / cover no-repeat;
            opacity: .55; z-index: 0;
        }
        .left-panel .overlay-gradient {
            position: absolute; inset: 0;
            background: linear-gradient(160deg, rgba(6,14,31,.72) 0%, rgba(6,14,31,.45) 50%, rgba(21,101,216,.18) 100%);
            z-index: 1;
        }
        .left-content {
            position: relative; z-index: 2;
            display: flex; flex-direction: column; height: 100%;
            padding: 2.4rem 2.6rem 0;
        }
        .brand-block { margin-bottom: 2.2rem; }
        .brand-block .logo-name {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: clamp(1.7rem,3vw,2.4rem);
            color: var(--bd-white); letter-spacing: -.5px; line-height: 1;
        }
        .brand-block .logo-name sup { font-size: .55em; vertical-align: super; }
        .brand-block .tagline {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 600; font-size: clamp(.7rem,1.2vw,.9rem);
            letter-spacing: 3px; color: rgba(255,255,255,.65);
            text-transform: uppercase; margin-top: 2px;
        }
        .headline-block { margin-bottom: 1.5rem; }
        .headline-block .line1 {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: clamp(1.5rem,3.2vw,2.4rem);
            color: var(--bd-white); text-transform: uppercase; line-height: 1.1;
        }
        .headline-block .line2 {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: clamp(1.7rem,3.6vw,2.8rem);
            color: var(--bd-bright); text-transform: uppercase; line-height: 1.05;
        }
        .headline-block .desc {
            margin-top: .9rem; font-size: clamp(.82rem,1.1vw,.98rem);
            color: rgba(255,255,255,.75); line-height: 1.6; max-width: 400px;
        }
        .features-grid {
            display: grid; grid-template-columns: repeat(4,1fr);
            gap: .5rem 1rem;
            border-top: 1px solid rgba(255,255,255,.12);
            border-bottom: 1px solid rgba(255,255,255,.12);
            padding: 1.2rem 0; margin-bottom: 1.4rem;
        }
        .feat-item { text-align: center; }
        .feat-item .feat-icon {
            width: 40px; height: 40px; margin: 0 auto .5rem;
            filter: drop-shadow(0 0 6px rgba(45,140,240,.7));
        }
        .feat-item .feat-label {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 700; font-size: clamp(.58rem,.9vw,.72rem);
            color: rgba(255,255,255,.82); text-transform: uppercase;
            letter-spacing: .5px; line-height: 1.3;
        }
        .cta-banner {
            background: var(--bd-accent); border-radius: 10px;
            display: flex; align-items: center; gap: 1rem;
            padding: 1rem 1.3rem; margin-bottom: 1.6rem;
        }
        .cta-icon-wrap {
            width: 52px; height: 52px; background: rgba(255,255,255,.15);
            border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
        }
        .cta-head {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: clamp(.9rem,1.5vw,1.15rem);
            text-transform: uppercase; color: var(--bd-white);
        }
        .cta-sub {
            font-size: clamp(.72rem,.95vw,.85rem);
            color: rgba(255,255,255,.82); line-height: 1.4; margin-top: 2px;
        }
        .trust-bar {
            margin-top: auto; background: rgba(255,255,255,.06);
            border-top: 1px solid rgba(255,255,255,.1);
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: .5rem; padding: 1rem 2.6rem;
        }
        .trust-item {
            display: flex; align-items: center; gap: .45rem;
            font-size: clamp(.6rem,.85vw,.75rem); color: rgba(255,255,255,.65);
        }
        .trust-item svg { flex-shrink: 0; opacity: .75; }
        .trust-item .bd-logo-small {
            background: var(--bd-red); color: #fff;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900; font-size: .95rem;
            width: 26px; height: 26px; border-radius: 50%;
            display: grid; place-items: center;
        }

        /* ── RIGHT PANEL ── */
        .right-panel {
            width: 50%; background: #f7f7f7;
            display: flex; flex-direction: column;
            padding: 2.4rem 3rem; color: var(--bd-text); overflow-y: auto;
        }
        .form-header {
            display: flex; align-items: center; gap: 1rem;
            padding-bottom: 1rem; border-bottom: 2px solid var(--bd-accent);
            margin-bottom: 1.6rem;
            justify-content: space-between;
        }
        .fh-icon {
            width: 52px; height: 52px; flex-shrink: 0;
            background: rgba(21,101,216,.1); border-radius: 10px;
            display: grid; place-items: center;
        }
        .fh-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: clamp(1.3rem,2.4vw,2rem);
            text-transform: uppercase; color: var(--bd-text); line-height: 1;
        }
        .fh-sub { font-size: .85rem; color: var(--bd-muted); margin-top: 3px; }

        .form-label {
            font-weight: 600; font-size: .8rem; color: var(--bd-text);
            margin-bottom: .3rem; display: block;
        }
        .form-label .req { color: var(--bd-red); margin-left: 2px; }
        .form-control, .form-select {
            border: 1.5px solid var(--bd-border); border-radius: 6px;
            font-size: .88rem; color: var(--bd-text); background: var(--bd-off);
            padding: .55rem .85rem;
            transition: border-color .2s, box-shadow .2s; width: 100%;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--bd-accent);
            box-shadow: 0 0 0 3px rgba(21,101,216,.12);
            outline: none; background: #fff;
        }
        .form-control::placeholder { color: #b0bac9; }
        textarea.form-control { resize: vertical; min-height: 90px; }
        .row-fields { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; margin-bottom: .8rem; }
        .full-field { margin-bottom: .8rem; }

        .check-label {
            display: flex; align-items: flex-start; gap: .55rem;
            font-size: .78rem; color: var(--bd-muted);
            cursor: pointer; line-height: 1.4;
        }
        .check-label input[type=checkbox] {
            margin-top: 2px; width: 15px; height: 15px;
            accent-color: var(--bd-accent); flex-shrink: 0;
        }
        .check-label .req { color: var(--bd-red); }

        .recaptcha-wrap { margin: .6rem 0 .2rem; }

        .btn-submit {
            width: 100%; background: var(--bd-red); color: #fff;
            border: none; border-radius: 6px;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: 1rem;
            letter-spacing: 1.5px; text-transform: uppercase;
            padding: .78rem 1rem; cursor: pointer;
            transition: background .2s, transform .12s; margin-top: .8rem;
        }
        .btn-submit:hover { background: var(--bd-red-hov); transform: translateY(-1px); }
        .btn-submit:active { transform: translateY(0); }

        .benefits-row {
            display: grid; grid-template-columns: repeat(4,1fr);
            gap: .5rem; margin-top: 1.4rem; padding-top: 1.2rem;
            border-top: 1px solid var(--bd-border);
        }
        .benefit-item { text-align: center; }
        .benefit-item .b-label {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 700; font-size: .62rem; color: var(--bd-text);
            text-transform: uppercase; letter-spacing: .4px; line-height: 1.3;
        }

        .alert-success-custom {
            background: #eafaf1; border: 1.5px solid #27ae60; color: #1a6e3d;
            border-radius: 8px; padding: 1rem 1.2rem; margin-bottom: 1rem; font-size: .88rem;
        }
        .alert-error-custom {
            background: #fff5f5; border: 1.5px solid #e74c3c; color: #9b2335;
            border-radius: 8px; padding: 1rem 1.2rem; margin-bottom: 1rem; font-size: .88rem;
        }

        .page-footer {
            background: #030912; border-top: 1px solid rgba(255,255,255,.08);
            padding: .75rem 2rem;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: .5rem;
        }
        .page-footer p { font-size: 16px; color: rgba(255,255,255,.4); margin: 0; }

        /* ── RESPONSIVE ── */
        @media (max-width: 991px) {
            .split-layout { flex-direction: column; }
            .left-panel, .right-panel { width: 100%; }
            .left-panel { min-height: 480px; }
            .right-panel { padding: 2rem 1.5rem; }
            .benefits-row { grid-template-columns: repeat(2,1fr); }
            .trust-bar { padding: 1rem 1.5rem; }
        }
        @media (max-width: 575px) {
            .left-content { padding: 1.6rem 1.3rem 0; }
            .features-grid { grid-template-columns: repeat(2,1fr); }
            .row-fields { grid-template-columns: 1fr; }
            .benefits-row { grid-template-columns: repeat(2,1fr); }
            .trust-bar { flex-direction: column; align-items: flex-start; }
            .headline-block .line2 { font-size: 1.8rem; }
            .right-panel { padding: 1.5rem 1rem; }
            .recaptcha-wrap { transform: scale(0.88); transform-origin: left; }
            img.partner-logo-img {height: 50px;}
        }
    </style>
</head>
<body>
<div class="page-wrapper">

    <!-- ══ DUAL LOGO BAR ══ -->
    <!--<div class="logo-bar">-->
        <!-- Logo 1: Bitdefender -->
    <!--    <div class="logo-left">-->
    <!--        <a href="https://a2zcreatorz.com/" target="_blank"><img src="images/a2zcreatorz-logo.png" height="40" alt="A2Z Creatorz" class="partner-logo-img"> </a>-->
            
    <!--    </div>-->
        <!-- Logo 2: Your Partner Company -->
    <!--    <div class="logo-right">-->
    <!--        <img src="images/bitdefender-logo.jpeg" height="40" alt="A2Z Creatorz" class="partner-logo-img"> -->
    <!--    </div>-->
    <!--</div>-->

    <!-- ══ SPLIT LAYOUT ══ -->
    <div class="split-layout">

        <!-- LEFT PANEL -->
        <div class="left-panel">
            <img src="images/left-img.jpg" />
            
           
        </div>

        <!-- RIGHT PANEL -->
        <div class="right-panel">

            <div class="form-header">
                <!--<div class="fh-icon">-->
                <!--    <svg width="28" height="28" viewBox="0 0 28 28" fill="none">-->
                <!--        <rect x="4" y="2" width="20" height="24" rx="3" fill="#e8edf8" stroke="#1565d8" stroke-width="1.8"/>-->
                <!--        <line x1="8" y1="9"  x2="20" y2="9"  stroke="#1565d8" stroke-width="1.6" stroke-linecap="round"/>-->
                <!--        <line x1="8" y1="14" x2="20" y2="14" stroke="#1565d8" stroke-width="1.6" stroke-linecap="round"/>-->
                <!--        <line x1="8" y1="19" x2="15" y2="19" stroke="#1565d8" stroke-width="1.6" stroke-linecap="round"/>-->
                <!--        <circle cx="22" cy="23" r="4.5" fill="#cc0000"/>-->
                <!--        <path d="M20.2 23l1.3 1.3 2.3-2.6" stroke="white" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>-->
                <!--    </svg>-->
                <!--</div>-->
                
                <div>
                    <div class="fh-title">Request a Quotation</div>
                    <div class="fh-sub">Fill out the form below to get started</div>
                </div>
                <div>
                    <a href="https://a2zcreatorz.com/" target="_blank"><img src="images/logo-a2zcreatorz.jpeg" height="80" alt="A2Z Creatorz" class="partner-logo-img"> </a>
                </div>
            </div>

            <?php if ($success): ?>
            <div class="alert-success-custom">
                ✅ <strong>Thank you!</strong> Your request has been submitted successfully. A confirmation email has been sent to your inbox. Our team will contact you within 24 hours.
            </div>
            <?php elseif ($error): ?>
            <div class="alert-error-custom">
                ⚠️ <strong>Error:</strong> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <!-- Form is always empty (no PHP value re-population after PRG redirect) -->
            <form id="quoteForm" method="POST" action="" novalidate>

    <div class="row-fields">
        <div>
            <label class="form-label" for="full_name">Full Name <span class="req">*</span></label>
            <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Enter your full name" required>
            <small class="error"></small>
        </div>

        <div>
            <label class="form-label" for="company_name">Company Name <span class="req">*</span></label>
            <input type="text" id="company_name" name="company_name" class="form-control" placeholder="Enter your company name" required>
            <small class="error"></small>
        </div>
    </div>

    <div class="row-fields">
        <div>
            <label class="form-label" for="email">Email Address <span class="req">*</span></label>
            <input type="email" id="email" name="email" class="form-control" placeholder="Enter your work email" required>
            <small class="error"></small>
        </div>

        <div>
            <label class="form-label" for="phone">Phone Number <span class="req">*</span></label>
            <input type="tel" id="phone" name="phone" class="form-control" maxlength="11" inputmode="numeric" placeholder="e.g. 03001234567" required>
            <small class="error"></small>
        </div>
    </div>

    <div class="row-fields">
        <div>
            <label class="form-label" for="num_users">Number of Users <span class="req">*</span></label>
            <select id="num_users" name="num_users" class="form-select" required>
                <option value="" disabled selected>Select number of users</option>
                <option value="5-10">5 – 10</option>
                <option value="11-25">11 – 25</option>
                <option value="26-50">26 – 50</option>
                <option value="51-100">51 – 100</option>
                <option value="101-250">101 – 250</option>
                <option value="251-500">251 – 500</option>
                <option value="500+">500+</option>
            </select>
            <small class="error"></small>
        </div>

        <div>
            <label class="form-label" for="product_interest">Product Interest <span class="req">*</span></label>
            <select id="product_interest" name="product_interest" class="form-select" required>
                <option value="" disabled selected>Select product of interest</option>
                <option value="GravityZone Business Security">GravityZone Business Security</option>
                <option value="GravityZone Business Security Premium">GravityZone Business Security Premium</option>
                <option value="GravityZone Business Security Enterprise">GravityZone Business Security Enterprise</option>
            </select>
            <small class="error"></small>
        </div>
    </div>
    <div class="full-field">
    <label class="form-label" for="pasha_membership">
        P@SHA Membership Number <span class="req">*</span>
    </label>

    <input 
        type="text" 
        id="pasha_membership" 
        name="pasha_membership" 
        class="form-control" 
        placeholder="e.g. 2026_C0370"
        maxlength="10"
        required
    >

    <small class="error"></small>
</div>

    <div class="full-field">
        <label class="form-label" for="message">
            Message 
            <span style="font-weight:400;color:var(--bd-muted)">
                (Optional)
            </span>
        </label>

        <textarea id="message" name="message" class="form-control" placeholder="Tell us about your business needs..."></textarea>
    </div>

    <div class="full-field" style="margin-top:.4rem;">
        <label class="check-label">
            <input type="checkbox" name="agree" id="agree" required>
            I agree to the collection and processing of my information by Bitdefender representatives to contact me regarding my request.
            <span class="req">*</span>
        </label>
        <small class="error"></small>
    </div>

    <!-- Google reCAPTCHA v2 -->
    <div class="recaptcha-wrap">
        <div class="g-recaptcha" data-sitekey="<?= RECAPTCHA_SITE ?>"></div>
    </div>

    <button type="submit" class="btn-submit">
        &#128274;&nbsp; Submit Request
    </button>

</form>

            <div class="benefits-row">
                <div class="benefit-item">
                    <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="11" cy="11" r="9.5" stroke="#1565d8" stroke-width="1.5"/><path d="M8 11l2 2 4-4.5" stroke="#1565d8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <div class="b-label">Fast Response<br>Within 24 Hours</div>
                </div>
                <div class="benefit-item">
                    <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M4 11l4 4 10-8" stroke="#1565d8" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><rect x="1.5" y="1.5" width="19" height="19" rx="4" stroke="#1565d8" stroke-width="1.5"/></svg>
                    <div class="b-label">Competitive<br>Pricing</div>
                </div>
                <div class="benefit-item">
                    <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M11 2L3 5.5v7c0 5.2 3.5 10 8 11 4.5-1 8-5.8 8-11v-7L11 2z" stroke="#1565d8" stroke-width="1.5"/><path d="M8 11l2 2 4-4" stroke="#1565d8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <div class="b-label">Tailored Solutions<br>for Your Business</div>
                </div>
                <div class="benefit-item">
                    <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="11" cy="8" r="4" stroke="#1565d8" stroke-width="1.5"/><path d="M4 20c0-3.9 3.1-7 7-7s7 3.1 7 7" stroke="#1565d8" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <div class="b-label">Expert Consultation<br>from Our Team</div>
                </div>
            </div>
            <!--<div class="d-flex gap-md-4 mt-5">-->
            <!--    <div>-->
            <!--        <a href="https://a2zcreatorz.com/" target="_blank"><img src="images/a2zcreatorz-logo.png" height="50" alt="A2Z Creatorz" class="partner-logo-img"> </a>-->
            <!--    </div>-->
            <!--    <div>-->
            <!--        <img src="images/bitdefender-logo.jpeg" height="50" alt="A2Z Creatorz" class="partner-logo-img"> -->
            <!--    </div>-->
            <!--</div>-->

        </div>
    </div>

    <footer class="page-footer">
        <p style="display:flex;align-items:center;gap:.4rem;">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><rect x="1" y="5" width="10" height="6.5" rx="1.2" stroke="white" stroke-width="1.1"/><path d="M3.5 5V3.5a2.5 2.5 0 015 0V5" stroke="white" stroke-width="1.1" stroke-linecap="round"/></svg>
            Your information is safe with us. We respect your privacy.
        </p>
        <p>&copy; <?= date('Y') ?> Bitdefender Authorized Partner. All rights reserved.</p>
    </footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('quoteForm').addEventListener('submit', function(e) {

    let ok = true;

    // Clear old errors
    document.querySelectorAll('.form-control, .form-select').forEach(el => {
        el.style.borderColor = '';
    });

    document.querySelectorAll('.error-msg').forEach(el => {
        el.remove();
    });

    // Validation Function
    function showError(el, message) {

        el.style.borderColor = '#cc0000';

        // Remove old error first
        const oldError = el.parentNode.querySelector('.error-msg');
        if (oldError) oldError.remove();

        // Create error message
        const error = document.createElement('small');
        error.className = 'error-msg';
        error.style.color = '#cc0000';
        error.style.fontSize = '13px';
        error.style.display = 'block';
        error.style.marginTop = '5px';
        error.innerText = message;

        el.parentNode.appendChild(error);

        ok = false;
    }

    // Full Name
    const fullName = document.getElementById('full_name');
    if (!fullName.value.trim()) {
        showError(fullName, 'Full name is required');
    }

    // Company Name
    const company = document.getElementById('company_name');
    if (!company.value.trim()) {
        showError(company, 'Company name is required');
    }

    // Email Validation
    const email = document.getElementById('email');
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!email.value.trim()) {
        showError(email, 'Email address is required');
    } 
    else if (!emailPattern.test(email.value.trim())) {
        showError(email, 'Enter a valid email address');
    }

    // Phone Validation – Pakistani number: exactly 11 digits, starts with 0
    const phone = document.getElementById('phone');
    const phoneVal = phone.value.trim();
    const phonePattern = /^0[0-9]{10}$/;

    if (!phoneVal) {
        showError(phone, 'Phone number is required');
    } else if (phoneVal.length !== 11) {
        showError(phone, 'Phone number must be exactly 11 digits (e.g. 03001234567)');
    } else if (!phonePattern.test(phoneVal)) {
        showError(phone, 'Enter a valid Pakistani number starting with 0 (e.g. 03001234567)');
    }

    // Number of Users
    const users = document.getElementById('num_users');
    if (!users.value.trim()) {
        showError(users, 'Please select number of users');
    }

    // Product Interest
    const product = document.getElementById('product_interest');
    if (!product.value.trim()) {
        showError(product, 'Please select product interest');
    }

    // Checkbox Validation
    const agree = document.getElementById('agree');
    if (!agree.checked) {
        agree.closest('.full-field').style.color = '#cc0000';
        ok = false;
    } else {
        agree.closest('.full-field').style.color = '';
    }

    // P@SHA Membership Number Validation – pattern: YYYY_XDDDD  e.g. 2026_C0370
    const pasha = document.getElementById('pasha_membership');
    const pashaVal = pasha.value.trim();
    const pashaPattern = /^\d{4}_[A-Z]\d{4}$/;

    if (!pashaVal) {
        showError(pasha, 'P@SHA Membership Number is required');
    } else if (!pashaPattern.test(pashaVal)) {
        showError(pasha, 'Format must be YYYY_X0000 — e.g. 2026_C0370 (year, underscore, letter, 4 digits)');
    }

    // reCAPTCHA Validation
    if (typeof grecaptcha !== 'undefined' && !grecaptcha.getResponse()) {

        const rcWrap = document.querySelector('.recaptcha-wrap');

        rcWrap.style.outline = '2px solid #cc0000';
        rcWrap.style.borderRadius = '4px';

        ok = false;

    } else {

        const rcWrap = document.querySelector('.recaptcha-wrap');

        rcWrap.style.outline = '';
    }

    // Prevent submit if invalid
    if (!ok) {

        e.preventDefault();

        // Scroll to first error
        const first = document.querySelector(
            '.error-msg, [style*="cc0000"], .recaptcha-wrap'
        );

        if (first) {
            first.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }
    }

});

// Remove error on typing
document.querySelectorAll('.form-control, .form-select').forEach(el => {

    el.addEventListener('input', () => {

        el.style.borderColor = '';

        const error = el.parentNode.querySelector('.error-msg');

        if (error) error.remove();

    });

    el.addEventListener('change', () => {

        el.style.borderColor = '';

        const error = el.parentNode.querySelector('.error-msg');

        if (error) error.remove();

    });

});
// ── Phone: sirf digits allow karein ──
document.getElementById('phone').addEventListener('input', function () {
    // Non-digit characters remove karo
    this.value = this.value.replace(/[^0-9]/g, '');
    // 11 sy zada digits block
    if (this.value.length > 11) this.value = this.value.slice(0, 11);
});

// ── P@SHA: auto underscore after 4-digit year ──
document.getElementById('pasha_membership').addEventListener('input', function () {
    let val = this.value;

    // Sirf alphanumeric aur underscore allow karein, uppercase mein convert
    val = val.replace(/[^A-Za-z0-9_]/g, '').toUpperCase();

    // Jab user 4 digits type kare aur 5th char _ nahi ho to auto add karo
    if (val.length === 4 && /^\d{4}$/.test(val)) {
        val = val + '_';
    }

    // 10 characters sy zada nahi (YYYY_C0370 = 10 chars)
    if (val.length > 10) val = val.slice(0, 10);

    this.value = val;
});
</script>
</html>
