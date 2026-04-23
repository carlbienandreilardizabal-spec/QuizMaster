<?php
include("../config/db.php");

// Change this to any secret code you want — only share it with teachers
define('TEACHER_CODE', 'TEACH2025');

$error = "";

if(isset($_POST['signup'])){
    $name         = $conn->real_escape_string(trim($_POST['name']));
    $email        = $conn->real_escape_string(trim($_POST['email']));
    $password     = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $selected_role = $_POST['role'];
    $teacher_code  = trim($_POST['teacher_code'] ?? '');

    // Validate role — only allow known roles
    if(!in_array($selected_role, ['student', 'teacher'])){
        $error = "⚠️ Invalid role selected.";
    }
    // If teacher, verify the secret code
    elseif($selected_role === 'teacher' && $teacher_code !== TEACHER_CODE){
        $error = "⚠️ Invalid teacher code.";
    }
    else {
        // Check duplicate email
        $check = $conn->query("SELECT id FROM users WHERE email='$email'");
        if($check->num_rows > 0){
            $error = "⚠️ That email is already registered.";
        } else {
            $role = $selected_role; // safe to use now
            $conn->query("INSERT INTO users(name, email, password, role)
                          VALUES('$name', '$email', '$password', '$role')");
            header("Location: login.php");
            exit();
        }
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

.signup-container {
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

.card input, .card select {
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

.card input:focus, .card select:focus {
    border-color: #7c3aed;
    background: rgba(124,58,237,0.08);
}

.card select {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%237a6b90' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 38px;
}

.card select option {
    background: #2c0340;
    color: #f0f0ff;
}

.card button {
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

.card button:hover {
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

/* Teacher code field — hidden by default */
#teacher-code-group {
    display: none;
    overflow: hidden;
    transition: all 0.3s ease;
}

.teacher-hint {
    font-size: 12px;
    color: #7a6b90;
    margin-top: 4px;
    text-align: left;
}

/* Divider */
.divider {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 8px 0;
    color: #7a6b90;
    font-size: 12px;
}

.divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(139,92,246,0.2);
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
</style>

<div class="signup-container">
    <div class="card">
        <h2>Create Account</h2>
        <p class="subtitle">Sign up as a student or teacher</p>

        <?php if(!empty($error)): ?>
            <div class="error-msg"><?= $error; ?></div>
        <?php endif; ?>

        <form method="POST" id="signupForm">
            <input name="name" placeholder="Full Name" required
                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

            <input type="email" name="email" placeholder="Email" required
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

            <input type="password" name="password" placeholder="Password" minlength="6" required>

            <select name="role" id="roleSelect" required onchange="toggleTeacherCode()">
                <option value="" disabled <?= empty($_POST['role']) ? 'selected' : '' ?>>Select Role</option>
                <option value="student" <?= (($_POST['role'] ?? '') === 'student') ? 'selected' : '' ?>>🎓 Student</option>
                <option value="teacher" <?= (($_POST['role'] ?? '') === 'teacher') ? 'selected' : '' ?>>👩‍🏫 Teacher</option>
            </select>

            <!-- Only shown when Teacher is selected -->
            <div id="teacher-code-group">
                <div class="divider">Teacher verification</div>
                <input type="password" name="teacher_code" id="teacherCodeInput"
                    placeholder="Enter teacher code" autocomplete="off">
                <p class="teacher-hint">🔒 Ask your administrator for the teacher access code.</p>
            </div>

            <button name="signup" type="submit">Create Account 🚀</button>
        </form>

        <p style="margin-top:18px; color:#d1c4fc; font-size:14px;">
            Already have an account? <a href="login.php" style="color:#4ade80; font-weight:600;">Log In</a>
        </p>
    </div>
</div>

<script>
function toggleTeacherCode(){
    const role  = document.getElementById('roleSelect').value;
    const group = document.getElementById('teacher-code-group');
    const input = document.getElementById('teacherCodeInput');

    if(role === 'teacher'){
        group.style.display = 'block';
        input.required = true;
    } else {
        group.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}

// On page load, restore teacher code field if role was teacher (e.g. after a failed submit)
window.addEventListener('load', toggleTeacherCode);
</script>

<?php include("../includes/footer.php"); ?>