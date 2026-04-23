<?php
session_start();
include('../test.php');
include("../config/db.php");

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if($user && $user['password'] && password_verify($password, $user['password'])){
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'    => $user['id'],
            'email' => $user['email'],
            'role'  => $user['role']
        ];

        if($user['role'] === "teacher"){
            header("Location: ../teacher/dashboard.php");
        } else {
            header("Location: ../student/home.php");
        }
        exit();
    } else {
        $error = "⚠️ Invalid email or password.";
    }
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

.login-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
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

.card h2 {
    margin-bottom: 6px;
    color: #f0f0ff;
}

.card .subtitle {
    font-size: 13px;
    color: #b09fd0;
    margin-bottom: 24px;
}

.card input {
    width: 100%;
    padding: 12px 15px;
    margin: 8px 0;
    border-radius: 10px;
    border: 1px solid rgba(139,92,246,0.3);
    background: rgba(255,255,255,0.06);
    color: #f0f0ff;
    font-size: 15px;
    outline: none;
    transition: border-color 0.2s;
    box-sizing: border-box;
}

.card input::placeholder { color: #7a6b90; }

.card input:focus {
    border-color: #7c3aed;
    background: rgba(124,58,237,0.08);
}

.card button[name="login"] {
    padding: 13px 30px;
    font-size: 16px;
    font-weight: bold;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
    margin-top: 14px;
    width: 100%;
    box-shadow: 0 4px 14px rgba(37,99,235,0.35);
    transition: all 0.3s;
}

.card button[name="login"]:hover {
    background: linear-gradient(135deg, #1e4bb8, #1e3a8a);
    box-shadow: 0 6px 18px rgba(37,99,235,0.5);
    transform: translateY(-2px);
}

.error-msg {
    background: rgba(248,113,113,0.1);
    border: 1px solid rgba(248,113,113,0.3);
    color: #fca5a5;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 14px;
}

/* Password wrapper */
.password-wrapper {
    position: relative;
    width: 100%;
}

.password-wrapper input {
    padding-right: 46px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    padding: 0;
    display: flex;
    align-items: center;
    color: #7a6b90;
    transition: color 0.2s;
}

.toggle-password:hover {
    color: #7c3aed;
}

/* Divider */
.divider {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 20px 0;
}
.divider::before,
.divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(139,92,246,0.25);
}
.divider span {
    font-size: 12px;
    color: #7a6b90;
    white-space: nowrap;
}

/* Google button */
.btn-google {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 12px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.15);
    background: rgba(255,255,255,0.07);
    color: #f0f0ff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s;
    box-sizing: border-box;
}
.btn-google:hover {
    background: rgba(255,255,255,0.14);
    border-color: rgba(255,255,255,0.3);
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(0,0,0,0.25);
}
.btn-google svg {
    flex-shrink: 0;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
</style>

<div class="login-container">
    <div class="card">
        <h2>Welcome Back 👋</h2>
        <p class="subtitle">Log in to your account to continue</p>

        <?php if(isset($error)): ?>
            <div class="error-msg"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div class="error-msg">⚠️ Google login failed. Please try again.</div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="email" name="email" placeholder="Email" required>

            <div class="password-wrapper">
                <input type="password" name="password" id="password" placeholder="Password" required>
                <button type="button" class="toggle-password" onclick="togglePassword()" title="Show/hide password">
                    <svg id="eye-show" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg id="eye-hide" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95M6.343 6.343A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.956 9.956 0 01-1.357 2.572M6.343 6.343L3 3m3.343 3.343l11.314 11.314M17.657 17.657L21 21"/>
                    </svg>
                </button>
            </div>

            <button name="login">Login 🚀</button>
        </form>

        <!-- Divider -->
        <div class="divider"><span>or continue with</span></div>

        <!-- Google Login Button -->
        <a href="google_login.php" class="btn-google">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 48 48">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                <path fill="none" d="M0 0h48v48H0z"/>
            </svg>
            Continue with Google
        </a>

        <p style="margin-top:14px; font-size:14px;">
            <a href="forgot_password.php" style="color:#b09fd0;">Forgot your password?</a>
        </p>
        <p style="margin-top:8px; color:#d1c4fc; font-size:14px;">
            Don't have an account? <a href="signup.php" style="color:#4ade80; font-weight:600;">Sign Up</a>
        </p>
    </div>
</div>

<script>
function togglePassword() {
    const input   = document.getElementById('password');
    const eyeShow = document.getElementById('eye-show');
    const eyeHide = document.getElementById('eye-hide');

    if (input.type === 'password') {
        input.type = 'text';
        eyeShow.style.display = 'none';
        eyeHide.style.display = 'block';
    } else {
        input.type = 'password';
        eyeShow.style.display = 'block';
        eyeHide.style.display = 'none';
    }
}
</script>

<?php include("../includes/footer.php"); ?>