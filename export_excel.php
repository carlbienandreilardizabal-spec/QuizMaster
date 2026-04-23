<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'teacher'){
    header("Location: ../auth/login.php");
    exit();
}

$teacher_id = intval($_SESSION['user']['id']);
$type       = $_GET['type']  ?? 'scores';     // scores | questions | roster
$quiz_id    = isset($_GET['quiz_id'])  ? intval($_GET['quiz_id'])  : null;
$class_id   = isset($_GET['class_id']) ? intval($_GET['class_id']) : null;

// ── Security: verify quiz belongs to this teacher ─────────────────────────
if($quiz_id){
    $chk = $conn->query("SELECT id, title, class_id FROM quizzes WHERE id=$quiz_id AND teacher_id=$teacher_id");
    if(!$chk || $chk->num_rows === 0){ http_response_code(403); die("Unauthorized"); }
    $quiz_row  = $chk->fetch_assoc();
    $quiz_title = $quiz_row['title'];
    if(!$class_id) $class_id = $quiz_row['class_id'];
}

if($class_id){
    $chk2 = $conn->query("SELECT id, class_name, class_code FROM classes WHERE id=$class_id AND teacher_id=$teacher_id");
    if(!$chk2 || $chk2->num_rows === 0){ http_response_code(403); die("Unauthorized"); }
    $class_row  = $chk2->fetch_assoc();
    $class_name = $class_row['class_name'];
    $class_code = $class_row['class_code'];
} else {
    $class_name = "All Classes";
    $class_code = "-";
}

$date_str = date("F j, Y");

// ── Load PhpSpreadsheet (or fall back to CSV) ─────────────────────────────
// We use a pure-PHP approach: generate .xlsx via openpyxl via shell,
// OR just send a clean CSV (universally openable in Excel).
// Since we're in a PHP-only environment we'll generate CSV with BOM for Excel.

function csv_response($filename){
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    // BOM so Excel opens UTF-8 correctly
    echo "\xEF\xBB\xBF";
}

// ══════════════════════════════════════════════════════════════════════════
// TYPE: scores
// ══════════════════════════════════════════════════════════════════════════
if($type === 'scores' && $quiz_id){
    $results = $conn->query("
        SELECT u.name, u.email, r.score, r.completed_at,
               (SELECT COUNT(*) FROM questions q WHERE q.quiz_id = $quiz_id) AS total_q
        FROM results r
        JOIN users u ON r.student_id = u.id
        WHERE r.quiz_id = $quiz_id
        ORDER BY r.score DESC
    ");

    $safe_title = preg_replace('/[^A-Za-z0-9_\- ]/', '', $quiz_title ?? 'quiz');
    csv_response("Scores_{$safe_title}.csv");

    $out = fopen("php://output","w");

    // Title block
    fputcsv($out, ["Quiz Score Report"]);
    fputcsv($out, ["Quiz:",    $quiz_title ?? '-']);
    fputcsv($out, ["Class:",   $class_name]);
    fputcsv($out, ["Generated:", $date_str]);
    fputcsv($out, []);

    // Headers
    fputcsv($out, ["#", "Student Name", "Email", "Score (pts)", "Questions", "Correct", "Percentage (%)", "Status"]);

    $rank = 1;
    while($r = $results->fetch_assoc()){
        $total   = intval($r['total_q']);
        $correct = $total > 0 ? intval(round($r['score'] / 10)) : 0;
        $pct     = $total > 0 ? round(($correct / $total) * 100, 1) : 0;
        $status  = $pct >= 60 ? "PASS" : "FAIL";

        fputcsv($out, [
            $rank,
            $r['name'],
            $r['email'],
            $r['score'],
            $total,
            $correct,
            $pct,
            $status,
        ]);
        $rank++;
    }

    // Summary block
    fputcsv($out, []);
    fputcsv($out, ["--- Summary ---"]);
    fputcsv($out, ["Total Students", "=COUNTA(D7:D1000)"]);
    fputcsv($out, ["Average (%)",    "=AVERAGE(G7:G1000)"]);
    fputcsv($out, ["Highest (%)",    "=MAX(G7:G1000)"]);
    fputcsv($out, ["Lowest (%)",     "=MIN(G7:G1000)"]);
    fputcsv($out, ["Pass Rate",      "=COUNTIF(H7:H1000,\"PASS\")/COUNTA(H7:H1000)"]);

    fclose($out);
    exit();
}

// ══════════════════════════════════════════════════════════════════════════
// TYPE: questions
// ══════════════════════════════════════════════════════════════════════════
if($type === 'questions' && $quiz_id){
    $questions = $conn->query("
        SELECT q.id, q.question_text, q.question_type,
               GROUP_CONCAT(
                   CASE WHEN c.is_correct = 1
                        THEN c.choice_text END
                   SEPARATOR ' / '
               ) AS correct_answer,
               COUNT(c.id) AS total_choices
        FROM questions q
        LEFT JOIN choices c ON c.question_id = q.id
        WHERE q.quiz_id = $quiz_id
        GROUP BY q.id
        ORDER BY q.id ASC
    ");

    $safe_title = preg_replace('/[^A-Za-z0-9_\- ]/', '', $quiz_title ?? 'quiz');
    csv_response("Questions_{$safe_title}.csv");

    $out = fopen("php://output","w");

    fputcsv($out, ["Quiz Questions & Answers"]);
    fputcsv($out, ["Quiz:",     $quiz_title ?? '-']);
    fputcsv($out, ["Class:",    $class_name]);
    fputcsv($out, ["Generated:", $date_str]);
    fputcsv($out, []);

    fputcsv($out, ["#", "Question", "Type", "Correct Answer", "Total Choices"]);

    $i = 1;
    while($q = $questions->fetch_assoc()){
        fputcsv($out, [
            $i,
            $q['question_text'],
            ucfirst($q['question_type']),
            $q['correct_answer'] ?? '-',
            $q['total_choices'],
        ]);
        $i++;
    }

    fclose($out);
    exit();
}

// ══════════════════════════════════════════════════════════════════════════
// TYPE: roster
// ══════════════════════════════════════════════════════════════════════════
if($type === 'roster' && $class_id){
    $students = $conn->query("
        SELECT u.name, u.email, u.total_points,
               COUNT(DISTINCT r.id) AS quizzes_taken,
               MAX(r.completed_at)  AS last_active
        FROM users u
        JOIN class_students cs ON cs.student_id = u.id
        LEFT JOIN results r    ON r.student_id  = u.id
            AND r.quiz_id IN (SELECT id FROM quizzes WHERE class_id = $class_id)
        WHERE cs.class_id = $class_id
        GROUP BY u.id
        ORDER BY u.name ASC
    ");

    $safe_name = preg_replace('/[^A-Za-z0-9_\- ]/', '', $class_name);
    csv_response("Roster_{$safe_name}.csv");

    $out = fopen("php://output","w");

    fputcsv($out, ["Class Roster"]);
    fputcsv($out, ["Class:",    $class_name]);
    fputcsv($out, ["Code:",     $class_code]);
    fputcsv($out, ["Generated:", $date_str]);
    fputcsv($out, []);

    fputcsv($out, ["#", "Student Name", "Email", "Quizzes Taken", "Total Points", "Last Active"]);

    $i = 1;
    while($s = $students->fetch_assoc()){
        fputcsv($out, [
            $i,
            $s['name'],
            $s['email'],
            $s['quizzes_taken'],
            $s['total_points'],
            $s['last_active'] ? date("M j, Y", strtotime($s['last_active'])) : '-',
        ]);
        $i++;
    }

    fputcsv($out, []);
    fputcsv($out, ["Total Students", "=COUNTA(B7:B1000)"]);

    fclose($out);
    exit();
}

// Fallback
http_response_code(400);
die("Invalid export request.");
?>