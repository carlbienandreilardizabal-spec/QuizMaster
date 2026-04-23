<?php
session_start();
include("../config/db.php");

// Must have come from google_callback.php
if (empty($_SESSION['google_pending'])) {
    header("Location: login.php");
    exit();
}

// Change this to your secret teacher code
define('TEACHER_CODE', 'TEACH2025');

$error   = "";
$pending = $_SESSION['google_pending'];

if (isset($_POST['choose_role'])) {
    $role         = $_POST['role'];
    $teacher_code = trim($_POST['teacher_code'] ?? '');

    if (!in_array($role, ['student', 'teacher'])) {
        $error = "⚠️ Invalid role selected.";
    } elseif ($role === 'teacher' && $teacher_code !== TEACHER_CODE) {
        $error = "⚠️ Invalid teacher code.";
    } else {
        $google_id = $conn->real_escape_string($pending['google_id']);
        $email     = $conn->real_escape_string($pending['email']);
        $name      = $conn->real_escape_string($pending['name']);

        $ins = $conn->prepare("INSERT INTO users (name, email, google_id, role) VALUES (?, ?, ?, ?)");
        $ins->bind_param("ssss", $name, $email, $google_id, $role);
        $ins->execute();

        $new_id = $conn->insert_id;

        unset($_SESSION['google_pending']);
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'    => $new_id,
            'email' => $email,
            'role'  => $role,
        ];

        header($role === 'teacher'
            ? "Location: ../teacher/dashboard.php"
            : "Location: ../student/home.php");
        exit();
    }
}

include("../includes/header.php");
?>

<style>
/* ── Reset & base ── */
*, *::before, *::after { box-sizing: border-box; }

body, html {
    margin: 0;
    padding: 0;
    font-family: "Segoe UI", sans-serif;
    background: #2c0340;
    color: white;
    min-height: 100%;
}

/* ── Make body a flex column so footer always sits at the bottom ── */
body {
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* ── The page content grows to fill available space ── */
.page-content {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 40px 20px;
}

/* ── Card ── */
.card {
    background: linear-gradient(145deg, #3a0f70, #2c0340);
    padding: 40px 50px;
    border-radius: 20px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    text-align: center;
    width: 100%;
    max-width: 460px;
    animation: fadeIn 0.6s ease forwards;
}

/* ── Responsive: smaller padding on mobile ── */
@media (max-width: 520px) {
    .card {
        padding: 30px 22px;
        border-radius: 16px;
    }
}

.card h2 { color: #facc15; margin: 0 0 6px; font-size: clamp(18px, 4vw, 22px); }
.subtitle {
    font-size: 13px; color: #b09fd0;
    margin-bottom: 24px; line-height: 1.6;
}

/* ── Google user badge ── */
.google-badge {
    display: flex;
    align-items: center;
    gap: 12px;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(139,92,246,0.25);
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 24px;
    text-align: left;
    word-break: break-word;
}
.google-avatar {
    width: 42px; height: 42px; border-radius: 50%;
    background: linear-gradient(135deg, #7c3aed, #5b1fa8);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0;
}
.google-info { overflow: hidden; }
.google-name  { font-size: 14px; font-weight: 700; color: #f0e8ff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.google-email { font-size: 12px; color: #b09fd0; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ── Role cards ── */
.role-cards {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}
@media (max-width: 360px) {
    .role-cards { flex-direction: column; }
}
.role-card {
    flex: 1;
    padding: 16px 10px;
    border-radius: 14px;
    border: 2px solid rgba(139,92,246,0.2);
    background: rgba(255,255,255,0.04);
    cursor: pointer;
    transition: all 0.25s;
    text-align: center;
}
.role-card:hover {
    border-color: rgba(139,92,246,0.5);
    background: rgba(124,58,237,0.1);
}
.role-card.selected {
    border-color: #7c3aed;
    background: rgba(124,58,237,0.18);
    box-shadow: 0 0 16px rgba(124,58,237,0.3);
}
.role-card input[type="radio"] { display: none; }
.role-icon  { font-size: 32px; margin-bottom: 8px; }
.role-label { font-size: 14px; font-weight: 700; color: #f0e8ff; }
.role-desc  { font-size: 11px; color: #b09fd0; margin-top: 4px; }

/* ── Teacher code ── */
#teacher-code-group {
    display: none;
    margin-bottom: 8px;
}
#teacher-code-group input {
    width: 100%;
    padding: 12px 15px;
    border-radius: 10px;
    border: 1px solid rgba(139,92,246,0.3);
    background: rgba(255,255,255,0.06);
    color: #f0f0ff;
    font-size: 15px;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.2s;
}
#teacher-code-group input:focus { border-color: #7c3aed; }
#teacher-code-group input::placeholder { color: #7a6b90; }
.teacher-hint { font-size: 12px; color: #7a6b90; margin: 6px 0 14px; text-align: left; }

/* ── Submit button ── */
.btn-submit {
    width: 100%;
    padding: 13px;
    font-size: 16px;
    font-weight: bold;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    background: linear-gradient(135deg, #7c3aed, #5b1fa8);
    color: white;
    box-shadow: 0 4px 14px rgba(124,58,237,0.4);
    transition: all 0.3s;
    margin-top: 6px;
}
.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(124,58,237,0.55);
}

/* ── Error ── */
.error-msg {
    background: rgba(248,113,113,0.1);
    border: 1px solid rgba(248,113,113,0.3);
    color: #fca5a5;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 16px;
}

/* ── Back link ── */
.back-link {
    display: inline-block;
    margin-top: 16px;
    font-size: 13px;
    color: #b09fd0;
    text-decoration: none;
}
.back-link:hover { color: #f0f0ff; }

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
</style>

<div class="page-content">
    <div class="card">
        <h2>👋 Almost There!</h2>
        <p class="subtitle">Welcome! Just choose your role to finish setting up your account.</p>

        <!-- Google user info -->
        <div class="google-badge">
            <div class="google-avatar">👤</div>
            <div class="google-info">
                <div class="google-name"><?= htmlspecialchars($pending['name']); ?></div>
                <div class="google-email"><?= htmlspecialchars($pending['email']); ?></div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" id="roleForm">

            <div class="role-cards">
                <label class="role-card" id="card-student" onclick="selectRole('student')">
                    <input type="radio" name="role" value="student" id="role-student">
                    <div class="role-icon">🎓</div>
                    <div class="role-label">Student</div>
                    <div class="role-desc">Join classes & take quizzes</div>
                </label>
                <label class="role-card" id="card-teacher" onclick="selectRole('teacher')">
                    <input type="radio" name="role" value="teacher" id="role-teacher">
                    <div class="role-icon">👩‍🏫</div>
                    <div class="role-label">Teacher</div>
                    <div class="role-desc">Create classes & quizzes</div>
                </label>
            </div>

            <div id="teacher-code-group">
                <input type="password" name="teacher_code" id="teacherCode"
                       placeholder="Enter teacher access code" autocomplete="off">
                <p class="teacher-hint">🔒 Ask your administrator for the teacher access code.</p>
            </div>

            <button type="submit" name="choose_role" class="btn-submit">Continue →</button>
        </form>

        <a href="login.php" class="back-link">← Back to Login</a>
    </div>
</div>

<script>
function selectRole(role) {
    document.getElementById('role-' + role).checked = true;

    document.getElementById('card-student').classList.remove('selected');
    document.getElementById('card-teacher').classList.remove('selected');
    document.getElementById('card-' + role).classList.add('selected');

    const tcGroup = document.getElementById('teacher-code-group');
    const tcInput = document.getElementById('teacherCode');
    if (role === 'teacher') {
        tcGroup.style.display = 'block';
        tcInput.required = true;
    } else {
        tcGroup.style.display = 'none';
        tcInput.required = false;
        tcInput.value = '';
    }
}

window.addEventListener('load', () => selectRole('student'));
</script>

<?php include("../includes/footer.php"); ?>