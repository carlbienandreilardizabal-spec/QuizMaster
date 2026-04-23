<?php
// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

session_start();
include("../config/db.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "student"){
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user']['id'];
$userData = $conn->query("SELECT * FROM users WHERE id=$student_id")->fetch_assoc();

// AUTO-ASSIGN BADGES BASED ON XP
$xp = $userData['total_points'] ?? 0;
$availableBadges = $conn->query("SELECT * FROM badges WHERE required_xp <= $xp ORDER BY required_xp ASC");
while($badge = $availableBadges->fetch_assoc()) {
    $badge_id = $badge['id'];
    $hasBadge = $conn->query("SELECT id FROM user_badges WHERE user_id = $student_id AND badge_id = $badge_id");
    if($hasBadge->num_rows == 0) {
        $conn->query("INSERT INTO user_badges (user_id, badge_id) VALUES ($student_id, $badge_id)");
    }
}

// Fetch classes + quizzes with score info via LEFT JOIN
$classQuery = $conn->query("
    SELECT c.id AS class_id, c.class_name, c.class_code
    FROM classes c
    JOIN class_students cs ON c.id = cs.class_id
    WHERE cs.student_id = $student_id
    ORDER BY c.id DESC
");

$classes = [];
while($class = $classQuery->fetch_assoc()) {
    $cid = $class['class_id'];
    $quizResult = $conn->query("
        SELECT q.*,
               r.id    AS result_id,
               r.score AS my_score,
               (SELECT COUNT(*) FROM questions qq WHERE qq.quiz_id = q.id) AS total_questions
        FROM quizzes q
        LEFT JOIN results r ON r.quiz_id = q.id AND r.student_id = $student_id
        WHERE q.class_id = $cid AND q.is_active = 1
        ORDER BY q.id DESC
    ");
    $class['quizzes'] = [];
    while($quiz = $quizResult->fetch_assoc()) {
        $class['quizzes'][] = $quiz;
    }
    $classes[] = $class;
}

// Fetch unlocked badges
$badgeQuery = $conn->query("
    SELECT b.badge_name, b.required_xp FROM user_badges ub
    JOIN badges b ON ub.badge_id = b.id
    WHERE ub.user_id = $student_id ORDER BY b.required_xp ASC
");
$badges = [];
while($row = $badgeQuery->fetch_assoc()) $badges[] = $row;

include("../includes/header.php");
?>

<script>
// Force reload if restored from bfcache (back button after logout)
window.addEventListener('pageshow', function(e){
    if(e.persisted){ window.location.reload(); }
});
</script>

<div id="toast-container" style="position:fixed;top:20px;right:20px;z-index:9999;"></div>

<!-- EDIT PROFILE MODAL -->
<div id="editProfileModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(6px);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#1a0029;border:1px solid rgba(139,92,246,0.25);border-radius:20px;padding:32px;width:100%;max-width:460px;box-shadow:0 8px 32px rgba(0,0,0,0.5);animation:slideUp 0.25s ease;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;padding-bottom:16px;border-bottom:1px solid rgba(139,92,246,0.2);">
            <h3 style="font-size:1.1rem;font-weight:700;color:#facc15;margin:0;">✏️ Edit Profile</h3>
            <button onclick="closeEditModal()" style="background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#b09fd0;width:32px;height:32px;cursor:pointer;font-size:0.9rem;">✕</button>
        </div>
        <form method="POST" action="edit_profile.php">
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">Full Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($userData['name']); ?>" required placeholder="Your full name"
                    style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-family:'Segoe UI',sans-serif;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($userData['email']); ?>" required placeholder="your@email.com"
                    style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-family:'Segoe UI',sans-serif;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:24px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">
                    New Password <span style="color:#7a6b90;font-weight:400;text-transform:none;">(leave blank to keep current)</span>
                </label>
                <div style="position:relative;">
                    <input type="password" name="new_password" id="modalPassword" placeholder="New password"
                        style="width:100%;padding:11px 46px 11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-family:'Segoe UI',sans-serif;font-size:0.9rem;outline:none;box-sizing:border-box;">
                    <button type="button" onclick="toggleModalPassword()" style="position:absolute;right:13px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#7a6b90;display:flex;align-items:center;padding:0;">
                        <svg id="modal-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg id="modal-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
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
.class-section {
    margin-bottom: 20px;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
}
.class-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, #3a0f70, #2c0340);
    border: 1px solid rgba(139,92,246,0.3);
    border-radius: 14px 14px 0 0;
    padding: 14px 20px;
    cursor: pointer;
    user-select: none;
    transition: background 0.2s;
}
.class-header:hover { background: linear-gradient(135deg, #471580, #360f52); }
.class-header-left { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.class-icon { font-size: 20px; }
.class-name { font-size: 16px; font-weight: 700; color: #facc15; }
.class-code {
    font-size: 11px; color: #b09fd0;
    background: rgba(139,92,246,0.15);
    border: 1px solid rgba(139,92,246,0.25);
    border-radius: 20px; padding: 2px 10px; letter-spacing: 1px;
}
.class-header-right { display:flex; align-items:center; gap:10px; flex-shrink:0; }
.class-quiz-count { font-size: 12px; color: #b09fd0; }
.toggle-arrow {
    font-size: 11px; color: #9f7aea;
    display: inline-block;
    transition: transform 0.3s ease;
}
.toggle-arrow.open { transform: rotate(180deg); }
.class-body {
    background: rgba(26,0,41,0.65);
    border: 1px solid rgba(139,92,246,0.2);
    border-top: none;
    border-radius: 0 0 14px 14px;
    padding: 16px;
    overflow: hidden;
    transition: max-height 0.35s ease, padding 0.3s ease, opacity 0.3s ease;
    opacity: 1;
}
.class-body.collapsed {
    max-height: 0 !important;
    padding-top: 0; padding-bottom: 0;
    opacity: 0; border-color: transparent;
}
.quiz-list { margin-bottom: 0; }
.quiz-card {
    position: relative;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
}
.quiz-card:hover:not(.done) {
    transform: translateY(-4px);
    box-shadow: 0 10px 26px rgba(0,0,0,0.4);
    border-color: rgba(139,92,246,0.45);
}
.quiz-card.done {
    opacity: 0.8; cursor: default; pointer-events: none;
}
.quiz-card.done button {
    background: rgba(75,0,130,0.4) !important;
    color: #9f7aea !important;
    cursor: not-allowed !important;
    box-shadow: none !important;
    transform: none !important;
}
.score-badge {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: 12px; font-weight: 700;
    padding: 4px 11px; border-radius: 20px; margin-bottom: 10px;
}
.score-badge.pass { background:rgba(74,222,128,0.1); border:1px solid rgba(74,222,128,0.3); color:#86efac; }
.score-badge.fail { background:rgba(248,113,113,0.1); border:1px solid rgba(248,113,113,0.3); color:#fca5a5; }
.no-quizzes { text-align:center; padding:24px; color:#7a6b90; font-size:14px; }
</style>

<div class="student-dashboard">

    <div class="sidebar">

        <div class="profile" onclick="toggleProfile()">
            <div class="profile-icon">👤</div>
            <div class="profile-dropdown" id="profileDropdown">
                <p>Hi, <?= htmlspecialchars(explode(' ', $userData['name'])[0]); ?> 👋</p>
                <p style="font-size:12px;color:#b09fd0;margin-bottom:12px;font-weight:400;"><?= htmlspecialchars($userData['email']); ?></p>
                <button style="width:100%;margin-bottom:8px;" onclick="event.stopPropagation(); openEditModal()">✏️ Edit Profile</button>
                <button id="togglePrivacyBtn" style="width:100%;margin-bottom:8px;" onclick="event.stopPropagation()">
                    <?= ($userData['hide_name'] == 1) ? "👁 Show My Name" : "🙈 Hide My Name"; ?>
                </button>
                <button style="width:100%;margin-bottom:8px;" onclick="event.stopPropagation(); location.href='leaderboard.php'">🏆 Leaderboard</button>
                <button style="width:100%;background:#dc2626;" onclick="event.stopPropagation(); location.href='../auth/logout.php'">🚪 Logout</button>
            </div>
        </div>

        <div class="xp">
            <p>🏆 XP</p>
            <div class="xp-bar">
                <div class="xp-fill" id="xpFill" style="width:0%"></div>
            </div>
            <p><?= $xp ?> / 600</p>
        </div>

        <div class="badges">
            <h4>Badges 🏅</h4>
            <?php if(count($badges) > 0): ?>
                <div class="badge-container">
                    <?php foreach($badges as $b): ?>
                        <div class="badge unlocked">
                            <span class="badge-icon">🏆</span>
                            <span class="badge-name"><?= htmlspecialchars($b['badge_name']); ?></span>
                            <span class="badge-xp"><?= $b['required_xp']; ?> XP</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No badges yet! Start earning XP 🏃‍♂️💨</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="main-content">

        <div class="join-class">
            <button id="joinClassBtn">➕ Join a Class</button>
            <div id="joinClassForm" style="display:none;margin-top:10px;">
                <form method="POST" action="join_class.php">
                    <input type="text" name="class_code" placeholder="Enter Class Code" required>
                    <button type="submit">Join ✅</button>
                </form>
            </div>
        </div>

        <h2>My Classes &amp; Quizzes</h2>

        <?php if(count($classes) > 0): ?>
            <?php foreach($classes as $class): ?>
                <div class="class-section">
                    <div class="class-header" onclick="toggleClass('cbody-<?= $class['class_id']; ?>', this)">
                        <div class="class-header-left">
                            <span class="class-name"><?= htmlspecialchars($class['class_name']); ?></span>
                            <span class="class-code"><?= htmlspecialchars($class['class_code']); ?></span>
                        </div>
                        <div class="class-header-right">
                            <span class="class-quiz-count"><?= count($class['quizzes']); ?> quiz<?= count($class['quizzes']) !== 1 ? 'zes' : ''; ?></span>
                            <span class="toggle-arrow open">▼</span>
                        </div>
                    </div>
                    <div class="class-body" id="cbody-<?= $class['class_id']; ?>">
                        <?php if(count($class['quizzes']) > 0): ?>
                            <div class="quiz-list">
                                <?php foreach($class['quizzes'] as $quiz):
                                    $taken     = !is_null($quiz['result_id']);
                                    $raw_score = intval($quiz['my_score'] ?? 0);
                                    $total     = intval($quiz['total_questions'] ?? 0);
                                    $correct   = $total > 0 ? intval(round($raw_score / 10)) : 0;
                                    $pct       = $total > 0 ? round(($correct / $total) * 100) : 0;
                                    $pass      = $pct >= 60;
                                ?>
                                    <div class="quiz-card <?= $taken ? 'done' : ''; ?>"
                                         <?= !$taken ? "onclick=\"location.href='take_quiz.php?id={$quiz['id']}'\"" : ''; ?>>
                                        <?php if($taken): ?>
                                            <div class="score-badge <?= $pass ? 'pass' : 'fail'; ?>">
                                                <?= $pass ? '✅' : '❌'; ?>
                                                Score: <?= $correct; ?>/<?= $total; ?> &nbsp;·&nbsp; <?= $pct; ?>%
                                            </div>
                                        <?php endif; ?>
                                        <h3><?= htmlspecialchars($quiz['title']); ?></h3>
                                        <p><?= htmlspecialchars($quiz['description']); ?></p>
                                        <button><?= $taken ? '✔ Completed' : 'Start Quiz 🚀'; ?></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="no-quizzes">📭 No active quizzes in this class yet.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="quiz-card" style="pointer-events:none;cursor:default;">
                <p>📭 You haven't joined any classes yet. Use the button above to join one!</p>
            </div>
        <?php endif; ?>

        <button class="leaderboard-btn" onclick="location.href='leaderboard.php'">🏆 Leaderboard</button>
    </div>
</div>

<link rel="stylesheet" href="../assets/student.css">

<script>
function showToast(msg, type='info'){
    const c = document.getElementById('toast-container');
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = `background:${type==='success'?'#34d399':'#f87171'};color:#fff;padding:12px 20px;margin-top:10px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,0.3);opacity:0;transition:opacity 0.4s,transform 0.4s;transform:translateX(20px);`;
    c.appendChild(t);
    setTimeout(()=>{ t.style.opacity='1'; t.style.transform='translateX(0)'; },100);
    setTimeout(()=>{ t.style.opacity='0'; setTimeout(()=>t.remove(),500); },3000);
}
<?php if(isset($_SESSION['quiz_error'])): ?>
window.addEventListener('load',()=>showToast("<?= addslashes($_SESSION['quiz_error']); ?>","error"));
<?php unset($_SESSION['quiz_error']); ?>
<?php endif; ?>
<?php if(isset($_SESSION['profile_msg'])): ?>
window.addEventListener('load',()=>showToast("<?= addslashes($_SESSION['profile_msg']); ?>","success"));
<?php unset($_SESSION['profile_msg']); ?>
<?php endif; ?>

document.getElementById('joinClassBtn').addEventListener('click', function(){
    const f = document.getElementById('joinClassForm');
    f.style.display = f.style.display === 'block' ? 'none' : 'block';
});

function toggleProfile(){
    const d = document.getElementById('profileDropdown');
    d.style.display = d.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', function(e){
    const profile  = document.querySelector('.profile');
    const dropdown = document.getElementById('profileDropdown');
    if(dropdown && profile && !profile.contains(e.target)) dropdown.style.display = 'none';
});

const privacyBtn = document.getElementById('togglePrivacyBtn');
if(privacyBtn){
    privacyBtn.addEventListener('click', () => {
        fetch('toggle_privacy.php').then(() => location.reload()).catch(console.error);
    });
}

window.addEventListener('load', () => {
    const fill = document.getElementById('xpFill');
    fill.style.transition = 'width 1.5s ease-in-out';
    fill.style.width = '<?= min(100, ($xp/600)*100) ?>%';
});

function toggleClass(bodyId, headerEl){
    const body  = document.getElementById(bodyId);
    const arrow = headerEl.querySelector('.toggle-arrow');
    if(body.classList.contains('collapsed')){
        body.style.maxHeight = body.scrollHeight + 'px';
        body.classList.remove('collapsed');
        arrow.classList.add('open');
        setTimeout(() => { body.style.maxHeight = 'none'; }, 360);
    } else {
        body.style.maxHeight = body.scrollHeight + 'px';
        requestAnimationFrame(() => requestAnimationFrame(() => {
            body.classList.add('collapsed');
            arrow.classList.remove('open');
        }));
    }
}

function openEditModal(){
    document.getElementById('editProfileModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    document.getElementById('profileDropdown').style.display = 'none';
}
function closeEditModal(){
    document.getElementById('editProfileModal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('editProfileModal').addEventListener('click', function(e){
    if(e.target === this) closeEditModal();
});
function toggleModalPassword(){
    const input = document.getElementById('modalPassword');
    const show  = document.getElementById('modal-eye-show');
    const hide  = document.getElementById('modal-eye-hide');
    if(input.type==='password'){ input.type='text'; show.style.display='none'; hide.style.display='block'; }
    else { input.type='password'; show.style.display='block'; hide.style.display='none'; }
}
</script>

<?php include("../includes/footer.php"); ?>