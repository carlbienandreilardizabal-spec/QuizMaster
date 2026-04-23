<?php
session_start();
include("../config/db.php");
include("../includes/header.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "student"){
    header("Location: ../auth/login.php");
    exit();
}

$quiz_id = intval($_GET['id'] ?? 0);
if(!$quiz_id){
    header("Location: home.php"); exit();
}

$student_id = intval($_SESSION['user']['id']);
$userData   = $conn->query("SELECT * FROM users WHERE id=$student_id")->fetch_assoc();
$quizData   = $conn->query("SELECT * FROM quizzes WHERE id=$quiz_id AND is_active=1")->fetch_assoc();

if(!$quizData){
    $_SESSION['quiz_error'] = "🚫 Quiz not found or no longer active.";
    header("Location: home.php"); exit();
}

$attempts = $conn->query("SELECT COUNT(*) as total FROM results WHERE quiz_id=$quiz_id AND student_id=$student_id")->fetch_assoc()['total'];
if($attempts >= 1){
    $_SESSION['quiz_error'] = "🚫 You have already attempted this quiz.";
    header("Location: home.php"); exit();
}

$time_limit = intval($quizData['time_limit'] ?? 0);

/* ── Fetch questions ── */
$questions_result = $conn->query("SELECT * FROM questions WHERE quiz_id=$quiz_id ORDER BY id ASC");
$questions = [];
while($q = $questions_result->fetch_assoc()){
    if($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false'){
        $choices_result = $conn->query("SELECT * FROM choices WHERE question_id=".$q['id']);
        $q['choices'] = [];
        while($c = $choices_result->fetch_assoc()) $q['choices'][] = $c;
    }
    $questions[] = $q;
}
$total_questions = count($questions);

/* ── Handle submission ── */
if(isset($_POST['submit_quiz'])){
    $conn->query("INSERT INTO results (quiz_id,student_id,score,completed_at) VALUES ($quiz_id,$student_id,0,NOW())");
    $result_id  = $conn->insert_id;
    $total_score = 0;

    foreach($questions as $q){
        $question_id    = $q['id'];
        $student_answer = $_POST['question_'.$question_id] ?? '';
        $is_correct = 0;
        $points     = 0;
        $answer_text = $conn->real_escape_string($student_answer);

        if($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false'){
            $choice_id = intval($student_answer);
            $check = $conn->query("SELECT id FROM choices WHERE id=$choice_id AND question_id=$question_id AND is_correct=1");
            if($check && $check->num_rows > 0){ $is_correct = 1; $points = 10; }
        }

        $stmt = $conn->prepare("INSERT INTO student_answers (result_id,question_id,answer_text,is_correct,points) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iisii", $result_id, $question_id, $answer_text, $is_correct, $points);
        $stmt->execute();
        $total_score += $points;
    }

    $conn->query("UPDATE results SET score=$total_score, completed_at=NOW() WHERE id=$result_id");
    $conn->query("UPDATE users SET total_points = total_points + $total_score WHERE id=$student_id");

    $_SESSION['quiz_done'] = [
        'score'   => $total_score,
        'total'   => $total_questions,
        'correct' => intval(round($total_score / 10)),
    ];
    header("Location: take_quiz.php?id=$quiz_id&done=1"); exit();
}

/* ── Done screen ── */
$show_done = isset($_GET['done']) && isset($_SESSION['quiz_done']);
$done_data = $show_done ? $_SESSION['quiz_done'] : null;
if($show_done) unset($_SESSION['quiz_done']);
?>

<div id="toast-container" style="position:fixed;top:20px;right:20px;z-index:9999;"></div>

<link rel="stylesheet" href="../assets/student.css">
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js"></script>

<?php if($show_done && $done_data): ?>
<!-- ── RESULTS SCREEN ── -->
<div class="tq-done-wrap">
    <div class="tq-done-card">
        <div class="tq-done-emoji"><?= ($done_data['correct'] / max($done_data['total'],1)) >= 0.6 ? '🎉' : '📚'; ?></div>
        <h1 class="tq-done-title"><?= ($done_data['correct'] / max($done_data['total'],1)) >= 0.6 ? 'Great Job!' : 'Keep Practicing!'; ?></h1>
        <p class="tq-done-subtitle"><?= htmlspecialchars($quizData['title']); ?> — Completed</p>

        <div class="tq-score-ring">
            <svg viewBox="0 0 120 120" width="140" height="140">
                <circle cx="60" cy="60" r="50" fill="none" stroke="rgba(139,92,246,0.15)" stroke-width="10"/>
                <circle cx="60" cy="60" r="50" fill="none"
                    stroke="<?= ($done_data['correct'] / max($done_data['total'],1)) >= 0.6 ? '#34d399' : '#f87171'; ?>"
                    stroke-width="10" stroke-linecap="round"
                    stroke-dasharray="<?= round(314 * ($done_data['correct'] / max($done_data['total'],1))); ?> 314"
                    stroke-dashoffset="0" transform="rotate(-90 60 60)"/>
                <text x="60" y="55" text-anchor="middle" fill="#f0e8ff" font-size="22" font-weight="700"><?= $done_data['correct']; ?>/<?= $done_data['total']; ?></text>
                <text x="60" y="72" text-anchor="middle" fill="#b09fd0" font-size="11"><?= round(($done_data['correct']/max($done_data['total'],1))*100); ?>%</text>
            </svg>
        </div>

        <div class="tq-done-stats">
            <div class="tq-done-stat">
                <span class="tq-done-stat-val">+<?= $done_data['score']; ?></span>
                <span class="tq-done-stat-label">XP Earned</span>
            </div>
            <div class="tq-done-stat">
                <span class="tq-done-stat-val"><?= $done_data['correct']; ?></span>
                <span class="tq-done-stat-label">Correct</span>
            </div>
            <div class="tq-done-stat">
                <span class="tq-done-stat-val"><?= $done_data['total'] - $done_data['correct']; ?></span>
                <span class="tq-done-stat-label">Wrong</span>
            </div>
        </div>

        <div class="tq-done-actions">
            <a href="leaderboard.php"><button class="tq-btn-primary">🏆 Leaderboard</button></a>
            <a href="home.php"><button class="tq-btn-ghost">🏠 Back to Home</button></a>
        </div>
    </div>
</div>
<script>
window.addEventListener('load', () => {
    <?php if(($done_data['correct'] / max($done_data['total'],1)) >= 0.6): ?>
    confetti({ particleCount: 200, spread: 100, origin: { y: 0.6 } });
    <?php endif; ?>
});
</script>

<?php else: ?>
<!-- ── QUIZ SCREEN ── -->

<!-- Low-time warning overlay -->
<div id="timeWarning" style="display:none;position:fixed;inset:0;z-index:500;pointer-events:none;">
    <div style="position:absolute;top:0;left:0;width:6px;height:100%;background:rgba(248,113,113,0.9);box-shadow:0 0 18px 4px rgba(248,113,113,0.8),0 0 40px 8px rgba(220,38,38,0.5);animation:pulse-border 0.8s infinite;"></div>
    <div style="position:absolute;top:0;right:0;width:6px;height:100%;background:rgba(248,113,113,0.9);box-shadow:0 0 18px 4px rgba(248,113,113,0.8),0 0 40px 8px rgba(220,38,38,0.5);animation:pulse-border 0.8s infinite;"></div>
</div>

<div class="tq-wrap">

    <!-- Header bar -->
    <div class="tq-header">
        <div class="tq-header-left">
            <div class="tq-quiz-title"><?= htmlspecialchars($quizData['title']); ?></div>
            <div class="tq-quiz-meta"><?= $total_questions; ?> question<?= $total_questions !== 1 ? 's' : ''; ?> &nbsp;·&nbsp; <?= htmlspecialchars($userData['name']); ?></div>
        </div>
        <?php if($time_limit > 0): ?>
        <div class="tq-timer" id="timerBox">
            <div class="tq-timer-icon">⏱</div>
            <div>
                <div class="tq-timer-val" id="timerVal">--:--</div>
                <div class="tq-timer-label">remaining</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Progress bar -->
    <div class="tq-progress-wrap">
        <div class="tq-progress-bar">
            <div class="tq-progress-fill" id="progressFill" style="width:0%"></div>
        </div>
        <span class="tq-progress-text" id="progressText">0 / <?= $total_questions; ?> answered</span>
    </div>

    <!-- Question cards -->
    <form method="POST" id="quizForm">
        <div class="tq-questions">
        <?php foreach($questions as $i => $q): ?>
            <div class="tq-q-card" id="qcard-<?= $q['id']; ?>">
                <div class="tq-q-top">
                    <span class="tq-q-num">Q<?= $i+1; ?></span>
                    <span class="tq-q-type-badge"><?= str_replace('_',' ', ucfirst($q['question_type'])); ?></span>
                </div>
                <p class="tq-q-text"><?= htmlspecialchars($q['question_text']); ?></p>

                <?php if($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false'): ?>
                    <div class="tq-choices">
                        <?php foreach($q['choices'] as $c): ?>
                        <label class="tq-choice" onclick="markAnswered(<?= $q['id']; ?>, this)">
                            <input type="radio" name="question_<?= $q['id']; ?>" value="<?= $c['id']; ?>" style="display:none;">
                            <span class="tq-choice-dot"></span>
                            <span class="tq-choice-text"><?= htmlspecialchars($c['choice_text']); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif($q['question_type'] === 'identification'): ?>
                    <input type="text" name="question_<?= $q['id']; ?>"
                           class="tq-text-input"
                           placeholder="Type your answer here…"
                           oninput="markAnswered(<?= $q['id']; ?>, null)">

                <?php elseif($q['question_type'] === 'essay'): ?>
                    <textarea name="question_<?= $q['id']; ?>"
                              class="tq-essay-input"
                              rows="5"
                              placeholder="Write your answer here…"
                              oninput="markAnswered(<?= $q['id']; ?>, null)"></textarea>
                    <p class="tq-essay-note">✍️ Essay answers are graded manually by your teacher.</p>
                <?php endif; ?>

                <div class="tq-answered-badge" id="badge-<?= $q['id']; ?>" style="display:none;">✔ Answered</div>
            </div>
        <?php endforeach; ?>
        </div>

        <!-- Submit -->
        <div class="tq-submit-wrap">
            <div class="tq-submit-status" id="submitStatus">Answer all questions before submitting.</div>
            <button type="button" class="tq-submit-btn" id="submitBtn" onclick="confirmSubmit()">
                Submit Quiz 🚀
            </button>
        </div>

    </form>
</div>

<!-- Confirm modal -->
<div id="confirmModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);backdrop-filter:blur(6px);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#1a0029;border:1px solid rgba(139,92,246,0.3);border-radius:20px;padding:32px;max-width:400px;width:100%;text-align:center;animation:slideUp 0.2s ease;">
        <div style="font-size:2.5rem;margin-bottom:12px;">🚀</div>
        <h3 style="color:#facc15;font-size:1.1rem;margin:0 0 8px;">Submit Quiz?</h3>
        <p style="color:#b09fd0;font-size:13px;margin:0 0 24px;" id="confirmMsg">Once submitted, you cannot go back.</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button onclick="document.getElementById('quizForm').submit()" name="submit_quiz"
                style="padding:11px 28px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:10px;color:#fff;font-size:14px;font-weight:700;cursor:pointer;">
                Yes, Submit ✅
            </button>
            <button onclick="document.getElementById('confirmModal').style.display='none'"
                style="padding:11px 22px;background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.2);border-radius:10px;color:#b09fd0;font-size:14px;cursor:pointer;">
                Cancel
            </button>
        </div>
    </div>
</div>

<?php endif; ?>

<style>
@keyframes slideUp  { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
@keyframes fadeIn   { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:translateY(0)} }
@keyframes pulse-border { 0%,100%{opacity:0.5} 50%{opacity:1} }
@keyframes shake { 0%,100%{transform:translateX(0)} 20%,60%{transform:translateX(-4px)} 40%,80%{transform:translateX(4px)} }
@keyframes timer-pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.06)} }

/* ── Done screen ── */
.tq-done-wrap { display:flex;align-items:center;justify-content:center;min-height:80vh;padding:20px; }
.tq-done-card { background:rgba(26,0,41,0.9);border:1px solid rgba(139,92,246,0.25);border-radius:24px;padding:40px 32px;max-width:440px;width:100%;text-align:center;animation:slideUp 0.3s ease; }
.tq-done-emoji { font-size:3.5rem;margin-bottom:12px; }
.tq-done-title { font-size:1.8rem;font-weight:800;color:#facc15;margin:0 0 4px; }
.tq-done-subtitle { font-size:13px;color:#b09fd0;margin:0 0 24px; }
.tq-score-ring { display:flex;justify-content:center;margin-bottom:24px; }
.tq-done-stats { display:flex;gap:16px;justify-content:center;margin-bottom:28px; }
.tq-done-stat { background:rgba(139,92,246,0.1);border:1px solid rgba(139,92,246,0.2);border-radius:12px;padding:12px 20px; }
.tq-done-stat-val { display:block;font-size:1.4rem;font-weight:800;color:#f0e8ff; }
.tq-done-stat-label { display:block;font-size:11px;color:#b09fd0;text-transform:uppercase;letter-spacing:0.5px; }
.tq-done-actions { display:flex;gap:10px;justify-content:center;flex-wrap:wrap; }
.tq-btn-primary { padding:11px 26px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:10px;color:#fff;font-size:14px;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(124,58,237,0.35); }
.tq-btn-ghost   { padding:11px 22px;background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.25);border-radius:10px;color:#b09fd0;font-size:14px;cursor:pointer; }

/* ── Quiz screen ── */
.tq-wrap { max-width:760px;margin:0 auto;padding:20px 20px 60px; }

.tq-header { display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;background:rgba(26,0,41,0.8);border:1px solid rgba(139,92,246,0.2);border-radius:16px;padding:18px 24px;margin-bottom:16px; }
.tq-quiz-title { font-size:18px;font-weight:800;color:#facc15;margin:0 0 3px; }
.tq-quiz-meta  { font-size:12px;color:#b09fd0; }
.tq-header-left { flex:1; }

/* Timer */
.tq-timer { display:flex;align-items:center;gap:10px;background:rgba(124,58,237,0.15);border:1px solid rgba(139,92,246,0.3);border-radius:12px;padding:10px 16px;transition:0.3s; }
.tq-timer.warning { background:rgba(234,179,8,0.15);border-color:rgba(234,179,8,0.5);animation:timer-pulse 1s infinite; }
.tq-timer.danger  { background:rgba(220,38,38,0.2);border-color:rgba(248,113,113,0.6);animation:timer-pulse 0.5s infinite; }
.tq-timer-icon { font-size:20px; }
.tq-timer-val  { font-size:22px;font-weight:800;color:#f0e8ff;line-height:1; }
.tq-timer.warning .tq-timer-val { color:#facc15; }
.tq-timer.danger  .tq-timer-val { color:#f87171; }
.tq-timer-label { font-size:10px;color:#b09fd0;text-transform:uppercase;letter-spacing:0.5px; }

/* Progress */
.tq-progress-wrap { display:flex;align-items:center;gap:12px;margin-bottom:24px; }
.tq-progress-bar  { flex:1;height:6px;background:rgba(139,92,246,0.15);border-radius:99px;overflow:hidden; }
.tq-progress-fill { height:100%;background:linear-gradient(90deg,#7c3aed,#a855f7);border-radius:99px;transition:width 0.4s ease; }
.tq-progress-text { font-size:12px;color:#b09fd0;white-space:nowrap;font-weight:600; }

/* Question cards */
.tq-questions { display:flex;flex-direction:column;gap:16px; }
.tq-q-card { background:rgba(26,0,41,0.7);border:1px solid rgba(139,92,246,0.18);border-radius:16px;padding:22px 24px;transition:border-color 0.2s;animation:fadeIn 0.2s ease;position:relative; }
.tq-q-card.answered { border-color:rgba(74,222,128,0.3);background:rgba(26,0,41,0.85); }
.tq-q-top { display:flex;align-items:center;gap:10px;margin-bottom:12px; }
.tq-q-num { background:linear-gradient(135deg,#7c3aed,#5b1fa8);color:#fff;font-size:11px;font-weight:800;padding:3px 9px;border-radius:20px;letter-spacing:0.3px; }
.tq-q-type-badge { font-size:11px;color:#b09fd0;background:rgba(139,92,246,0.12);border:1px solid rgba(139,92,246,0.2);border-radius:20px;padding:2px 9px;text-transform:capitalize; }
.tq-q-text { font-size:15px;color:#f0e8ff;margin:0 0 16px;line-height:1.6;font-weight:500; }

/* Choices */
.tq-choices { display:flex;flex-direction:column;gap:8px; }
.tq-choice { display:flex;align-items:center;gap:12px;padding:11px 16px;background:rgba(255,255,255,0.04);border:1px solid rgba(139,92,246,0.15);border-radius:10px;cursor:pointer;transition:0.2s;user-select:none; }
.tq-choice:hover { background:rgba(139,92,246,0.1);border-color:rgba(139,92,246,0.35); }
.tq-choice.selected { background:rgba(124,58,237,0.2);border-color:#7c3aed;box-shadow:0 0 0 1px rgba(124,58,237,0.3); }
.tq-choice-dot { width:18px;height:18px;border-radius:50%;border:2px solid rgba(139,92,246,0.4);flex-shrink:0;transition:0.2s; }
.tq-choice.selected .tq-choice-dot { background:#7c3aed;border-color:#7c3aed;box-shadow:0 0 6px rgba(124,58,237,0.6); }
.tq-choice-text { font-size:14px;color:#d1c4fc; }
.tq-choice.selected .tq-choice-text { color:#f0e8ff;font-weight:600; }

/* Text inputs */
.tq-text-input, .tq-essay-input {
    width:100%;padding:11px 14px;background:rgba(255,255,255,0.05);
    border:1px solid rgba(139,92,246,0.25);border-radius:10px;
    color:#f0e8ff;font-size:14px;outline:none;transition:border-color 0.2s;box-sizing:border-box;
}
.tq-text-input:focus, .tq-essay-input:focus { border-color:rgba(139,92,246,0.7); }
.tq-essay-input { resize:vertical;min-height:120px; }
.tq-essay-note { font-size:12px;color:#7a6b90;margin:8px 0 0;font-style:italic; }

/* Answered badge */
.tq-answered-badge { position:absolute;top:16px;right:16px;font-size:11px;font-weight:700;color:#34d399;background:rgba(74,222,128,0.1);border:1px solid rgba(74,222,128,0.25);border-radius:20px;padding:3px 10px; }

/* Submit area */
.tq-submit-wrap { margin-top:28px;text-align:center; }
.tq-submit-status { font-size:13px;color:#7a6b90;margin-bottom:12px; }
.tq-submit-btn { padding:14px 48px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:12px;color:#fff;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 20px rgba(124,58,237,0.4);transition:0.2s; }
.tq-submit-btn:hover { transform:translateY(-2px);box-shadow:0 8px 28px rgba(124,58,237,0.55); }
</style>

<script>
<?php if(!$show_done): ?>

// ── Progress tracking ─────────────────────────────────────────────────────
const totalQ = <?= $total_questions; ?>;
const answered = new Set();

function markAnswered(qid, labelEl){
    answered.add(qid);
    // Highlight card
    const card = document.getElementById('qcard-'+qid);
    card.classList.add('answered');
    document.getElementById('badge-'+qid).style.display = 'block';
    // Highlight chosen option
    if(labelEl){
        card.querySelectorAll('.tq-choice').forEach(l => l.classList.remove('selected'));
        labelEl.classList.add('selected');
    }
    updateProgress();
}

function updateProgress(){
    const count = answered.size;
    const pct   = Math.round((count / totalQ) * 100);
    document.getElementById('progressFill').style.width = pct + '%';
    document.getElementById('progressText').textContent = count + ' / ' + totalQ + ' answered';
    const btn    = document.getElementById('submitBtn');
    const status = document.getElementById('submitStatus');
    if(count === totalQ){
        status.textContent = '✅ All questions answered — ready to submit!';
        status.style.color = '#34d399';
        btn.style.background = 'linear-gradient(135deg,#16a34a,#0f8735)';
        btn.style.boxShadow  = '0 4px 20px rgba(22,163,74,0.45)';
    } else {
        status.textContent = (totalQ - count) + ' question(s) remaining.';
        status.style.color = '#7a6b90';
    }
}

function confirmSubmit(){
    const unanswered = totalQ - answered.size;
    const msg = document.getElementById('confirmMsg');
    if(unanswered > 0){
        msg.textContent = unanswered + ' question(s) unanswered. You can still submit — unanswered questions will score 0.';
        msg.style.color = '#f87171';
    } else {
        msg.textContent = 'Once submitted, you cannot change your answers.';
        msg.style.color = '#b09fd0';
    }
    document.getElementById('confirmModal').style.display = 'flex';
}

document.getElementById('confirmModal').addEventListener('click', function(e){
    if(e.target === this) this.style.display = 'none';
});

// Attach submit_quiz to the Yes button inside the modal
document.querySelector('#confirmModal button[onclick*="submit"]').addEventListener('click', function(){
    const form = document.getElementById('quizForm');
    const input = document.createElement('input');
    input.type = 'hidden'; input.name = 'submit_quiz'; input.value = '1';
    form.appendChild(input);
    form.submit();
});

// ── Timer ─────────────────────────────────────────────────────────────────
<?php if($time_limit > 0): ?>
let totalSeconds = <?= $time_limit * 60; ?>;
let warned30 = false, warned60 = false;

const timerBox = document.getElementById('timerBox');
const timerVal = document.getElementById('timerVal');
const warning  = document.getElementById('timeWarning');

function showToast(msg, type='info'){
    const c = document.getElementById('toast-container');
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = `background:${type==='error'?'#dc2626':type==='warn'?'#d97706':'#7c3aed'};color:#fff;padding:13px 20px;margin-top:10px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,0.4);opacity:0;transition:opacity 0.4s,transform 0.4s;transform:translateX(20px);font-weight:600;font-size:14px;max-width:300px;`;
    c.appendChild(t);
    setTimeout(()=>{ t.style.opacity='1'; t.style.transform='translateX(0)'; }, 100);
    setTimeout(()=>{ t.style.opacity='0'; setTimeout(()=>t.remove(),500); }, 5000);
}

const interval = setInterval(() => {
    totalSeconds--;

    const min = Math.floor(totalSeconds / 60);
    const sec = totalSeconds % 60;
    timerVal.textContent = min + ':' + String(sec).padStart(2, '0');

    // Warning at 60 seconds
    if(totalSeconds === 60 && !warned60){
        warned60 = true;
        timerBox.classList.add('warning');
        showToast('⚠️ 1 minute remaining! Wrap up your answers.', 'warn');
    }

    // Warning at 30 seconds
    if(totalSeconds === 30 && !warned30){
        warned30 = true;
        timerBox.classList.remove('warning');
        timerBox.classList.add('danger');
        warning.style.display = 'block';
        showToast('🚨 30 seconds left!', 'error');
        // Shake the timer
        timerBox.style.animation = 'shake 0.4s ease';
        setTimeout(() => timerBox.style.animation = '', 400);
    }

    // Auto-submit
    if(totalSeconds <= 0){
        clearInterval(interval);
        showToast('⏰ Time\'s up! Submitting your quiz…', 'error');
        setTimeout(() => {
            const form = document.getElementById('quizForm');
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'submit_quiz'; input.value = '1';
            form.appendChild(input);
            form.submit();
        }, 1500);
    }
}, 1000);
<?php endif; ?>

<?php endif; ?>
</script>

<?php include("../includes/footer.php"); ?>