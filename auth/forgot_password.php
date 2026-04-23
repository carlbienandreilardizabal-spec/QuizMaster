<?php
session_start();
include("../config/db.php");

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$step  = 1;
$error = "";

// ── Handle "use different email" ──────────────────────────────────────────
if(isset($_GET['clear'])){
    unset($_SESSION['reset_user_id'], $_SESSION['reset_user_name'],
          $_SESSION['reset_user_email'], $_SESSION['reset_code'],
          $_SESSION['reset_code_expires']);
    header("Location: forgot_password.php");
    exit();
}

// ── Restore step from session ─────────────────────────────────────────────
if(!empty($_SESSION['reset_code']) && !empty($_SESSION['reset_user_id'])){
    $step = 2;
}

// ── STEP 1 — Find account & send code ────────────────────────────────────
if(isset($_POST['find_account'])){
    $email  = trim($_POST['email']);
    $result = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
    $result->bind_param("s", $email);
    $result->execute();
    $res  = $result->get_result();
    $user = $res->fetch_assoc();

    if(!$user){
        $error = "⚠️ No account found with that email.";
        $step  = 1;
    } else {
        // Generate 6-digit code valid for 15 minutes
        $code    = strval(rand(100000, 999999));
        $expires = time() + (15 * 60);

        $_SESSION['reset_user_id']      = $user['id'];
        $_SESSION['reset_user_name']    = $user['name'];
        $_SESSION['reset_user_email']   = $email;
        $_SESSION['reset_code']         = $code;
        $_SESSION['reset_code_expires'] = $expires;

        // Send code via Brevo
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp-relay.brevo.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'a4d11d001@smtp-brevo.com';
            $mail->Password = getenv("SMTP_KEY");
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom('carlbienandreilardizabal@gmail.com', 'QuizMaster');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Your QuizMaster Password Reset Code';
            $mail->Body    = "
                <div style='font-family:sans-serif;max-width:480px;margin:auto;padding:30px;background:#f9f9f9;border-radius:12px;'>
                    <h2 style='color:#7c3aed;margin:0 0 8px;'>🔐 Password Reset</h2>
                    <p style='color:#444;'>Hi <strong>{$user['name']}</strong>,</p>
                    <p style='color:#444;'>Use the code below to reset your password. It expires in <strong>15 minutes</strong>.</p>
                    <div style='font-size:40px;font-weight:bold;letter-spacing:14px;text-align:center;
                                background:#ede9fe;padding:24px;border-radius:10px;color:#4c1d95;margin:24px 0;'>
                        {$code}
                    </div>
                    <p style='color:#888;font-size:13px;'>If you didn't request this, you can safely ignore this email.</p>
                </div>
            ";
            $mail->AltBody = "Your password reset code is: {$code}. It expires in 15 minutes.";
            $mail->send();
            $step = 2;
        } catch (Exception $e) {
            $error = "❌ Could not send email. Error: " . $mail->ErrorInfo;
            $step  = 1;
            unset($_SESSION['reset_user_id'], $_SESSION['reset_user_name'],
                  $_SESSION['reset_user_email'], $_SESSION['reset_code'],
                  $_SESSION['reset_code_expires']);
        }
    }
}

// ── STEP 2 — Verify code ──────────────────────────────────────────────────
if(isset($_POST['verify_code'])){
    if(empty($_SESSION['reset_code'])){
        header("Location: forgot_password.php");
        exit();
    }

    $entered = trim($_POST['code']);

    if(time() > $_SESSION['reset_code_expires']){
        $error = "⚠️ Code has expired. Please request a new one.";
        unset($_SESSION['reset_code'], $_SESSION['reset_code_expires']);
        $step = 1;
        unset($_SESSION['reset_user_id'], $_SESSION['reset_user_name'], $_SESSION['reset_user_email']);
    } elseif($entered !== $_SESSION['reset_code']){
        $error = "⚠️ Incorrect code. Please try again.";
        $step  = 2;
    } else {
        // Code is correct — move to step 3
        unset($_SESSION['reset_code'], $_SESSION['reset_code_expires']);
        $_SESSION['reset_verified'] = true;
        $step = 3;
    }
}

// ── STEP 3 — Set new password ─────────────────────────────────────────────
if(isset($_POST['reset_password'])){
    if(empty($_SESSION['reset_user_id']) || empty($_SESSION['reset_verified'])){
        header("Location: forgot_password.php");
        exit();
    }

    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if(strlen($new_password) < 6){
        $error = "⚠️ Password must be at least 6 characters.";
        $step  = 3;
    } elseif($new_password !== $confirm_password){
        $error = "⚠️ Passwords do not match.";
        $step  = 3;
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $uid    = intval($_SESSION['reset_user_id']);
        $conn->query("UPDATE users SET password='$hashed' WHERE id=$uid");

        unset($_SESSION['reset_user_id'], $_SESSION['reset_user_name'],
              $_SESSION['reset_user_email'], $_SESSION['reset_verified']);

        $step = 4;
    }
}

// Restore step 3 from session
if($step === 1 && !empty($_SESSION['reset_verified']) && !empty($_SESSION['reset_user_id'])){
    $step = 3;
}

include("../includes/header.php");
?>

<style>
body, html {
    height: 100%;
    margin: 0;
    font-family: "Segoe UI", sans-serif;
    background: #2c0340;
    color: white;
}
.fp-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
    box-sizing: border-box;
}
.card {
    background: linear-gradient(145deg, #3a0f70, #2c0340);
    padding: 40px 50px;
    border-radius: 20px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    text-align: center;
    max-width: 450px;
    width: 100%;
    animation: fadeIn 0.6s ease forwards;
}
.card h2 { color: #facc15; margin-bottom: 6px; }
.card .subtitle { font-size: 13px; color: #b09fd0; margin-bottom: 24px; line-height: 1.6; }
.card input {
    width: 100%; padding: 12px 15px; margin: 8px 0;
    border-radius: 10px; border: 1px solid rgba(139,92,246,0.3);
    background: rgba(255,255,255,0.06); color: #f0f0ff;
    font-size: 15px; outline: none; box-sizing: border-box; transition: border-color 0.2s;
}
.card input::placeholder { color: #7a6b90; }
.card input:focus { border-color: #7c3aed; background: rgba(124,58,237,0.08); }
.card button[type="submit"] {
    padding: 13px 30px; font-size: 16px; font-weight: bold;
    border: none; border-radius: 12px; cursor: pointer;
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white; margin-top: 14px; width: 100%;
    box-shadow: 0 4px 14px rgba(37,99,235,0.35); transition: all 0.3s;
}
.card button[type="submit"]:hover {
    background: linear-gradient(135deg, #1e4bb8, #1e3a8a);
    box-shadow: 0 6px 18px rgba(37,99,235,0.5);
    transform: translateY(-2px);
}
.error-msg {
    background: rgba(248,113,113,0.1); border: 1px solid rgba(248,113,113,0.3);
    color: #fca5a5; padding: 10px 14px; border-radius: 10px;
    font-size: 14px; margin-bottom: 16px;
}
.success-msg {
    background: rgba(74,222,128,0.08); border: 1px solid rgba(74,222,128,0.3);
    color: #86efac; padding: 10px 14px; border-radius: 10px;
    font-size: 14px; margin-bottom: 16px;
}
/* Step dots */
.steps { display: flex; justify-content: center; align-items: center; gap: 8px; margin-bottom: 24px; }
.step-dot { width: 10px; height: 10px; border-radius: 50%; background: rgba(139,92,246,0.2); border: 1px solid rgba(139,92,246,0.3); transition: all 0.3s; }
.step-dot.active { background: #7c3aed; box-shadow: 0 0 8px rgba(124,58,237,0.5); width: 28px; border-radius: 5px; }
.step-dot.done { background: #4ade80; border-color: #4ade80; }
/* Password wrapper */
.password-wrapper { position: relative; width: 100%; }
.password-wrapper input { padding-right: 46px; }
.toggle-password { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 0; display: flex; align-items: center; color: #7a6b90; transition: color 0.2s; }
.toggle-password:hover { color: #7c3aed; }
/* User badge */
.user-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(124,58,237,0.12); border: 1px solid rgba(124,58,237,0.25); border-radius: 20px; padding: 6px 16px; font-size: 13px; color: #c4b5fd; margin-bottom: 20px; flex-wrap: wrap; justify-content: center; }
/* Code inputs */
.code-inputs { display: flex; justify-content: center; gap: 10px; margin: 16px 0; }
.code-inputs input {
    width: 48px; height: 56px; text-align: center; font-size: 22px; font-weight: bold;
    border-radius: 10px; border: 1px solid rgba(139,92,246,0.3);
    background: rgba(255,255,255,0.06); color: #f0f0ff; outline: none;
    transition: border-color 0.2s; caret-color: #7c3aed; padding: 0;
    box-sizing: border-box;
}
.code-inputs input:focus { border-color: #7c3aed; background: rgba(124,58,237,0.1); }
.resend-link { font-size: 13px; color: #b09fd0; margin-top: 12px; display: block; }
.resend-link a { color: #a78bfa; text-decoration: none; }
.resend-link a:hover { color: #f0f0ff; }
.back-link { display: inline-block; margin-top: 16px; font-size: 13px; color: #b09fd0; cursor: pointer; text-decoration: none; }
.back-link:hover { color: #f0f0ff; }
/* Strength bar */
.strength-bar { height: 4px; border-radius: 4px; background: #4a2070; margin: 4px 0 12px; overflow: hidden; }
.strength-fill { height: 100%; border-radius: 4px; width: 0%; transition: width 0.3s, background 0.3s; }
.strength-label { font-size: 12px; color: #b09fd0; text-align: left; margin-bottom: 2px; height: 16px; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="fp-container">
    <div class="card">

        <!-- Step dots -->
        <div class="steps">
            <div class="step-dot <?= $step >= 1 ? ($step > 1 ? 'done' : 'active') : ''; ?>"></div>
            <div class="step-dot <?= $step >= 2 ? ($step > 2 ? 'done' : 'active') : ''; ?>"></div>
            <div class="step-dot <?= $step >= 3 ? ($step > 3 ? 'done' : 'active') : ''; ?>"></div>
            <div class="step-dot <?= $step >= 4 ? 'done' : ''; ?>"></div>
        </div>

        <?php if($step === 1): ?>
        <!-- ── STEP 1: Enter Email ── -->
        <h2>🔑 Forgot Password</h2>
        <p class="subtitle">Enter the email linked to your account and we'll send you a 6-digit reset code.</p>
        <?php if($error): ?><div class="error-msg"><?= htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST" autocomplete="off">
            <input type="email" name="email" placeholder="Your email address" required>
            <button type="submit" name="find_account">Send Reset Code 📨</button>
        </form>
        <a href="login.php" class="back-link">← Back to Login</a>

        <?php elseif($step === 2): ?>
        <!-- ── STEP 2: Enter Code ── -->
        <h2>📨 Check Your Email</h2>
        <div class="user-badge">
            ✉️ <?= htmlspecialchars($_SESSION['reset_user_email']); ?>
        </div>
        <p class="subtitle">We sent a 6-digit code to your email. Enter it below. It expires in <strong>15 minutes</strong>.</p>
        <?php if($error): ?><div class="error-msg"><?= htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST" autocomplete="off" id="codeForm">
            <input type="hidden" name="code" id="fullCode">
            <div class="code-inputs">
                <input type="text" maxlength="1" class="digit" inputmode="numeric">
                <input type="text" maxlength="1" class="digit" inputmode="numeric">
                <input type="text" maxlength="1" class="digit" inputmode="numeric">
                <input type="text" maxlength="1" class="digit" inputmode="numeric">
                <input type="text" maxlength="1" class="digit" inputmode="numeric">
                <input type="text" maxlength="1" class="digit" inputmode="numeric">
            </div>
            <button type="submit" name="verify_code">Verify Code ✅</button>
        </form>
        <span class="resend-link">Code expired? <a href="forgot_password.php?clear=1">Request a new one</a></span>
        <a href="forgot_password.php?clear=1" class="back-link">← Use a different email</a>

        <?php elseif($step === 3): ?>
        <!-- ── STEP 3: New Password ── -->
        <h2>🔒 New Password</h2>
        <div class="user-badge">
            👤 <?= htmlspecialchars($_SESSION['reset_user_name']); ?>
            &nbsp;·&nbsp;
            <?= htmlspecialchars($_SESSION['reset_user_email']); ?>
        </div>
        <?php if($error): ?><div class="error-msg"><?= htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST" autocomplete="off">
            <div class="password-wrapper">
                <input type="password" name="new_password" id="pw1" placeholder="New password" minlength="6" required>
                <button type="button" class="toggle-password" onclick="togglePw('pw1','eye1-show','eye1-hide')">
                    <svg id="eye1-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg id="eye1-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>
            <div class="strength-label" id="strengthLabel"></div>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
            <div class="password-wrapper">
                <input type="password" name="confirm_password" id="pw2" placeholder="Confirm new password" minlength="6" required>
                <button type="button" class="toggle-password" onclick="togglePw('pw2','eye2-show','eye2-hide')">
                    <svg id="eye2-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg id="eye2-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>
            <button type="submit" name="reset_password">Reset Password ✅</button>
        </form>

        <?php elseif($step === 4): ?>
        <!-- ── STEP 4: Success ── -->
        <h2>🎉 All Done!</h2>
        <div class="success-msg">✅ Password reset successfully! You can now log in.</div>
        <a href="login.php" style="display:block;padding:13px;background:linear-gradient(135deg,#2563eb,#1e40af);border-radius:12px;color:white;font-weight:bold;text-decoration:none;margin-top:8px;box-shadow:0 4px 14px rgba(37,99,235,0.35);">
            Go to Login →
        </a>

        <?php endif; ?>

    </div>
</div>

<script>
// ── 6-digit code input behaviour ──────────────────────────────────────────
const digits = document.querySelectorAll('.digit');
digits.forEach((input, index) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/[^0-9]/g, '');
        if(input.value && index < digits.length - 1) digits[index + 1].focus();
    });
    input.addEventListener('keydown', (e) => {
        if(e.key === 'Backspace' && !input.value && index > 0) digits[index - 1].focus();
    });
    input.addEventListener('paste', (e) => {
        e.preventDefault();
        const pasted = e.clipboardData.getData('text').replace(/[^0-9]/g, '');
        pasted.split('').forEach((char, i) => { if(digits[i]) digits[i].value = char; });
        const next = Math.min(pasted.length, digits.length - 1);
        digits[next].focus();
    });
});
const codeForm = document.getElementById('codeForm');
if(codeForm){
    codeForm.addEventListener('submit', () => {
        document.getElementById('fullCode').value = Array.from(digits).map(d => d.value).join('');
    });
}

// ── Password toggle ───────────────────────────────────────────────────────
function togglePw(inputId, showId, hideId){
    const input = document.getElementById(inputId);
    const show  = document.getElementById(showId);
    const hide  = document.getElementById(hideId);
    if(!input) return;
    if(input.type === 'password'){ input.type = 'text'; show.style.display = 'none'; hide.style.display = 'block'; }
    else { input.type = 'password'; show.style.display = 'block'; hide.style.display = 'none'; }
}

// ── Password strength meter ───────────────────────────────────────────────
const pw1 = document.getElementById('pw1');
if(pw1){
    pw1.addEventListener('input', function(){
        const val = this.value;
        const fill  = document.getElementById('strengthFill');
        const label = document.getElementById('strengthLabel');
        let strength = 0;
        if(val.length >= 6)           strength++;
        if(/[A-Z]/.test(val))         strength++;
        if(/[0-9]/.test(val))         strength++;
        if(/[^A-Za-z0-9]/.test(val))  strength++;
        const levels = [
            { pct:'0%',   color:'',        text:'' },
            { pct:'25%',  color:'#ef4444', text:'Weak' },
            { pct:'50%',  color:'#f97316', text:'Fair' },
            { pct:'75%',  color:'#eab308', text:'Good' },
            { pct:'100%', color:'#22c55e', text:'Strong 💪' },
        ];
        fill.style.width      = levels[strength].pct;
        fill.style.background = levels[strength].color;
        label.textContent     = levels[strength].text;
    });
}
</script>

<?php include("../includes/footer.php"); ?>