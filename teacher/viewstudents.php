<?php
// Prevent browser from caching this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
session_start();
require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== "teacher") {
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id  = intval($_SESSION['user']['id']);
$teacherData = $conn->query("SELECT * FROM users WHERE id=$teacher_id")->fetch_assoc();
$msg = "";
$msg_type = "";
$self = $_SERVER['PHP_SELF'];

/* ── Fetch teacher classes ── */
$classes = [];
$class_query = $conn->query("SELECT * FROM classes WHERE teacher_id = $teacher_id ORDER BY class_name ASC");
while ($row = $class_query->fetch_assoc()) $classes[] = $row;

/* ── Add student ── */
if (isset($_POST['add_student'])) {
    $name         = $conn->real_escape_string(trim($_POST['name']));
    $email        = $conn->real_escape_string(trim($_POST['email']));
    $password_raw = trim($_POST['password']);
    $class_id     = intval($_POST['class_id']);

    if (empty($name) || empty($email) || empty($password_raw) || empty($class_id)) {
        $msg = "⚠️ Please fill all fields."; $msg_type = "warn";
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email='$email'");
        if ($check->num_rows > 0) {
            $msg = "⚠️ Email already exists."; $msg_type = "warn";
        } else {
            $password = password_hash($password_raw, PASSWORD_DEFAULT);
            $conn->query("INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password', 'student')");
            $student_id = $conn->insert_id;
            $conn->query("INSERT INTO class_students (class_id, student_id) VALUES ($class_id, $student_id)");
            $msg = "✅ Student added successfully!"; $msg_type = "success";
        }
    }
}

/* ── Edit student ── */
if (isset($_POST['edit_student'])) {
    $student_id = intval($_POST['student_id']);
    $name       = $conn->real_escape_string(trim($_POST['name']));
    $email      = $conn->real_escape_string(trim($_POST['email']));
    $class_id   = intval($_POST['class_id']);

    $verify = $conn->query("SELECT cs.student_id FROM class_students cs JOIN classes c ON cs.class_id = c.id WHERE c.teacher_id = $teacher_id AND cs.student_id = $student_id");
    if ($verify->num_rows > 0) {
        $conn->query("UPDATE users SET name='$name', email='$email' WHERE id=$student_id AND role='student'");
        $conn->query("DELETE cs FROM class_students cs JOIN classes c ON cs.class_id = c.id WHERE c.teacher_id = $teacher_id AND cs.student_id = $student_id");
        $conn->query("INSERT INTO class_students (class_id, student_id) VALUES ($class_id, $student_id)");
        $msg = "✅ Student updated successfully!"; $msg_type = "success";
    } else {
        $msg = "⚠️ Unauthorized action."; $msg_type = "warn";
    }
}

/* ── Delete student ── */
if (isset($_GET['delete_student'])) {
    $student_id = intval($_GET['delete_student']);
    $verify = $conn->query("SELECT cs.student_id FROM class_students cs JOIN classes c ON cs.class_id = c.id WHERE c.teacher_id = $teacher_id AND cs.student_id = $student_id");
    if ($verify->num_rows > 0) {
        $conn->query("DELETE cs FROM class_students cs JOIN classes c ON cs.class_id = c.id WHERE c.teacher_id = $teacher_id AND cs.student_id = $student_id");
        $conn->query("DELETE r FROM results r JOIN quizzes q ON r.quiz_id = q.id WHERE q.teacher_id = $teacher_id AND r.student_id = $student_id");
        $conn->query("DELETE FROM users WHERE id=$student_id AND role='student'");
        $msg = "✅ Student deleted successfully!"; $msg_type = "success";
    } else {
        $msg = "⚠️ Unauthorized action."; $msg_type = "warn";
    }
}

/* ── Fetch edit student ── */
$edit_student = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = $conn->query("SELECT u.id, u.name, u.email, cs.class_id FROM users u JOIN class_students cs ON u.id = cs.student_id JOIN classes c ON cs.class_id = c.id WHERE u.id = $edit_id AND c.teacher_id = $teacher_id LIMIT 1");
    if ($result->num_rows > 0) $edit_student = $result->fetch_assoc();
}

/* ── Fetch students list ── */
$students = $conn->query("
    SELECT DISTINCT u.id, u.name, u.email, c.class_name
    FROM users u
    JOIN class_students cs ON u.id = cs.student_id
    JOIN classes c ON cs.class_id = c.id
    WHERE c.teacher_id = $teacher_id
    ORDER BY c.class_name ASC, u.name ASC
");

include("../includes/header.php");
?>

<link rel="stylesheet" href="../assets/viewstudent.css">

<link rel="stylesheet" href="../assets/dashboard.css?v=2">

<script>
// Force reload if page is restored from back/forward cache (bfcache)
window.addEventListener('pageshow', function(e){
    if(e.persisted){
        window.location.reload();
    }
});
</script>
<button class="burger-btn" id="burgerBtn" aria-label="Toggle menu">
    <span></span><span></span><span></span>
</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<div class="dashboard-container">

    <!-- ── Sidebar ── -->
    <div class="sidebar">
        <h2>Teacher Menu</h2>

        <div class="teacher-profile-pill" onclick="openEditModal()">
            <div class="teacher-avatar">👩‍🏫</div>
            <div class="teacher-info">
                <div class="teacher-name"><?= htmlspecialchars(explode(' ', $teacherData['name'])[0]); ?></div>
                <div class="teacher-role">✏️ Edit Profile</div>
            </div>
        </div>

        <a href="dashboard.php"><button>🏠 Dashboard</button></a>
        <a href="create_quiz.php"><button>📝 Create Quiz</button></a>
        <a href="view_scores.php"><button>📊 View Scores</button></a>
        <a href="<?= $self; ?>"><button>👥 View Students</button></a>
        <a href="../auth/logout.php"><button>🚪 Logout</button></a>
    </div>

    <!-- ── Main Content ── -->
    <div class="dashboard-main">
        <h1>Manage Students 👥</h1>
        <p>Add, edit, or remove students across your classes.</p>

        <?php if ($msg): ?>
            <div class="msg-box <?= $msg_type; ?>"><?= htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <?php if (empty($classes)): ?>
            <div class="msg-box warn">
                ⚠️ You need to create a class first before adding students.
                Go to your <a href="dashboard.php">Dashboard</a> to create one.
            </div>
        <?php else: ?>

        <!-- Add / Edit Form -->
        <div class="quiz-card">
            <?php if ($edit_student): ?>
                <h2>✏️ Edit Student</h2>
                <form method="POST" action="<?= $self; ?>">
                    <input type="hidden" name="student_id" value="<?= $edit_student['id']; ?>">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($edit_student['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($edit_student['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Assign to Class</label>
                        <select name="class_id" required>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id']; ?>" <?= ($class['id'] == $edit_student['class_id']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="edit_student" class="btn-save">💾 Save Changes</button>
                    <a href="<?= $self; ?>"><button type="button" class="close-btn">Cancel</button></a>
                </form>

            <?php else: ?>
                <h2>➕ Add New Student</h2>
                <form method="POST" action="<?= $self; ?>">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" placeholder="Student's full name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="student@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password" placeholder="Initial password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword()" title="Show/hide password">
                                <svg id="eye-show" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg id="eye-hide" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95M6.343 6.343A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.956 9.956 0 01-1.357 2.572M6.343 6.343L3 3m3.343 3.343l11.314 11.314M17.657 17.657L21 21"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Assign to Class</label>
                        <select name="class_id" required>
                            <option value="">-- Select a Class --</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id']; ?>"><?= htmlspecialchars($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_student" class="btn-save">➕ Add Student</button>
                </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Students Table -->
        <h2>📋 Student List</h2>
        <?php if ($students && $students->num_rows > 0): ?>
            <div class="table-wrapper">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while ($student = $students->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++; ?></td>
                            <td><?= htmlspecialchars($student['name']); ?></td>
                            <td><?= htmlspecialchars($student['email']); ?></td>
                            <td class="action-btns">
                                <a href="<?= $self; ?>?edit=<?= $student['id']; ?>">
                                    <button class="edit-btn">✏️ Edit</button>
                                </a>
                                <a href="<?= $self; ?>?delete_student=<?= $student['id']; ?>"
                                   onclick="return confirm('Delete <?= htmlspecialchars($student['name'], ENT_QUOTES); ?>? This also removes their quiz results.');">
                                    <button class="delete-btn">🗑️ Delete</button>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No students found in your classes yet.</p>
        <?php endif; ?>

    </div>
</div>

<!-- ── Edit Profile Modal ── -->
<div id="editProfileModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(6px);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#1a0029;border:1px solid rgba(139,92,246,0.25);border-radius:20px;padding:32px;width:100%;max-width:460px;box-shadow:0 8px 32px rgba(0,0,0,0.5);animation:slideUp 0.25s ease;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;padding-bottom:16px;border-bottom:1px solid rgba(139,92,246,0.2);">
            <h3 style="font-size:1.1rem;font-weight:700;color:#facc15;margin:0;">✏️ Edit Profile</h3>
            <button onclick="closeEditModal()" style="background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#b09fd0;width:32px;height:32px;cursor:pointer;font-size:0.9rem;">✕</button>
        </div>
        <form method="POST" action="../auth/edit_teacher_profile.php">
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">Full Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($teacherData['name']); ?>" required
                    style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($teacherData['email']); ?>" required
                    style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:24px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">
                    New Password <span style="color:#7a6b90;font-weight:400;text-transform:none;">(leave blank to keep current)</span>
                </label>
                <div style="position:relative;">
                    <input type="password" name="new_password" id="teacherPassword" placeholder="New password"
                        style="width:100%;padding:11px 46px 11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-size:0.9rem;outline:none;box-sizing:border-box;">
                    <button type="button" onclick="toggleTeacherPassword()" style="position:absolute;right:13px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#7a6b90;display:flex;align-items:center;padding:0;">
                        <svg id="t-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg id="t-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                    </button>
                </div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" style="padding:11px 26px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:8px;color:white;font-size:0.9rem;font-weight:600;cursor:pointer;box-shadow:0 4px 16px rgba(124,58,237,0.35);">💾 Save Changes</button>
                <button type="button" onclick="closeEditModal()" style="padding:11px 22px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#b09fd0;font-size:0.9rem;cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
@keyframes slideUp {
    from { transform:translateY(20px); opacity:0; }
    to   { transform:translateY(0);    opacity:1; }
}
.teacher-profile-pill {
    display:flex; align-items:center; gap:8px;
    padding:10px 14px;
    background:rgba(139,92,246,0.12);
    border:1px solid rgba(139,92,246,0.2);
    border-radius:12px; margin-bottom:16px;
    cursor:pointer; transition:0.2s;
}
.teacher-profile-pill:hover { background:rgba(139,92,246,0.22); }
.teacher-avatar {
    width:36px; height:36px; border-radius:50%;
    background:linear-gradient(135deg,#7c3aed,#5b1fa8);
    display:flex; align-items:center; justify-content:center;
    font-size:16px; flex-shrink:0;
}
.teacher-info { overflow:hidden; }
.teacher-name { font-size:13px; font-weight:700; color:#f0e8ff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.teacher-role { font-size:11px; color:#b09fd0; }
</style>

<script>
function togglePassword() {
    const input   = document.getElementById('password');
    const eyeShow = document.getElementById('eye-show');
    const eyeHide = document.getElementById('eye-hide');
    if (input.type === 'password') { input.type = 'text'; eyeShow.style.display = 'none'; eyeHide.style.display = 'block'; }
    else { input.type = 'password'; eyeShow.style.display = 'block'; eyeHide.style.display = 'none'; }
}
function openEditModal(){
    document.getElementById('editProfileModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeEditModal(){
    document.getElementById('editProfileModal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('editProfileModal').addEventListener('click', function(e){
    if(e.target === this) closeEditModal();
});
function toggleTeacherPassword(){
    const input = document.getElementById('teacherPassword');
    const show  = document.getElementById('t-eye-show');
    const hide  = document.getElementById('t-eye-hide');
    if(input.type==='password'){ input.type='text'; show.style.display='none'; hide.style.display='block'; }
    else { input.type='password'; show.style.display='block'; hide.style.display='none'; }
}
</script>


<script>
// ── Burger menu ───────────────────────────────────────────────────────────
(function(){
    const btn     = document.getElementById('burgerBtn');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if(!btn || !sidebar || !overlay) return;

    window.openSidebar = function(){
        sidebar.classList.add('open');
        overlay.classList.add('visible');
        btn.classList.add('open');
        btn.classList.remove('scrolled-down');
        document.body.style.overflow = 'hidden';
    };
    window.closeSidebar = function(){
        sidebar.classList.remove('open');
        overlay.classList.remove('visible');
        btn.classList.remove('open');
        document.body.style.overflow = '';
    };

    btn.addEventListener('click', function(e){
        e.stopPropagation();
        btn.classList.contains('open') ? closeSidebar() : openSidebar();
    });

    // Scroll hide/show
    let lastY = 0, timer = null;
    window.addEventListener('scroll', function(){
        if(sidebar.classList.contains('open')) return;
        const y = window.scrollY;
        if(y > lastY && y > 60){
            btn.classList.add('scrolled-down');
        } else {
            btn.classList.remove('scrolled-down');
        }
        lastY = y;
        clearTimeout(timer);
        timer = setTimeout(function(){ btn.classList.remove('scrolled-down'); }, 1000);
    }, { passive: true });
})();
</script>
<?php include("../includes/footer.php"); ?>