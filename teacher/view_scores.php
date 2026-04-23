<?php
// Prevent browser from caching this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
session_start();
include("../config/db.php");
include("../includes/header.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "teacher"){
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id  = intval($_SESSION['user']['id']);
$teacherData = $conn->query("SELECT * FROM users WHERE id=$teacher_id")->fetch_assoc();

// ── Handle score update ────────────────────────────────────────────────────
if(isset($_POST['update_score'])){
    $answer_id  = intval($_POST['answer_id']);
    $new_points = intval($_POST['points']);

    $check = $conn->query("
        SELECT sa.id FROM student_answers sa
        JOIN results r ON sa.result_id = r.id
        JOIN quizzes q ON r.quiz_id    = q.id
        WHERE sa.id = $answer_id AND q.teacher_id = $teacher_id
    ");

    if($check && $check->num_rows > 0){
        $conn->query("UPDATE student_answers SET points = $new_points WHERE id = $answer_id");
        $result_id  = $conn->query("SELECT result_id FROM student_answers WHERE id = $answer_id")->fetch_assoc()['result_id'];
        $totalScore = $conn->query("SELECT SUM(points) AS total FROM student_answers WHERE result_id = $result_id")->fetch_assoc()['total'];
        $conn->query("UPDATE results SET score = $totalScore WHERE id = $result_id");
        $_SESSION['score_msg'] = "✅ Score updated successfully.";
    } else {
        $_SESSION['score_err'] = "⛔ Unauthorized score update attempt.";
    }

    $redirect = "view_scores.php" . (isset($_GET['class_id']) ? "?class_id=".intval($_GET['class_id']) : "");
    header("Location: $redirect");
    exit();
}

// ── Classes for filter ────────────────────────────────────────────────────
$classes_result = $conn->query("SELECT * FROM classes WHERE teacher_id = $teacher_id ORDER BY class_name ASC");
$classes_array  = [];
while($c = $classes_result->fetch_assoc()) $classes_array[] = $c;

// ── Class filter ──────────────────────────────────────────────────────────
$filter_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : null;
if($filter_class){
    $owns = $conn->query("SELECT id FROM classes WHERE id = $filter_class AND teacher_id = $teacher_id");
    if(!$owns || $owns->num_rows === 0) $filter_class = null;
}

// ── Scoped WHERE clauses ──────────────────────────────────────────────────
if($filter_class){
    $quiz_scope = "q.teacher_id = $teacher_id AND q.class_id = $filter_class";
} else {
    $quiz_scope = "q.teacher_id = $teacher_id";
}

// ── Summary ───────────────────────────────────────────────────────────────
$summary = $conn->query("
    SELECT u.id AS student_id, u.name,
           COUNT(DISTINCT r.id)                                AS quizzes_taken,
           SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) AS total_correct
    FROM users u
    JOIN results r          ON r.student_id = u.id
    JOIN quizzes q          ON r.quiz_id    = q.id
    JOIN student_answers sa ON sa.result_id = r.id
    WHERE $quiz_scope
    GROUP BY u.id
    ORDER BY total_correct DESC
    LIMIT 10
");

// ── Detailed results ──────────────────────────────────────────────────────
$results = $conn->query("
    SELECT r.id AS result_id, u.name, q.title, r.score, r.completed_at, q.id AS quiz_id
    FROM results r
    JOIN users u   ON r.student_id = u.id
    JOIN quizzes q ON r.quiz_id    = q.id
    WHERE $quiz_scope
    ORDER BY r.completed_at DESC
");
?>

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

    <!-- ── Sidebar (matches dashboard.php exactly) ── -->
    <div class="sidebar">
        <h2>Teacher Menu</h2>

        <!-- Profile pill -->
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

    <!-- ── Main content ── -->
    <div class="dashboard-main">

        <!-- Flash messages -->
        <?php if(isset($_SESSION['score_msg'])): ?>
            <div class="vs-flash success"><?= $_SESSION['score_msg']; ?></div>
            <?php unset($_SESSION['score_msg']); ?>
        <?php endif; ?>
        <?php if(isset($_SESSION['score_err'])): ?>
            <div class="vs-flash error"><?= $_SESSION['score_err']; ?></div>
            <?php unset($_SESSION['score_err']); ?>
        <?php endif; ?>

        <!-- Page header -->
        <div class="vs-page-header">
            <div>
                <h1>📊 Student Scores</h1>
                <p class="vs-subtitle">Manual grading &amp; score overview</p>
            </div>
            <a href="dashboard.php"><button class="vs-back-btn">⬅ Back to Dashboard</button></a>
        </div>

        <!-- Class filter -->
        <?php if(count($classes_array) > 0): ?>
        <form method="GET" class="vs-filter-form">
            <label>🏫 Filter by Class</label>
            <select name="class_id" onchange="this.form.submit()">
                <option value="">All My Classes</option>
                <?php foreach($classes_array as $c): ?>
                    <option value="<?= $c['id']; ?>" <?= ($filter_class == $c['id']) ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($c['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if($filter_class): ?>
                <a href="view_scores.php" class="vs-clear-filter">✕ Clear filter</a>
            <?php endif; ?>
        </form>
        <?php endif; ?>

        <!-- Summary Table -->
        <div class="vs-section">
            <h2 class="vs-section-title">🏆 Top 10 Students</h2>
            <div class="vs-table-wrap">
                <table class="vs-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student</th>
                            <th>Quizzes Taken</th>
                            <th>Total Correct</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rank   = 1;
                        $medals = ['🥇','🥈','🥉'];
                        while($s = $summary->fetch_assoc()):
                            $medal = $medals[$rank-1] ?? $rank;
                        ?>
                        <tr class="<?= $rank <= 3 ? 'top-'.$rank : ''; ?>">
                            <td class="rank-cell"><?= $medal; ?></td>
                            <td><?= htmlspecialchars($s['name']); ?></td>
                            <td><?= $s['quizzes_taken']; ?></td>
                            <td><span class="score-pill"><?= $s['total_correct']; ?> pts</span></td>
                        </tr>
                        <?php $rank++; endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Detailed Results -->
        <div class="vs-section">
            <div class="vs-section-header">
                <h2 class="vs-section-title">📋 Detailed Results</h2>
                <input type="text" id="searchStudent" placeholder="🔍 Search by student name…" class="vs-search">
            </div>

            <div id="resultsContainer">
            <?php
            $has_results = false;
            while($row = $results->fetch_assoc()):
                $has_results = true;
                $total_q     = $conn->query("SELECT COUNT(*) AS cnt FROM questions WHERE quiz_id = ".$row['quiz_id'])->fetch_assoc()['cnt'];
                $correct_pts = intval($row['score']);
                $correct_q   = $total_q > 0 ? intval(round($correct_pts / 10)) : 0;
                $pct         = $total_q > 0 ? round(($correct_q / $total_q) * 100) : 0;
                $pass        = $pct >= 60;
            ?>
                <div class="vs-result-card student-result" data-student="<?= strtolower(htmlspecialchars($row['name'])); ?>">

                    <div class="vs-result-header" onclick="toggleAnswers(this)">
                        <div class="vs-result-meta">
                            <span class="vs-student-name">👤 <?= htmlspecialchars($row['name']); ?></span>
                            <span class="vs-quiz-tag"><?= htmlspecialchars($row['title']); ?></span>
                        </div>
                        <div class="vs-result-stats">
                            <span class="vs-score-badge <?= $pass ? 'pass' : 'fail'; ?>">
                                <?= $pass ? '✅' : '❌'; ?>
                                <?= $correct_q; ?>/<?= $total_q; ?> &nbsp;·&nbsp; <?= $pct; ?>%
                            </span>
                            <span class="vs-date"><?= date('M j, Y', strtotime($row['completed_at'])); ?></span>
                            <button class="vs-toggle-btn">Show Answers ▼</button>
                        </div>
                    </div>

                    <div class="vs-answers-wrap" style="display:none;">
                        <?php
                        $answers = $conn->query("
                            SELECT sa.*, q.question_text, q.question_type
                            FROM student_answers sa
                            JOIN questions q ON sa.question_id = q.id
                            WHERE sa.result_id = ".$row['result_id']."
                            ORDER BY q.id ASC
                        ");
                        $q_num = 1;
                        while($ans = $answers->fetch_assoc()):
                            $is_essay = $ans['question_type'] === 'essay';
                        ?>
                        <div class="vs-answer-card <?= $is_essay ? 'essay' : ''; ?>">
                            <div class="vs-answer-top">
                                <span class="vs-q-num">Q<?= $q_num; ?></span>
                                <p class="vs-q-text"><?= htmlspecialchars($ans['question_text']); ?></p>
                            </div>
                            <div class="vs-answer-body">
                                <div class="vs-answer-row">
                                    <span class="vs-label">Answer</span>
                                    <span class="vs-value"><?= htmlspecialchars($ans['answer_text']); ?></span>
                                </div>
                                <div class="vs-answer-row">
                                    <span class="vs-label">Points</span>
                                    <span class="vs-value pts-value"><?= $ans['points']; ?> pts</span>
                                </div>
                                <?php if($is_essay): ?>
                                    <p class="vs-essay-note">✍ Essay — manual grading required</p>
                                <?php endif; ?>
                            </div>
                            <form method="POST" class="vs-update-form"
                                  action="view_scores.php<?= $filter_class ? '?class_id='.$filter_class : ''; ?>">
                                <input type="hidden" name="answer_id" value="<?= $ans['id']; ?>">
                                <input type="number" name="points" min="0" max="100"
                                       placeholder="New points" value="<?= $ans['points']; ?>" required>
                                <button type="submit" name="update_score">💾 Update</button>
                            </form>
                        </div>
                        <?php $q_num++; endwhile; ?>
                    </div>

                </div>
            <?php endwhile; ?>

            <?php if(!$has_results): ?>
                <div class="vs-empty">📭 No results found<?= $filter_class ? ' for this class' : ''; ?>.</div>
            <?php endif; ?>
            </div>
        </div>

    </div><!-- .dashboard-main -->
</div><!-- .dashboard-container -->

<!-- ── EDIT PROFILE MODAL (same as dashboard.php) ── -->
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

/* Teacher profile pill — same as dashboard.php */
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
    width:36px; height:36px; border-radius:50%;
    background: linear-gradient(135deg,#7c3aed,#5b1fa8);
    display:flex; align-items:center; justify-content:center;
    font-size:16px; flex-shrink:0;
}
.teacher-info { overflow:hidden; }
.teacher-name { font-size:13px; font-weight:700; color:#f0e8ff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.teacher-role { font-size:11px; color:#b09fd0; }

/* ── Scores page styles ── */
.vs-flash { padding:12px 18px; border-radius:10px; margin-bottom:20px; font-weight:600; font-size:14px; }
.vs-flash.success { background:rgba(74,222,128,0.15); border:1px solid rgba(74,222,128,0.35); color:#86efac; }
.vs-flash.error   { background:rgba(248,113,113,0.15); border:1px solid rgba(248,113,113,0.35); color:#fca5a5; }

.vs-page-header { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px; margin-bottom:28px; }
.vs-page-header h1 { font-size:22px; font-weight:800; color:#facc15; margin:0 0 4px; }
.vs-subtitle { font-size:13px; color:#b09fd0; margin:0; }

.vs-back-btn { padding:9px 20px; background:rgba(255,255,255,0.07); border:1px solid rgba(139,92,246,0.3); border-radius:10px; color:#d1c4fc; font-size:13px; cursor:pointer; transition:0.2s; white-space:nowrap; }
.vs-back-btn:hover { background:rgba(139,92,246,0.2); color:#fff; }

.vs-filter-form { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:28px; background:rgba(26,0,41,0.6); border:1px solid rgba(139,92,246,0.2); border-radius:12px; padding:14px 18px; }
.vs-filter-form label { font-size:13px; font-weight:600; color:#b09fd0; }
.vs-filter-form select { padding:8px 14px; background:rgba(255,255,255,0.06); border:1px solid rgba(139,92,246,0.3); border-radius:8px; color:#f0e8ff; font-size:13px; cursor:pointer; outline:none; }
.vs-clear-filter { font-size:12px; color:#f87171; text-decoration:none; padding:4px 10px; border:1px solid rgba(248,113,113,0.3); border-radius:20px; transition:0.2s; }
.vs-clear-filter:hover { background:rgba(248,113,113,0.1); }

.vs-section { margin-bottom:36px; }
.vs-section-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px; }
.vs-section-title { font-size:16px; font-weight:700; color:#facc15; margin:0 0 14px; }
.vs-section-header .vs-section-title { margin:0; }

.vs-search { padding:9px 14px; background:rgba(255,255,255,0.06); border:1px solid rgba(139,92,246,0.25); border-radius:10px; color:#f0e8ff; font-size:13px; outline:none; width:240px; transition:border-color 0.2s; }
.vs-search:focus { border-color:rgba(139,92,246,0.6); }
.vs-search::placeholder { color:#7a6b90; }

.vs-table-wrap { overflow-x:auto; }
.vs-table { width:100%; border-collapse:collapse; font-size:14px; }
.vs-table th { background:rgba(124,58,237,0.3); color:#e9d5ff; padding:11px 14px; text-align:left; font-weight:700; font-size:12px; letter-spacing:0.5px; text-transform:uppercase; border-bottom:1px solid rgba(139,92,246,0.3); }
.vs-table td { padding:11px 14px; border-bottom:1px solid rgba(139,92,246,0.1); color:#d1c4fc; }
.vs-table tr:hover td { background:rgba(139,92,246,0.07); }
.vs-table tr.top-1 td { background:rgba(250,204,21,0.07); }
.vs-table tr.top-2 td { background:rgba(148,163,184,0.06); }
.vs-table tr.top-3 td { background:rgba(180,107,54,0.06); }
.rank-cell { font-size:18px; text-align:center !important; }
.score-pill { display:inline-block; padding:3px 10px; background:rgba(124,58,237,0.25); border:1px solid rgba(139,92,246,0.3); border-radius:20px; font-size:12px; font-weight:700; color:#c4b5fd; }

.vs-result-card { background:linear-gradient(135deg,#1e0038,#2c0340); border:1px solid rgba(139,92,246,0.2); border-radius:14px; margin-bottom:14px; overflow:hidden; transition:border-color 0.2s; }
.vs-result-card:hover { border-color:rgba(139,92,246,0.4); }
.vs-result-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:16px 20px; cursor:pointer; user-select:none; }
.vs-result-header:hover { background:rgba(139,92,246,0.06); }
.vs-result-meta { display:flex; flex-direction:column; gap:4px; }
.vs-student-name { font-size:15px; font-weight:700; color:#f0e8ff; }
.vs-quiz-tag { font-size:12px; color:#b09fd0; background:rgba(139,92,246,0.15); border:1px solid rgba(139,92,246,0.2); border-radius:20px; padding:2px 10px; width:fit-content; }
.vs-result-stats { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.vs-score-badge { display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:700; padding:4px 11px; border-radius:20px; }
.vs-score-badge.pass { background:rgba(74,222,128,0.1); border:1px solid rgba(74,222,128,0.3); color:#86efac; }
.vs-score-badge.fail { background:rgba(248,113,113,0.1); border:1px solid rgba(248,113,113,0.3); color:#fca5a5; }
.vs-date { font-size:12px; color:#7a6b90; }
.vs-toggle-btn { padding:6px 13px; background:rgba(99,102,241,0.2); border:1px solid rgba(99,102,241,0.35); border-radius:8px; color:#a5b4fc; font-size:12px; font-weight:600; cursor:pointer; transition:0.2s; white-space:nowrap; }
.vs-toggle-btn:hover { background:rgba(99,102,241,0.35); color:#fff; }

.vs-answers-wrap { border-top:1px solid rgba(139,92,246,0.15); padding:16px 20px; display:flex; flex-direction:column; gap:12px; }
.vs-answer-card { background:rgba(255,255,255,0.04); border:1px solid rgba(139,92,246,0.15); border-radius:10px; padding:14px 16px; }
.vs-answer-card.essay { border-color:rgba(251,191,36,0.25); background:rgba(251,191,36,0.04); }
.vs-answer-top { display:flex; gap:10px; align-items:flex-start; margin-bottom:10px; }
.vs-q-num { flex-shrink:0; font-size:11px; font-weight:700; padding:2px 8px; background:rgba(124,58,237,0.3); border-radius:6px; color:#c4b5fd; margin-top:2px; }
.vs-q-text { font-size:13px; color:#e9d5ff; margin:0; line-height:1.5; }
.vs-answer-body { display:flex; flex-direction:column; gap:6px; margin-bottom:12px; }
.vs-answer-row { display:flex; gap:10px; align-items:baseline; }
.vs-label { flex-shrink:0; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#7a6b90; width:56px; }
.vs-value { font-size:13px; color:#d1c4fc; }
.pts-value { font-weight:700; color:#facc15; }
.vs-essay-note { font-size:12px; color:#fbbf24; margin:0 0 10px; font-style:italic; }

.vs-update-form { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
.vs-update-form input[type="number"] { width:120px; padding:7px 12px; background:rgba(255,255,255,0.06); border:1px solid rgba(139,92,246,0.3); border-radius:8px; color:#f0e8ff; font-size:13px; outline:none; transition:border-color 0.2s; }
.vs-update-form input[type="number"]:focus { border-color:rgba(139,92,246,0.7); }
.vs-update-form button { padding:7px 16px; background:linear-gradient(135deg,#16a34a,#0f8735); border:none; border-radius:8px; color:#fff; font-size:13px; font-weight:600; cursor:pointer; transition:0.2s; box-shadow:0 3px 8px rgba(22,163,74,0.25); }
.vs-update-form button:hover { background:linear-gradient(135deg,#15803d,#0c6b2a); transform:translateY(-1px); }

.vs-empty { text-align:center; padding:40px; color:#7a6b90; font-size:15px; background:rgba(26,0,41,0.5); border:1px solid rgba(139,92,246,0.15); border-radius:14px; }
</style>

<script>
function toggleAnswers(headerEl){
    const wrap = headerEl.nextElementSibling;
    const btn  = headerEl.querySelector('.vs-toggle-btn');
    const open = wrap.style.display !== 'none';
    wrap.style.display = open ? 'none' : 'block';
    btn.textContent    = open ? 'Show Answers ▼' : 'Hide Answers ▲';
}

document.getElementById('searchStudent').addEventListener('input', function(){
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.student-result').forEach(card => {
        card.style.display = card.dataset.student.includes(q) ? 'block' : 'none';
    });
});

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