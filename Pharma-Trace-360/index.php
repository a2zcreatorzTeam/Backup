<?php
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $interest = trim($_POST['interest'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || $company === '' || $email === '' || $phone === '') {
        $error = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid business email address.';
    } else {
        $to = 'leads@a2zcreatorz.com';
        $subject = 'New Pharma Platform Demo Request';
        $body = "A new demo request was submitted.\n\n"
              . "Full name: {$name}\n"
              . "Company: {$company}\n"
              . "Business email: {$email}\n"
              . "Phone / WhatsApp: {$phone}\n"
              . "Role: {$role}\n"
              . "Primary interest: {$interest}\n"
              . "Requirement: {$message}\n";

        $safeName = str_replace(["\\r", "\n"], '', $name);
        $headers = "From: Pharma Trace 360 A2Z Creatorz <no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ">\\r\n";
        $headers .= "Reply-To: {$email}\\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\\r\n";

        if (mail($to, $subject, $body, $headers)) {
            $success = true;
        } else {
            $error = 'Sorry, your request could not be sent right now. Please try again later.';
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Pharma Platform: secure pharmaceutical scanning, labeling and reporting platform. Powered by A2Z Creatorz.">
<title>Pharma Platform | Scan. Validate. Print. Report.</title>
<style>
:root{--navy:#082c63;--blue:#0869c7;--cyan:#18a8dc;--ink:#10294d;--muted:#5d718a;--pale:#eef6fd;--line:#d8e7f4;--shadow:0 18px 55px rgba(10,55,105,.12)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;color:var(--ink);line-height:1.55}a{text-decoration:none;color:inherit}.wrap{width:min(1160px,calc(100% - 36px));margin:auto}
header{position:sticky;top:0;z-index:10;background:#fffffff0;backdrop-filter:blur(14px);border-bottom:1px solid var(--line)}.nav{height:76px;display:flex;align-items:center;justify-content:space-between;gap:18px}.brand{display:flex;align-items:center;gap:14px}.powered{border-left:1px solid var(--line);padding-left:14px;display:flex;align-items:center;gap:8px;color:var(--muted);font-size:11px}.a2z{width:85px;height:45px;object-fit:contain}.links{display:flex;gap:23px;font-size:13px;font-weight:700;color:#405a78}.links a:hover{color:var(--blue)}.btn{display:inline-flex;justify-content:center;align-items:center;gap:8px;padding:13px 20px;border:0;border-radius:99px;background:linear-gradient(110deg,var(--blue),#064b9c);color:white;font-weight:750;font-size:14px;cursor:pointer;box-shadow:0 9px 24px #0869c733}.btn.secondary{background:white;color:var(--blue);border:1px solid #b8d5ee;box-shadow:none}.menu{display:none;border:0;background:none;font-size:25px;color:var(--navy)}
.hero{padding:70px 0;background:radial-gradient(circle at 85% 10%,#d8efff,transparent 28%),linear-gradient(120deg,#f7fbff,#edf6ff 60%,#fff)}.hero-grid{display:grid;grid-template-columns:1fr 1fr;gap:42px;align-items:center}.pill{display:inline-block;padding:7px 12px;border-radius:99px;background:#e1f2ff;color:#075ba9;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}h1{font-size:clamp(38px,5vw,62px);line-height:1.04;letter-spacing:-.045em;color:var(--navy);margin:20px 0}h1 span{color:var(--blue)}.lead{font-size:18px;color:#4e6681;max-width:570px}.actions{display:flex;gap:12px;flex-wrap:wrap;margin:27px 0}.hero img.visual{width:100%;border-radius:26px;border:1px solid #dfebf6;box-shadow:var(--shadow)}.micro{font-size:12px;color:#71849a}
.stats{padding:22px 0;border-bottom:1px solid var(--line)}.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.stat{display:flex;gap:11px;align-items:center}.ico{width:42px;height:42px;border-radius:13px;background:#eaf5ff;color:var(--blue);display:grid;place-items:center;font-size:21px;flex:none}.stat b{display:block;font-size:14px;color:var(--navy)}.stat small{display:block;color:var(--muted);font-size:11px}
section{padding:75px 0}.head{text-align:center;max-width:760px;margin:0 auto 38px}.kicker{font-size:11px;font-weight:850;letter-spacing:.13em;text-transform:uppercase;color:var(--blue)}h2{font-size:clamp(28px,3vw,42px);line-height:1.15;letter-spacing:-.035em;color:var(--navy);margin:9px 0 12px}.head p{color:var(--muted);font-size:15px;margin:0}.features{display:grid;grid-template-columns:repeat(3,1fr);gap:17px}.feature{padding:24px;border:1px solid var(--line);border-radius:18px;box-shadow:0 8px 28px #0a37690b}.feature h3{font-size:16px;color:var(--navy);margin:14px 0 6px}.feature p{font-size:13px;color:var(--muted);margin:0}
.workflow,.deployment{background:#f3f8fd}.steps{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}.step{padding:20px 14px;text-align:center;background:white;border:1px solid var(--line);border-radius:16px}.num{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;margin:0 auto 12px;background:linear-gradient(140deg,var(--cyan),var(--blue));color:white;font-weight:850}.step h3{font-size:14px;color:var(--navy);margin:0 0 5px}.step p{font-size:12px;color:var(--muted);margin:0}
.benefits{display:grid;grid-template-columns:1fr 1fr;gap:32px;align-items:center}.dark-card{padding:32px;border-radius:23px;background:linear-gradient(135deg,#082c63,#075cae);color:white}.dark-card h2{color:white;margin-top:8px}.dark-card p{color:#d7eaff;font-size:14px}.checklist{list-style:none;padding:0;display:grid;gap:12px;font-size:13px}.checklist li:before{content:"✓";color:#65dfb2;font-weight:900;margin-right:10px}.benefit-list{display:grid;gap:19px}.benefit{display:flex;gap:13px}.benefit h3{margin:0 0 4px;font-size:16px;color:var(--navy)}.benefit p{margin:0;font-size:13px;color:var(--muted)}
.deploy-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}.deploy-card{padding:25px;background:white;border:1px solid var(--line);border-radius:18px}.deploy-card h3{color:var(--navy);margin:10px 0 5px}.deploy-card p{color:var(--muted);font-size:13px;margin:0}
.demo{background:linear-gradient(130deg,#082c63,#075cae);color:white}.demo-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:40px;align-items:start}.demo h2{font-size:40px;color:white}.demo-copy p{color:#d7eaff;font-size:14px}.demo-points{display:grid;gap:12px;color:#e8f4ff;font-size:13px;margin-top:25px}.demo-points span{color:#6de0b3;margin-right:8px}.form-card{background:white;color:var(--ink);padding:27px;border-radius:21px;box-shadow:0 20px 60px #0003}.form-card h3{margin:0;color:var(--navy);font-size:22px}.form-card>p{color:var(--muted);font-size:12px;margin:4px 0 18px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.field{display:flex;flex-direction:column;gap:5px}.field.full{grid-column:1/-1}label{font-size:11px;font-weight:750;color:#38516e}input,select,textarea{width:100%;padding:11px;border:1px solid #d5e2ee;border-radius:9px;font:inherit;font-size:13px;background:#fbfdff}textarea{min-height:82px;resize:vertical}.form-card button{width:100%;margin-top:15px}.note{font-size:10px;color:#7b8ca0;margin-top:9px}.success{display:none;margin-top:12px;padding:11px;border-radius:9px;background:#e7f8ef;color:#17643f;font-size:12px}
footer{padding:28px 0;background:#061f47;color:#c7d9ed}.foot{display:flex;justify-content:space-between;align-items:center;gap:20px}.foot img{width:95px;height:48px;object-fit:contain;background:white;padding:4px;border-radius:5px}.footbrand{display:flex;align-items:center;gap:13px}.foot small{display:block;color:#aac0d8;font-size:10px}
@media(max-width:900px){.links{display:none}.menu{display:block}.hero-grid,.benefits,.demo-grid{grid-template-columns:1fr}.features{grid-template-columns:repeat(2,1fr)}.steps{grid-template-columns:repeat(3,1fr)}.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.wrap{width:calc(100% - 28px)}.nav{height:66px}.a2z{width:62px;height:36px}.powered{padding-left:8px;gap:4px}.nav>.btn{display:none}.hero{padding:42px 0}h1{font-size:42px}.lead{font-size:15px}.actions .btn{width:100%}section{padding:55px 0}.features,.deploy-grid{grid-template-columns:1fr}.steps{grid-template-columns:1fr 1fr}.step:last-child{grid-column:1/-1}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.demo h2{font-size:33px}.foot{align-items:flex-start;flex-direction:column}}
</style></head>
<body id="top">
<header><div class="wrap nav"><div class="brand"><div class="powered">Powered by <img class="a2z" src="./logo.jfif" alt="A2Z Creatorz"></div></div>
<nav class="links" id="links"><a href="#features">Capabilities</a><a href="#workflow">How it works</a><a href="#deployment">Deployment</a></nav><a class="btn" href="#demo">Request a Demo →</a><button class="menu" onclick="document.getElementById('links').classList.toggle('open')">☰</button></div></header>
<style>@media(max-width:900px){.links.open{display:flex;position:absolute;top:66px;left:0;right:0;background:white;padding:18px 24px;flex-direction:column;border-bottom:1px solid var(--line)}}</style>
<main>
<section class="hero"><div class="wrap hero-grid"><div><div class="pill">Pharmaceutical operations, connected</div><h1>One Platform.<br><span>Complete Pharma</span><br>Traceability.</h1><p class="lead">Bring pharmaceutical scanning, product validation, traceable labeling and operational reporting together in one secure mobile and web platform.</p><div class="actions"><a class="btn" href="#demo">Request a Live Demo →</a><a class="btn secondary" href="#features">Explore Capabilities</a></div><div class="micro">GS1 Data Matrix workflows · Bluetooth printing · Centralized reporting</div></div><div><img class="visual" src="./product.webp" alt="Pharma Platform mobile app concept showing login, 2D code scanning and scan history"></div></div></section>
<div class="stats"><div class="wrap stats-grid"><div class="stat"><div class="ico">▦</div><div><b>GS1 Data Matrix</b><small>Code scanning & validation</small></div></div><div class="stat"><div class="ico">⌁</div><div><b>Bluetooth Printing</b><small>Thermal label workflows</small></div></div><div class="stat"><div class="ico">♙</div><div><b>Role-Based Access</b><small>User & device controls</small></div></div><div class="stat"><div class="ico">▥</div><div><b>Reports & Exports</b><small>PDF, Excel & CSV</small></div></div></div></div>
<section id="features"><div class="wrap"><div class="head"><div class="kicker">Platform capabilities</div><h2>Built around the workflows that matter.</h2><p>Support operational visibility from the warehouse floor to the management dashboard with connected scanning, printing and reporting capabilities.</p></div><div class="features">
<article class="feature"><div class="ico">▦</div><h3>Smart GS1 Data Matrix Scanning</h3><p>Capture GTIN, expiry date, batch number, serial number and product identifiers using the mobile camera.</p></article>
<article class="feature"><div class="ico">✓</div><h3>Validation & Duplicate Detection</h3><p>Identify duplicate scans, flag unreadable codes and validate scanned information against configured rules.</p></article>
<article class="feature"><div class="ico">▤</div><h3>Bluetooth Label Printing</h3><p>Print traceable labels through supported ESC/POS Bluetooth thermal printers, with print and reprint activity recorded.</p></article>
<article class="feature"><div class="ico">◉</div><h3>Secure Access & Device Control</h3><p>Manage user approvals, registered devices, roles and permissions through controlled access workflows.</p></article>
<article class="feature"><div class="ico">▥</div><h3>Dashboard & Scan History</h3><p>Review scanning activity, print logs and records with filters for product, batch and date.</p></article>
<article class="feature"><div class="ico">⇩</div><h3>Reports & Data Exports</h3><p>Export selected records and filtered results in PDF, Excel and CSV formats, subject to user permissions.</p></article>
</div></div></section>
<section class="workflow" id="workflow"><div class="wrap"><div class="head"><div class="kicker">Simple operational flow</div><h2>From carton scan to management insight.</h2><p>A connected workflow helps teams capture activity, print labels and review records from one platform.</p></div><div class="steps">
<div class="step"><div class="num">1</div><h3>Sign in</h3><p>Users access the app on an approved device.</p></div><div class="step"><div class="num">2</div><h3>Scan & Validate</h3><p>Read the GS1 Data Matrix and check code data.</p></div><div class="step"><div class="num">3</div><h3>Print</h3><p>Print a traceable label using a supported Bluetooth printer.</p></div><div class="step"><div class="num">4</div><h3>Review</h3><p>Supervisors review records, users and print activity.</p></div><div class="step"><div class="num">5</div><h3>Report</h3><p>Export selected or filtered operational records.</p></div></div></div></section>
<section><div class="wrap benefits"><div class="dark-card"><div class="kicker" style="color:#7bd4ff">Operational value</div><h2>More visibility.<br>More accountability.</h2><p>Pharma Platform brings key scanning and labeling activities into a centralized workflow for pharmaceutical teams.</p><ul class="checklist"><li>Trace who scanned, printed or exported, and when.</li><li>Reduce manual handling through configured validation.</li><li>Strengthen accountability with role and device controls.</li><li>Retrieve records and prepare reports more efficiently.</li></ul></div><div class="benefit-list"><div class="benefit"><div class="ico">⌂</div><div><h3>For warehouse & operations teams</h3><p>Support repeatable scanning and labeling workflows with a mobile-first experience.</p></div></div><div class="benefit"><div class="ico">♙</div><div><h3>For supervisors & administrators</h3><p>Manage users, permissions, registered devices and operational records centrally.</p></div></div><div class="benefit"><div class="ico">▥</div><div><h3>For management</h3><p>Review activity summaries, printing records and exportable reports for better visibility.</p></div></div></div></div></section>
<section class="deployment" id="deployment"><div class="wrap"><div class="head"><div class="kicker">Flexible deployment</div><h2>Deployment aligned to your IT environment.</h2><p>Discuss the hosting and network model that best fits your organization's infrastructure and security requirements.</p></div><div class="deploy-grid"><div class="deploy-card"><div class="ico">☁</div><h3>Cloud Deployment</h3><p>Host the platform in an agreed cloud environment, subject to infrastructure, security and connectivity requirements.</p></div><div class="deploy-card"><div class="ico">▣</div><h3>On-Premises Deployment</h3><p>Deploy on the customer's own Windows server and, where required, operate within the company network.</p></div></div></div></section>
<section class="demo" id="demo"><div class="wrap demo-grid"><div class="demo-copy"><div class="kicker" style="color:#83d9ff">Let's discuss your workflow</div><h2>See how Pharma Platform can fit your operation.</h2><p>Request a product demonstration and discuss your scanning, labeling, traceability and reporting requirements with the A2Z Creatorz team.</p><div class="demo-points"><div><span>✓</span> Walk through the mobile app and admin portal</div><div><span>✓</span> Discuss printer, workflow and deployment needs</div><div><span>✓</span> Explore fit for your pharmaceutical operation</div></div></div>
<div class="form-card"><h3>Request a Live Demo</h3><p>Share a few details and our team can follow up about your requirements.</p><?php if ($success): ?>
<div class="success" style="display:block">Thank you! Your demo request has been sent successfully.</div>
<?php elseif ($error !== ''): ?>
<div class="success" style="display:block;background:#fff0f0;color:#9b1c1c"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?><form id="demoForm" method="post" action=""><div class="form-grid">
<div class="field"><label for="name">Full name *</label><input id="name" name="name" required placeholder="Your name"></div><div class="field"><label for="company">Company *</label><input id="company" name="company" required placeholder="Pharmaceutical company"></div>
<div class="field"><label for="email">Business email *</label><input id="email" name="email" type="email" required placeholder="name@company.com"></div><div class="field"><label for="phone">Phone / WhatsApp *</label><input id="phone" name="phone" required placeholder="+ country code"></div>
<div class="field"><label for="role">Your role</label><select id="role" name="role"><option value="">Select role</option><option>CEO / Managing Director</option><option>IT / Technology</option><option>Manufacturing / Operations</option><option>Quality Assurance / Quality Control</option><option>Warehouse / Supply Chain</option><option>Other</option></select></div>
<div class="field"><label for="interest">Primary interest</label><select id="interest" name="interest"><option value="">Select interest</option><option>GS1 Data Matrix scanning</option><option>Serialization & traceability</option><option>Bluetooth label printing</option><option>Admin portal & reporting</option><option>Full platform</option><option>Deployment consultation</option></select></div>
<div class="field full"><label for="message">Tell us about your requirement</label><textarea id="message" name="message" placeholder="Briefly describe your current workflow or challenge..."></textarea></div></div>
<button class="btn" type="submit">Submit Demo Request →</button><div class="note">Your details will be sent to our team by email.</div></form></div></div></section>
</main>
<footer><div class="wrap foot"><div class="footbrand"><div><b>Pharma Platform</b><small>Scan. Validate. Print. Report.</small><small>Powered by A2Z Creatorz</small></div></div><div>© <span id="year"></span> Pharma Platform · <a href="#top">Back to top ↑</a></div></div></footer>
<script>
document.getElementById('year').textContent=new Date().getFullYear();
if(!this.reportValidity())return;document.getElementById('success').style.display='block';this.reset();});
</script></body></html>