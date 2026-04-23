<?php
// Prevent browser from caching this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
ini_set('display_errors', 1);
error_reporting(E_ALL);

include("../config/db.php");
include("../includes/header.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "teacher"){
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = intval($_SESSION['user']['id']);
$teacherData = $conn->query("SELECT * FROM users WHERE id=$teacher_id")->fetch_assoc();

/* Close quiz */
if(isset($_GET['close_quiz'])){
    $quiz_id = intval($_GET['close_quiz']);
    $conn->query("UPDATE quizzes SET is_active=0 WHERE id=$quiz_id AND teacher_id=$teacher_id");
    header("Location: dashboard.php"); exit();
}

/* Delete quiz */
if(isset($_GET['delete_quiz'])){
    $quiz_id = intval($_GET['delete_quiz']);
    $check = $conn->query("SELECT is_active FROM quizzes WHERE id=$quiz_id AND teacher_id=$teacher_id");
    if($check && $check->num_rows > 0){
        $quiz = $check->fetch_assoc();
        if($quiz['is_active'] == 0){
            $conn->query("DELETE FROM results WHERE quiz_id=$quiz_id");
            $questions = $conn->query("SELECT id FROM questions WHERE quiz_id=$quiz_id");
            while($q = $questions->fetch_assoc()){
                $conn->query("DELETE FROM choices WHERE question_id=".$q['id']);
            }
            $conn->query("DELETE FROM questions WHERE quiz_id=$quiz_id");
            $conn->query("DELETE FROM quizzes WHERE id=$quiz_id AND teacher_id=$teacher_id");
            $_SESSION['msg'] = "✅ Quiz deleted successfully!";
        } else {
            $_SESSION['msg'] = "⚠️ Only closed quizzes can be deleted.";
        }
    }
    header("Location: dashboard.php"); exit();
}

/* Generate class code */
if(isset($_POST['generate_class'])){
    $class_name = $conn->real_escape_string($_POST['class_name']);
    $class_code = strtoupper(bin2hex(random_bytes(3)));
    $conn->query("INSERT INTO classes (teacher_id, class_name, class_code) VALUES ($teacher_id, '$class_name', '$class_code')");
    $_SESSION['msg'] = "✅ Class \"$class_name\" created! Code: $class_code";
    header("Location: dashboard.php"); exit();
}

/* Analytics */
$total_quizzes  = $conn->query("SELECT COUNT(*) AS c FROM quizzes WHERE teacher_id=$teacher_id")->fetch_assoc()['c'];
$active_quizzes = $conn->query("SELECT COUNT(*) AS c FROM quizzes WHERE teacher_id=$teacher_id AND is_active=1")->fetch_assoc()['c'];
$total_students = $conn->query("SELECT COUNT(DISTINCT cs.student_id) AS c FROM class_students cs JOIN classes cl ON cs.class_id=cl.id WHERE cl.teacher_id=$teacher_id")->fetch_assoc()['c'];
$total_classes  = $conn->query("SELECT COUNT(*) AS c FROM classes WHERE teacher_id=$teacher_id")->fetch_assoc()['c'];

/* Quizzes with student count */
$quizzes = $conn->query("
    SELECT q.*, COUNT(r.id) AS total_students
    FROM quizzes q
    LEFT JOIN results r ON q.id = r.quiz_id
    WHERE q.teacher_id = $teacher_id
    GROUP BY q.id
    ORDER BY q.id DESC
");

/* Chart data */
$quiz_titles = []; $student_counts = [];
if($quizzes && $quizzes->num_rows > 0){
    $tmp = $conn->query("SELECT q.title, COUNT(r.id) AS total_students FROM quizzes q LEFT JOIN results r ON q.id=r.quiz_id WHERE q.teacher_id=$teacher_id GROUP BY q.id ORDER BY q.id DESC");
    while($row = $tmp->fetch_assoc()){
        $quiz_titles[]    = $row['title'];
        $student_counts[] = $row['total_students'];
    }
}

/* Classes with students */
$classes = $conn->query("SELECT * FROM classes WHERE teacher_id=$teacher_id ORDER BY id DESC");

/* Pre-fetch students per class */
$class_students_map = [];
$cs_result = $conn->query("
    SELECT cs.class_id, u.name, u.email
    FROM class_students cs
    JOIN users u ON cs.student_id = u.id
    JOIN classes c ON cs.class_id = c.id
    WHERE c.teacher_id = $teacher_id
    ORDER BY u.name ASC
");
while($cs = $cs_result->fetch_assoc()){
    $class_students_map[$cs['class_id']][] = $cs;
}
?>

<div id="toast-container" style="position:fixed;top:20px;right:20px;z-index:9999;"></div>

<!-- ── EDIT PROFILE MODAL ── -->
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

<!-- ── CLASS STUDENTS MODAL ── -->
<div id="classStudentsModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(6px);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#1a0029;border:1px solid rgba(139,92,246,0.25);border-radius:20px;padding:32px;width:100%;max-width:520px;max-height:80vh;overflow-y:auto;box-shadow:0 8px 32px rgba(0,0,0,0.5);animation:slideUp 0.25s ease;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid rgba(139,92,246,0.2);">
            <h3 id="classModalTitle" style="font-size:1.1rem;font-weight:700;color:#facc15;margin:0;">👥 Students</h3>
            <button onclick="closeClassModal()" style="background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#b09fd0;width:32px;height:32px;cursor:pointer;font-size:0.9rem;">✕</button>
        </div>
        <div id="classModalBody"></div>
    </div>
</div>

<!-- Embed student data as JSON for the modal -->
<script>
const classStudentsData = <?= json_encode($class_students_map); ?>;
</script>

<style>
@keyframes slideUp {
    from { transform:translateY(20px); opacity:0; }
    to   { transform:translateY(0);    opacity:1; }
}
.teacher-profile-pill {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 14px;
    background: rgba(139,92,246,0.12);
    border: 1px solid rgba(139,92,246,0.2);
    border-radius: 12px; margin-bottom: 16px;
    cursor: pointer; transition: 0.2s;
}
.teacher-profile-pill:hover { background: rgba(139,92,246,0.22); }
.teacher-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: linear-gradient(135deg, #7c3aed, #5b1fa8);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; flex-shrink: 0;
}
.teacher-info { overflow: hidden; }
.teacher-name  { font-size: 13px; font-weight: 700; color: #f0e8ff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.teacher-role  { font-size: 11px; color: #b09fd0; }

.delete-btn {
    background: linear-gradient(135deg,#dc2626,#b91c1c);
    color: white; border: none; padding: 8px 20px;
    border-radius: 10px; cursor: pointer; margin-top: 8px; transition: 0.3s;
}
.delete-btn:hover { background: linear-gradient(135deg,#b91c1c,#991b1b); }

.classes-container {
    background: linear-gradient(135deg,#3a0f70,#2c0340);
    border-radius: 15px; padding: 20px; margin-bottom: 30px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
}
.classes-container-header {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 16px; padding-bottom: 12px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.classes-container-header h2 { margin:0; color:#facc15; font-size:18px; }
.classes-count {
    background: rgba(255,255,255,0.08); color:#c4b5fd;
    font-size:13px; font-weight:bold; padding:4px 14px;
    border-radius:20px; border:1px solid rgba(167,139,250,0.25);
}
.no-classes { color:#a78bca; font-size:14px; padding:8px 0; }

.classes-container .classes-list {
    display:flex; flex-wrap:nowrap; gap:12px;
    overflow-x:auto; padding-bottom:6px;
    scrollbar-width:thin; scrollbar-color:#5b21b6 transparent;
}
.classes-container .classes-list::-webkit-scrollbar { height:5px; }
.classes-container .classes-list::-webkit-scrollbar-thumb { background:#5b21b6; border-radius:99px; }
.classes-container .class-card { flex:0 0 auto; min-width:180px; }

.view-students-btn {
    display: inline-flex; align-items: center; gap: 5px;
    margin-top: 8px; padding: 6px 13px;
    background: rgba(124,58,237,0.2);
    border: 1px solid rgba(139,92,246,0.35);
    border-radius: 8px; color: #c4b5fd;
    font-size: 12px; font-weight: 600;
    cursor: pointer; transition: 0.2s;
    width: 100%;  justify-content: center;
}
.view-students-btn:hover { background: rgba(124,58,237,0.4); color: #fff; }

/* Student list in modal */
.modal-student-row {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px;
    border-bottom: 1px solid rgba(139,92,246,0.1);
}
.modal-student-row:last-child { border-bottom: none; }
.modal-student-avatar {
    width: 32px; height: 32px; border-radius: 50%;
    background: linear-gradient(135deg,#7c3aed,#5b1fa8);
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; flex-shrink: 0;
}
.modal-student-name  { font-size: 14px; font-weight: 600; color: #f0e8ff; }
.modal-student-email { font-size: 12px; color: #b09fd0; }
.modal-empty { text-align:center; color:#7a6b90; padding:24px; font-size:14px; }
</style>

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

    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Teacher Menu</h2>

        <div class="teacher-profile-pill" onclick="openEditModal()">
            <div class="teacher-avatar">👩‍🏫</div>
            <div class="teacher-info">
                <div class="teacher-name"><?= htmlspecialchars(explode(' ', $teacherData['name'])[0]); ?></div>
                <div class="teacher-role">✏️ Edit Profile</div>
            </div>
        </div>

        <a href="create_quiz.php"><button>Create Quiz</button></a>
        <a href="view_scores.php"><button>View Scores</button></a>
        <a href="viewstudents.php"><button>View Students</button></a>
        <a href="../auth/logout.php"><button>Logout</button></a>
    </div>

    <!-- Main Content -->
    <div class="dashboard-main">
        <h1>Welcome, <?= htmlspecialchars(explode(' ', $teacherData['name'])[0]); ?> 👩‍🏫</h1>
        <p>Manage your quizzes and track student engagement.</p>

        <?php if(isset($_SESSION['msg'])): ?>
            <div style="background:rgba(74,222,128,0.1);border:1px solid rgba(74,222,128,0.3);color:#86efac;padding:12px 18px;border-radius:10px;margin-bottom:20px;font-weight:600;">
                <?= $_SESSION['msg']; ?>
            </div>
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['profile_msg'])): ?>
            <?php $pm = $_SESSION['profile_msg']; unset($_SESSION['profile_msg']); ?>
            <div style="background:<?= $pm['type']==='success' ? 'rgba(74,222,128,0.1)' : 'rgba(248,113,113,0.1)'; ?>;border:1px solid <?= $pm['type']==='success' ? 'rgba(74,222,128,0.3)' : 'rgba(248,113,113,0.3)'; ?>;color:<?= $pm['type']==='success' ? '#86efac' : '#fca5a5'; ?>;padding:12px 18px;border-radius:10px;margin-bottom:20px;font-weight:600;">
                <?= htmlspecialchars($pm['text']); ?>
            </div>
        <?php endif; ?>

        <!-- Analytics Cards -->
        <div class="analytics-cards">
            <div class="analytics-card"><h3>Total Quizzes</h3><p><?= $total_quizzes; ?></p></div>
            <div class="analytics-card"><h3>Active Quizzes</h3><p><?= $active_quizzes; ?></p></div>
            <div class="analytics-card"><h3>Total Students</h3><p><?= $total_students; ?></p></div>
            <div class="analytics-card"><h3>My Classes</h3><p><?= $total_classes; ?></p></div>
        </div>

        <!-- Classes Container -->
        <div class="classes-container">
            <div class="classes-container-header">
                <h2>🏫 My Classes</h2>
                <span class="classes-count"><?= $total_classes; ?> class(es)</span>
            </div>

            <?php if($classes && $classes->num_rows > 0): ?>
                <div class="classes-list">
                    <?php while($class = $classes->fetch_assoc()):
                        $student_count = count($class_students_map[$class['id']] ?? []);
                    ?>
                        <div class="class-card">
                            <h4><?= htmlspecialchars($class['class_name']); ?></h4>
                            <p>Code: <strong><?= $class['class_code']; ?></strong></p>
                            <p style="font-size:12px;color:#b09fd0;margin:4px 0 0;">👨‍🎓 <?= $student_count; ?> student<?= $student_count !== 1 ? 's' : ''; ?></p>
                            <button class="view-students-btn"
                                onclick="openClassModal(<?= $class['id']; ?>, '<?= htmlspecialchars($class['class_name'], ENT_QUOTES); ?>')">
                                👥 View Students
                            </button>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="no-classes">You have not created any classes yet.</p>
            <?php endif; ?>
        </div>

        <!-- Chart -->
        <h2>📊 Quiz Analytics</h2>
        <div class="chart-container">
            <canvas id="quizChart"></canvas>
        </div>

        <!-- Quiz cards -->
        <h2>Your Quizzes 📝</h2>

        <?php if($quizzes && $quizzes->num_rows > 0): ?>
            <?php while($quiz = $quizzes->fetch_assoc()): ?>
                <div class="quiz-card">
                    <h3><?= htmlspecialchars($quiz['title']); ?></h3>
                    <p><?= htmlspecialchars($quiz['description']); ?></p>
                    <p>Students Taken: <strong><?= $quiz['total_students']; ?> 👨‍🎓</strong></p>
                    <p>
                        Status:
                        <?= $quiz['is_active']
                            ? '<span class="status-active">Active ✅</span>'
                            : '<span class="status-closed">Closed ❌</span>'; ?>
                    </p>
                    <?php if($quiz['is_active']): ?>
                        <a href="dashboard.php?close_quiz=<?= $quiz['id']; ?>"
                           onclick="return confirm('Close this quiz? Students will no longer be able to take it.');">
                            <button class="close-btn">Close Quiz 🔒</button>
                        </a>
                    <?php else: ?>
                        <a href="dashboard.php?delete_quiz=<?= $quiz['id']; ?>"
                           onclick="return confirm('Permanently delete this quiz and all its results?');">
                            <button class="delete-btn">Delete ❌</button>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>You haven't created any quizzes yet.</p>
        <?php endif; ?>

        <!-- Create class form -->
        <div style="margin-top:40px;background:rgba(26,0,41,0.6);border:1px solid rgba(139,92,246,0.2);border-radius:14px;padding:24px;">
            <h3 style="color:#facc15;margin:0 0 16px;">➕ Create a New Class</h3>
            <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;">
                <input type="text" name="class_name" placeholder="Class name…" required
                    style="flex:1;min-width:200px;padding:10px 14px;background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.3);border-radius:8px;color:#f0e8ff;font-size:14px;outline:none;">
                <button type="submit" name="generate_class"
                    style="padding:10px 22px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:8px;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 4px 12px rgba(124,58,237,0.3);">
                    Generate Code 🎲
                </button>
            </form>
        </div>

    </div>
</div>


<script>
const quizLabels = <?= json_encode($quiz_titles); ?>;
const quizData   = <?= json_encode($student_counts); ?>;

function showToast(msg, type='success'){
    const c = document.getElementById('toast-container');
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = `background:${type==='success'?'#34d399':'#f87171'};color:#fff;padding:12px 20px;margin-top:10px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,0.3);opacity:0;transition:opacity 0.4s,transform 0.4s;transform:translateX(20px);`;
    c.appendChild(t);
    setTimeout(()=>{ t.style.opacity='1'; t.style.transform='translateX(0)'; },100);
    setTimeout(()=>{ t.style.opacity='0'; setTimeout(()=>t.remove(),500); },3500);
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

function openClassModal(classId, className){
    document.getElementById('classModalTitle').textContent = '👥 ' + className;
    const students = classStudentsData[classId] || [];
    const body = document.getElementById('classModalBody');
    if(students.length === 0){
        body.innerHTML = '<div class="modal-empty">📭 No students enrolled yet.</div>';
    } else {
        body.innerHTML = students.map((s, i) => `
            <div class="modal-student-row">
                <div class="modal-student-avatar">👤</div>
                <div>
                    <div class="modal-student-name">${i+1}. ${s.name}</div>
                    <div class="modal-student-email">${s.email}</div>
                </div>
            </div>
        `).join('');
    }
    document.getElementById('classStudentsModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeClassModal(){
    document.getElementById('classStudentsModal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('classStudentsModal').addEventListener('click', function(e){
    if(e.target === this) closeClassModal();
});
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../assets/script.js"></script>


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