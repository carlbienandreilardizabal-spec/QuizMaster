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

/* Create class */
if(isset($_POST['create_class'])){
    $class_name = $conn->real_escape_string(trim($_POST['class_name']));
    $class_code = strtoupper(bin2hex(random_bytes(3)));
    $conn->query("INSERT INTO classes (teacher_id,class_name,class_code) VALUES ($teacher_id,'$class_name','$class_code')");
    $_SESSION['msg'] = "✅ Class '$class_name' created! Code: $class_code";
    header("Location: create_quiz.php"); exit();
}

$classes = $conn->query("SELECT * FROM classes WHERE teacher_id=$teacher_id ORDER BY class_name ASC");

/* Submit quiz */
if(isset($_POST['submit_quiz'])){
    $title       = $conn->real_escape_string(trim($_POST['title']));
    $description = $conn->real_escape_string(trim($_POST['description']));
    $class_id    = intval($_POST['class_id']);
    $time_limit  = intval($_POST['time_limit']);

    $conn->query("INSERT INTO quizzes (teacher_id,title,description,class_id,time_limit,is_active)
                  VALUES ($teacher_id,'$title','$description',$class_id,$time_limit,1)");
    $quiz_id = $conn->insert_id;

    if(isset($_POST['questions']) && is_array($_POST['questions'])){
        foreach($_POST['questions'] as $q){
            $question_text = $conn->real_escape_string(trim($q['question_text']));
            $question_type = $conn->real_escape_string($q['question_type']);
            $conn->query("INSERT INTO questions (quiz_id,question_text,question_type)
                          VALUES ($quiz_id,'$question_text','$question_type')");
            $question_id = $conn->insert_id;

            if($question_type == 'multiple_choice'){
                foreach($q['choices'] as $key => $choice){
                    $choice_text = $conn->real_escape_string(trim($choice));
                    $correct = ($q['correct_choice'] == $key) ? 1 : 0;
                    $conn->query("INSERT INTO choices (question_id,choice_text,is_correct) VALUES ($question_id,'$choice_text',$correct)");
                }
            }
            if($question_type == 'true_false'){
                $correct_answer = $q['true_false_answer'];
                $conn->query("INSERT INTO choices (question_id,choice_text,is_correct) VALUES ($question_id,'True',".($correct_answer=='True'?1:0).")");
                $conn->query("INSERT INTO choices (question_id,choice_text,is_correct) VALUES ($question_id,'False',".($correct_answer=='False'?1:0).")");
            }
            if($question_type == 'identification'){
                $answer = $conn->real_escape_string(trim($q['identification_answer']));
                $conn->query("INSERT INTO choices (question_id,choice_text,is_correct) VALUES ($question_id,'$answer',1)");
            }
        }
    }
    $_SESSION['quiz_success'] = "✅ Quiz \"$title\" created successfully!";
    header("Location: dashboard.php"); exit();
}
?>

<!-- ── EDIT PROFILE MODAL ── -->
<div id="editProfileModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(6px);z-index:2000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#1a0029;border:1px solid rgba(139,92,246,0.25);border-radius:20px;padding:32px;width:100%;max-width:460px;box-shadow:0 8px 32px rgba(0,0,0,0.5);animation:slideUp 0.25s ease;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;padding-bottom:16px;border-bottom:1px solid rgba(139,92,246,0.2);">
            <h3 style="font-size:1.1rem;font-weight:700;color:#facc15;margin:0;">✏️ Edit Profile</h3>
            <button onclick="closeEditModal()" style="background:rgba(255,255,255,0.06);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#b09fd0;width:32px;height:32px;cursor:pointer;">✕</button>
        </div>
        <form method="POST" action="../auth/edit_teacher_profile.php">
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">Full Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($teacherData['name']); ?>" required style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($teacherData['email']); ?>" required style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:24px;">
                <label style="display:block;font-size:0.75rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px;">New Password <span style="color:#7a6b90;font-weight:400;text-transform:none;">(leave blank to keep current)</span></label>
                <input type="password" name="new_password" placeholder="New password" style="width:100%;padding:11px 15px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0f0ff;font-size:0.9rem;outline:none;box-sizing:border-box;">
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" style="padding:11px 26px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:8px;color:white;font-size:0.9rem;font-weight:600;cursor:pointer;">💾 Save</button>
                <button type="button" onclick="closeEditModal()" style="padding:11px 22px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#b09fd0;font-size:0.9rem;cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>
</div>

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

        <a href="dashboard.php"><button>🏠 Dashboard</button></a>
        <a href="create_quiz.php"><button>📝 Create Quiz</button></a>
        <a href="view_scores.php"><button>📊 View Scores</button></a>
        <a href="viewstudents.php"><button>👥 View Students</button></a>
        <a href="../auth/logout.php"><button>🚪 Logout</button></a>
    </div>

    <!-- Main Content -->
    <div class="dashboard-main">

        <?php if(isset($_SESSION['msg'])): ?>
            <div class="cq-flash success"><?= $_SESSION['msg']; unset($_SESSION['msg']); ?></div>
        <?php endif; ?>

        <!-- Step indicator -->
        <div class="cq-steps">
            <div class="cq-step active" id="step-indicator-1">
                <span class="cq-step-num">1</span>
                <span class="cq-step-label">Quiz Details</span>
            </div>
            <div class="cq-step-line"></div>
            <div class="cq-step" id="step-indicator-2">
                <span class="cq-step-num">2</span>
                <span class="cq-step-label">Add Questions</span>
            </div>
            <div class="cq-step-line"></div>
            <div class="cq-step" id="step-indicator-3">
                <span class="cq-step-num">3</span>
                <span class="cq-step-label">Review & Submit</span>
            </div>
        </div>

        <form method="POST" id="quizForm">

            <!-- ── STEP 1: Quiz Details ── -->
            <div class="cq-panel" id="step-1">
                <div class="cq-panel-header">
                    <h2>📋 Quiz Details</h2>
                    <p>Fill in the basic information about your quiz.</p>
                </div>

                <div class="cq-grid-2">
                    <div class="cq-field">
                        <label>Quiz Title <span class="req">*</span></label>
                        <input type="text" name="title" placeholder="e.g. Chapter 3 Review" required>
                    </div>
                    <div class="cq-field">
                        <label>Assign to Class <span class="req">*</span></label>
                        <div class="cq-select-row">
                            <select name="class_id" required id="classSelect">
                                <option value="">— Select a class —</option>
                                <?php
                                $classes->data_seek(0);
                                while($c = $classes->fetch_assoc()): ?>
                                    <option value="<?= $c['id']; ?>"><?= htmlspecialchars($c['class_name']); ?> (<?= $c['class_code']; ?>)</option>
                                <?php endwhile; ?>
                            </select>
                            <button type="button" class="cq-new-class-btn" onclick="toggleNewClass()">+ New Class</button>
                        </div>
                    </div>
                </div>

                <div class="cq-field">
                    <label>Description</label>
                    <textarea name="description" placeholder="Brief description of what this quiz covers…" rows="3"></textarea>
                </div>

                <div class="cq-field half">
                    <label>⏱ Time Limit (minutes) <span style="color:#7a6b90;font-weight:400;">(0 = no limit)</span></label>
                    <input type="number" name="time_limit" min="0" value="0" placeholder="0">
                </div>

                <!-- Inline new class form -->
                <div id="newClassPanel" style="display:none;" class="cq-inline-box">
                    <h4>🏫 Create a New Class</h4>
                    <div class="cq-field">
                        <input type="text" name="class_name" placeholder="Class name…">
                    </div>
                    <button type="submit" name="create_class" class="cq-btn-secondary">Generate Class Code 🎲</button>
                </div>

                <div class="cq-actions">
                    <button type="button" class="cq-btn-primary" onclick="goToStep(2)">Next: Add Questions →</button>
                </div>
            </div>

            <!-- ── STEP 2: Questions ── -->
            <div class="cq-panel" id="step-2" style="display:none;">
                <div class="cq-panel-header">
                    <h2>❓ Questions</h2>
                    <p>Add as many questions as you need. Each question can be a different type.</p>
                </div>

                <div id="questionsContainer"></div>

                <button type="button" class="cq-add-question-btn" id="addQuestionBtn">
                    ➕ Add Question
                </button>

                <div class="cq-actions" style="margin-top:24px;">
                    <button type="button" class="cq-btn-ghost" onclick="goToStep(1)">← Back</button>
                    <button type="button" class="cq-btn-primary" onclick="goToStep(3)">Next: Review →</button>
                </div>
            </div>

            <!-- ── STEP 3: Review ── -->
            <div class="cq-panel" id="step-3" style="display:none;">
                <div class="cq-panel-header">
                    <h2>✅ Review & Submit</h2>
                    <p>Double-check everything before publishing your quiz.</p>
                </div>

                <div id="reviewBox" class="cq-review-box"></div>

                <div class="cq-actions" style="margin-top:24px;">
                    <button type="button" class="cq-btn-ghost" onclick="goToStep(2)">← Back</button>
                    <button type="submit" name="submit_quiz" class="cq-btn-submit">🚀 Publish Quiz</button>
                </div>
            </div>

        </form>
    </div>
</div>

<style>
@keyframes slideUp { from{transform:translateY(20px);opacity:0} to{transform:translateY(0);opacity:1} }
@keyframes fadeIn  { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }

/* Profile pill */
.teacher-profile-pill { display:flex;align-items:center;gap:8px;padding:10px 14px;background:rgba(139,92,246,0.12);border:1px solid rgba(139,92,246,0.2);border-radius:12px;margin-bottom:16px;cursor:pointer;transition:0.2s; }
.teacher-profile-pill:hover { background:rgba(139,92,246,0.22); }
.teacher-avatar { width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#5b1fa8);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0; }
.teacher-info { overflow:hidden; }
.teacher-name { font-size:13px;font-weight:700;color:#f0e8ff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
.teacher-role { font-size:11px;color:#b09fd0; }

/* Flash */
.cq-flash { padding:12px 18px;border-radius:10px;margin-bottom:20px;font-weight:600;font-size:14px; }
.cq-flash.success { background:rgba(74,222,128,0.15);border:1px solid rgba(74,222,128,0.35);color:#86efac; }

/* Step indicator */
.cq-steps { display:flex;align-items:center;gap:0;margin-bottom:28px;flex-wrap:wrap;gap:4px; }
.cq-step { display:flex;align-items:center;gap:8px;opacity:0.4;transition:0.3s; }
.cq-step.active { opacity:1; }
.cq-step-num { width:28px;height:28px;border-radius:50%;background:rgba(139,92,246,0.2);border:2px solid rgba(139,92,246,0.4);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#c4b5fd;transition:0.3s; }
.cq-step.active .cq-step-num { background:linear-gradient(135deg,#7c3aed,#5b1fa8);border-color:#7c3aed;color:#fff;box-shadow:0 0 12px rgba(124,58,237,0.5); }
.cq-step.done .cq-step-num { background:rgba(74,222,128,0.2);border-color:#34d399;color:#34d399; }
.cq-step.done { opacity:1; }
.cq-step-label { font-size:13px;font-weight:600;color:#b09fd0; }
.cq-step.active .cq-step-label { color:#f0e8ff; }
.cq-step-line { flex:1;min-width:20px;height:2px;background:rgba(139,92,246,0.2);margin:0 4px; }

/* Panel */
.cq-panel { background:rgba(26,0,41,0.7);border:1px solid rgba(139,92,246,0.2);border-radius:16px;padding:28px;animation:fadeIn 0.25s ease; }
.cq-panel-header { margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid rgba(139,92,246,0.15); }
.cq-panel-header h2 { font-size:18px;font-weight:800;color:#facc15;margin:0 0 4px; }
.cq-panel-header p  { font-size:13px;color:#b09fd0;margin:0; }

/* Fields */
.cq-field { margin-bottom:16px; }
.cq-field label { display:block;font-size:12px;font-weight:700;letter-spacing:0.6px;text-transform:uppercase;color:#b09fd0;margin-bottom:6px; }
.cq-field input, .cq-field textarea, .cq-field select {
    width:100%;padding:11px 14px;background:rgba(255,255,255,0.05);
    border:1px solid rgba(139,92,246,0.25);border-radius:10px;
    color:#f0e8ff;font-size:14px;outline:none;transition:border-color 0.2s;box-sizing:border-box;
}
.cq-field input:focus, .cq-field textarea:focus, .cq-field select:focus { border-color:rgba(139,92,246,0.7); }
.cq-field select option { background:#1a0029; }
.cq-field textarea { resize:vertical;min-height:80px; }
.cq-field.half { max-width:220px; }
.req { color:#f87171; }

.cq-grid-2 { display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:4px; }
@media(max-width:600px){ .cq-grid-2 { grid-template-columns:1fr; } }

.cq-select-row { display:flex;gap:8px;align-items:stretch; }
.cq-select-row select { flex:1; }
.cq-new-class-btn { padding:0 14px;background:rgba(139,92,246,0.15);border:1px solid rgba(139,92,246,0.3);border-radius:10px;color:#c4b5fd;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;transition:0.2s; }
.cq-new-class-btn:hover { background:rgba(139,92,246,0.3); }

/* Inline box */
.cq-inline-box { background:rgba(124,58,237,0.08);border:1px solid rgba(139,92,246,0.2);border-radius:12px;padding:18px;margin-top:4px;margin-bottom:16px;animation:fadeIn 0.2s ease; }
.cq-inline-box h4 { font-size:14px;font-weight:700;color:#facc15;margin:0 0 12px; }

/* Buttons */
.cq-actions { display:flex;gap:10px;flex-wrap:wrap;margin-top:8px; }
.cq-btn-primary { padding:11px 28px;background:linear-gradient(135deg,#7c3aed,#5b1fa8);border:none;border-radius:10px;color:#fff;font-size:14px;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(124,58,237,0.35);transition:0.2s; }
.cq-btn-primary:hover { transform:translateY(-1px);box-shadow:0 6px 20px rgba(124,58,237,0.5); }
.cq-btn-ghost { padding:11px 22px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.25);border-radius:10px;color:#b09fd0;font-size:14px;cursor:pointer;transition:0.2s; }
.cq-btn-ghost:hover { background:rgba(139,92,246,0.15);color:#f0e8ff; }
.cq-btn-secondary { padding:9px 20px;background:rgba(124,58,237,0.15);border:1px solid rgba(139,92,246,0.3);border-radius:8px;color:#c4b5fd;font-size:13px;font-weight:600;cursor:pointer;transition:0.2s; }
.cq-btn-secondary:hover { background:rgba(124,58,237,0.3); }
.cq-btn-submit { padding:13px 36px;background:linear-gradient(135deg,#16a34a,#0f8735);border:none;border-radius:10px;color:#fff;font-size:15px;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(22,163,74,0.35);transition:0.2s; }
.cq-btn-submit:hover { transform:translateY(-1px);box-shadow:0 6px 20px rgba(22,163,74,0.5); }

/* Add question button */
.cq-add-question-btn { width:100%;padding:14px;background:rgba(124,58,237,0.08);border:2px dashed rgba(139,92,246,0.3);border-radius:12px;color:#c4b5fd;font-size:14px;font-weight:600;cursor:pointer;transition:0.2s;margin-top:8px; }
.cq-add-question-btn:hover { background:rgba(124,58,237,0.18);border-color:rgba(139,92,246,0.6);color:#f0e8ff; }

/* Question card */
.cq-q-card { background:rgba(255,255,255,0.03);border:1px solid rgba(139,92,246,0.2);border-radius:14px;padding:20px;margin-bottom:14px;animation:fadeIn 0.2s ease;position:relative; }
.cq-q-card:hover { border-color:rgba(139,92,246,0.4); }
.cq-q-header { display:flex;justify-content:space-between;align-items:center;margin-bottom:14px; }
.cq-q-title { font-size:13px;font-weight:700;color:#facc15;letter-spacing:0.5px;text-transform:uppercase; }
.cq-q-remove { background:rgba(248,113,113,0.1);border:1px solid rgba(248,113,113,0.25);border-radius:8px;color:#f87171;font-size:12px;font-weight:600;padding:4px 10px;cursor:pointer;transition:0.2s; }
.cq-q-remove:hover { background:rgba(248,113,113,0.25); }

/* Type badge */
.cq-type-select { display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px; }
.cq-type-btn { padding:6px 14px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:20px;color:#b09fd0;font-size:12px;font-weight:600;cursor:pointer;transition:0.2s; }
.cq-type-btn:hover { background:rgba(139,92,246,0.2);color:#f0e8ff; }
.cq-type-btn.selected { background:linear-gradient(135deg,#7c3aed,#5b1fa8);border-color:#7c3aed;color:#fff;box-shadow:0 2px 8px rgba(124,58,237,0.4); }

/* Choice rows */
.cq-choice-row { display:flex;align-items:center;gap:10px;margin-bottom:8px; }
.cq-choice-row input[type="text"] { flex:1;padding:9px 12px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:8px;color:#f0e8ff;font-size:13px;outline:none;transition:border-color 0.2s;box-sizing:border-box; }
.cq-choice-row input[type="text"]:focus { border-color:rgba(139,92,246,0.6); }
.cq-correct-radio { width:18px;height:18px;accent-color:#7c3aed;cursor:pointer;flex-shrink:0; }
.cq-choice-label { font-size:12px;color:#7a6b90;width:60px;text-align:right;flex-shrink:0; }

/* True/False toggle */
.cq-tf-row { display:flex;gap:10px; }
.cq-tf-btn { flex:1;padding:10px;background:rgba(255,255,255,0.05);border:1px solid rgba(139,92,246,0.2);border-radius:10px;color:#b09fd0;font-size:14px;font-weight:600;cursor:pointer;transition:0.2s;text-align:center; }
.cq-tf-btn.selected-true  { background:rgba(74,222,128,0.15);border-color:#34d399;color:#34d399; }
.cq-tf-btn.selected-false { background:rgba(248,113,113,0.15);border-color:#f87171;color:#f87171; }

/* Essay note */
.cq-essay-note { background:rgba(251,191,36,0.08);border:1px solid rgba(251,191,36,0.2);border-radius:10px;padding:12px;color:#fbbf24;font-size:13px; }

/* Review box */
.cq-review-box { display:flex;flex-direction:column;gap:12px; }
.cq-review-summary { background:rgba(124,58,237,0.1);border:1px solid rgba(139,92,246,0.2);border-radius:12px;padding:16px; }
.cq-review-summary h3 { font-size:15px;color:#facc15;margin:0 0 8px; }
.cq-review-detail { font-size:13px;color:#b09fd0;margin:2px 0; }
.cq-review-q { background:rgba(255,255,255,0.03);border:1px solid rgba(139,92,246,0.15);border-radius:10px;padding:14px; }
.cq-review-q-title { font-size:13px;font-weight:700;color:#e9d5ff;margin-bottom:4px; }
.cq-review-q-type { display:inline-block;font-size:11px;padding:2px 8px;background:rgba(124,58,237,0.2);border-radius:20px;color:#c4b5fd;margin-bottom:6px; }
.cq-review-q-text { font-size:13px;color:#d1c4fc; }
</style>

<script>
// ── Step navigation ────────────────────────────────────────────────────────
function goToStep(n){
    if(n === 2 && !validateStep1()) return;
    if(n === 3){ buildReview(); }
    [1,2,3].forEach(i => {
        document.getElementById('step-'+i).style.display = i===n ? 'block' : 'none';
        const ind = document.getElementById('step-indicator-'+i);
        ind.classList.remove('active','done');
        if(i===n) ind.classList.add('active');
        if(i<n)   ind.classList.add('done');
    });
    window.scrollTo({top:0,behavior:'smooth'});
}

function validateStep1(){
    const title = document.querySelector('[name="title"]').value.trim();
    const cls   = document.getElementById('classSelect').value;
    if(!title){ alert('Please enter a quiz title.'); return false; }
    if(!cls)  { alert('Please select a class.'); return false; }
    return true;
}

// ── New class panel toggle ─────────────────────────────────────────────────
function toggleNewClass(){
    const p = document.getElementById('newClassPanel');
    p.style.display = p.style.display === 'none' ? 'block' : 'none';
}

// ── Add question ──────────────────────────────────────────────────────────
let qCount = 0;

document.getElementById('addQuestionBtn').addEventListener('click', () => {
    const idx = qCount++;
    const container = document.getElementById('questionsContainer');
    const div = document.createElement('div');
    div.className = 'cq-q-card';
    div.id = 'q-card-'+idx;
    div.innerHTML = `
        <div class="cq-q-header">
            <span class="cq-q-title">Question ${idx+1}</span>
            <button type="button" class="cq-q-remove" onclick="removeQuestion(${idx})">✕ Remove</button>
        </div>
        <div class="cq-field">
            <label>Question Text <span class="req">*</span></label>
            <textarea name="questions[${idx}][question_text]" placeholder="Type your question here…" rows="2" required></textarea>
        </div>
        <label style="display:block;font-size:12px;font-weight:700;letter-spacing:0.6px;text-transform:uppercase;color:#b09fd0;margin-bottom:8px;">Question Type</label>
        <div class="cq-type-select">
            <button type="button" class="cq-type-btn" onclick="setType(${idx},'multiple_choice',this)">Multiple Choice</button>
            <button type="button" class="cq-type-btn" onclick="setType(${idx},'true_false',this)">True / False</button>
            <button type="button" class="cq-type-btn" onclick="setType(${idx},'identification',this)">Identification</button>
            <button type="button" class="cq-type-btn" onclick="setType(${idx},'essay',this)">Essay</button>
        </div>
        <input type="hidden" name="questions[${idx}][question_type]" id="q-type-${idx}" value="">
        <div id="q-body-${idx}" style="margin-top:12px;"></div>
    `;
    container.appendChild(div);
});

function removeQuestion(idx){
    document.getElementById('q-card-'+idx)?.remove();
}

function setType(idx, type, btn){
    // Highlight selected button
    btn.closest('.cq-type-select').querySelectorAll('.cq-type-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    document.getElementById('q-type-'+idx).value = type;

    const body = document.getElementById('q-body-'+idx);
    if(type === 'multiple_choice'){
        body.innerHTML = `
            <p style="font-size:12px;color:#7a6b90;margin:0 0 10px;">Enter choices and select the correct one with the radio button.</p>
            ${[0,1,2,3].map(i=>`
            <div class="cq-choice-row">
                <span class="cq-choice-label">Option ${i+1}</span>
                <input type="text" name="questions[${idx}][choices][]" placeholder="Choice ${i+1}" required>
                <input type="radio" name="questions[${idx}][correct_choice]" value="${i}" class="cq-correct-radio" title="Mark as correct" ${i===0?'checked':''}>
            </div>`).join('')}
        `;
    } else if(type === 'true_false'){
        body.innerHTML = `
            <p style="font-size:12px;color:#7a6b90;margin:0 0 10px;">Select the correct answer.</p>
            <div class="cq-tf-row">
                <button type="button" class="cq-tf-btn" onclick="selectTF(${idx},'True',this)">✅ True</button>
                <button type="button" class="cq-tf-btn" onclick="selectTF(${idx},'False',this)">❌ False</button>
            </div>
            <input type="hidden" name="questions[${idx}][true_false_answer]" id="tf-answer-${idx}" value="True">
        `;
        // auto-select True
        body.querySelector('.cq-tf-btn').classList.add('selected-true');
    } else if(type === 'identification'){
        body.innerHTML = `
            <div class="cq-field">
                <label>Correct Answer</label>
                <input type="text" name="questions[${idx}][identification_answer]" placeholder="Type the exact correct answer…" required>
            </div>
        `;
    } else if(type === 'essay'){
        body.innerHTML = `
            <div class="cq-essay-note">✍️ Essay question — students will type a long-form answer. You can grade this manually in View Scores.</div>
        `;
    }
}

function selectTF(idx, val, btn){
    document.getElementById('tf-answer-'+idx).value = val;
    const row = btn.closest('.cq-tf-row');
    row.querySelectorAll('.cq-tf-btn').forEach(b => b.classList.remove('selected-true','selected-false'));
    btn.classList.add(val === 'True' ? 'selected-true' : 'selected-false');
}

// ── Build review ───────────────────────────────────────────────────────────
function buildReview(){
    const title   = document.querySelector('[name="title"]').value || '—';
    const desc    = document.querySelector('[name="description"]').value || '—';
    const limit   = document.querySelector('[name="time_limit"]').value;
    const clsEl   = document.getElementById('classSelect');
    const clsText = clsEl.options[clsEl.selectedIndex]?.text || '—';

    const cards = document.querySelectorAll('.cq-q-card');
    let qHTML = '';
    cards.forEach((card, i) => {
        const text = card.querySelector('textarea')?.value || '—';
        const type = card.querySelector('[id^="q-type-"]')?.value || '—';
        const typeLabel = {multiple_choice:'Multiple Choice',true_false:'True / False',identification:'Identification',essay:'Essay'}[type] || type;
        qHTML += `
            <div class="cq-review-q">
                <div class="cq-review-q-title">Q${i+1}: ${text}</div>
                <span class="cq-review-q-type">${typeLabel}</span>
            </div>`;
    });

    document.getElementById('reviewBox').innerHTML = `
        <div class="cq-review-summary">
            <h3>📋 ${title}</h3>
            <p class="cq-review-detail">📝 ${desc}</p>
            <p class="cq-review-detail">🏫 Class: ${clsText}</p>
            <p class="cq-review-detail">⏱ Time limit: ${limit == 0 ? 'No limit' : limit+' minutes'}</p>
            <p class="cq-review-detail">❓ Questions: ${cards.length}</p>
        </div>
        ${qHTML || '<p style="color:#7a6b90;font-size:14px;">No questions added yet.</p>'}
    `;
}

// ── Edit profile modal ─────────────────────────────────────────────────────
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