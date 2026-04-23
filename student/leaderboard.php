<?php
session_start();
include("../config/db.php");
include("../includes/header.php");

// Ensure student is logged in
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "student"){
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user']['id'];

// Get all classes the student has joined
$class_ids = [];
$class_query = $conn->query("SELECT class_id FROM class_students WHERE student_id=$student_id");
while($c = $class_query->fetch_assoc()){
    $class_ids[] = $c['class_id'];
}

// If student hasn't joined any class
if(empty($class_ids)){
    echo "<p style='text-align:center; color:#facc15;'>⚠️ You must join a class to see the leaderboard.</p>";
    include("../includes/footer.php");
    exit();
}

$class_ids_str = implode(',', $class_ids);

// Fetch leaderboard data respecting hide_name preference
$result = $conn->query("
    SELECT 
        u.id,
        u.hide_name,
        u.name,
        u.total_points
    FROM users u
    JOIN class_students cs ON u.id = cs.student_id
    WHERE cs.class_id IN ($class_ids_str)
      AND u.role='student'
    GROUP BY u.id
    ORDER BY u.total_points DESC
    LIMIT 10
");

$rank = 1;
?>

<div class="leaderboard-container">
     <a href="home.php"><button class="back-btn">⬅ Back to Home</button></a>
    <h2>🏆 Class Leaderboard</h2>

    <div class="leaderboard-list">
        <?php while($row = $result->fetch_assoc()): ?>
        <?php 
            $topRankClass = '';
            $trophyIcon = '';

            if($rank == 1) { 
                $topRankClass = 'rank-gold'; 
                $trophyIcon = '🏅'; 
            } else if($rank == 2) { 
                $topRankClass = 'rank-silver'; 
                $trophyIcon = '🥈'; 
            } else if($rank == 3) { 
                $topRankClass = 'rank-bronze'; 
                $trophyIcon = '🥉'; 
            }

            // Highlight current user
            $isCurrentUser = ($row['id'] == $student_id) ? 'current-user' : '';

            // Check if name should be hidden
            $displayName = ($row['hide_name'] == 1) ? 'Anonymous Player' : $row['name'];
        ?>

        <div class="leaderboard-item <?= $topRankClass; ?> <?= $isCurrentUser; ?>">
            <span class="rank"><?= $trophyIcon ?> <?= $rank; ?>.</span>
            <span class="name"><?= htmlspecialchars($displayName); ?></span>
            <span class="points"><?= $row['total_points']; ?> pts</span>
        </div>

        <?php $rank++; endwhile; ?>
    </div>
</div>

<style>
    /* Highlight current student */
    .current-user {
        background: #facc15;
        color: #1f2937;
        font-weight: bold;
    }
     .back-btn {
        background: #6366f1;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        cursor: pointer;
        margin-bottom: 15px;
        transition: 0.3s;
    }
    .back-btn:hover {
        background: #4f46e5;
        transform: scale(1.05);
    }
</style>

<link rel="stylesheet" href="../assets/leaderboard.css">
<?php include("../includes/footer.php"); ?>