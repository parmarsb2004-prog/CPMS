<?php
declare(strict_types=1);

require_once __DIR__ . '/php/auth_check.php';
require_once __DIR__ . '/functions.php';

checkStudentAuth();

$conn = db();
$student = fetch_student($conn, (int) ($_SESSION['user_id'] ?? 0));
$studentId = (int) ($student['id'] ?? 0);
$rows = $conn->query("SELECT category, question, option_a, option_b, option_c, option_d, correct_option FROM quiz_questions ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);

$stats = [
    'attempts' => 0,
    'avg_score' => 0,
    'best_score' => 0,
    'xp' => 0,
    'level' => 'Starter',
    'streak' => 0,
    'best_streak' => 0,
];
$recentScores = [];
$categoryStats = [];
$leaderboard = [];
$branchLeaderboard = [];

if ($studentId > 0) {
    $stmt = $conn->prepare('SELECT COUNT(*) AS c, AVG((score/NULLIF(total,0))*100) AS avg_pct, MAX((score/NULLIF(total,0))*100) AS max_pct FROM quiz_scores WHERE student_id = ?');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    $stats['attempts'] = (int) ($row['c'] ?? 0);
    $stats['avg_score'] = (int) round((float) ($row['avg_pct'] ?? 0));
    $stats['best_score'] = (int) round((float) ($row['max_pct'] ?? 0));
    $stats['xp'] = ($stats['attempts'] * 20) + ($stats['avg_score'] * 2);
    if ($stats['avg_score'] >= 85) {
        $stats['level'] = 'Ace';
    } elseif ($stats['avg_score'] >= 70) {
        $stats['level'] = 'Rising Star';
    } elseif ($stats['avg_score'] >= 50) {
        $stats['level'] = 'Challenger';
    }

    $recentStmt = $conn->prepare('SELECT category, score, total, date FROM quiz_scores WHERE student_id = ? ORDER BY date DESC LIMIT 5');
    $recentStmt->bind_param('i', $studentId);
    $recentStmt->execute();
    $recentScores = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $recentStmt->close();

    $catStmt = $conn->prepare('SELECT category, COUNT(*) AS c, AVG((score/NULLIF(total,0))*100) AS avg_pct FROM quiz_scores WHERE student_id = ? GROUP BY category');
    $catStmt->bind_param('i', $studentId);
    $catStmt->execute();
    $categoryStats = $catStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $catStmt->close();

    $leaderboard = $conn->query(
        "SELECT s.full_name, AVG((q.score/NULLIF(q.total,0))*100) AS avg_pct, COUNT(*) AS attempts
         FROM quiz_scores q
         JOIN students s ON s.id = q.student_id
         GROUP BY q.student_id
         HAVING attempts >= 1
         ORDER BY avg_pct DESC, attempts DESC
         LIMIT 5"
    )->fetch_all(MYSQLI_ASSOC);

    $branchName = (string) ($student['branch'] ?? '');
    if ($branchName !== '') {
        $branchStmt = $conn->prepare(
            "SELECT s.full_name, AVG((q.score/NULLIF(q.total,0))*100) AS avg_pct, COUNT(*) AS attempts
             FROM quiz_scores q
             JOIN students s ON s.id = q.student_id
             WHERE s.branch = ?
             GROUP BY q.student_id
             HAVING attempts >= 1
             ORDER BY avg_pct DESC, attempts DESC
             LIMIT 5"
        );
        $branchStmt->bind_param('s', $branchName);
        $branchStmt->execute();
        $branchLeaderboard = $branchStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $branchStmt->close();
    }
}
$conn->close();

$questionBank = [
    'quant' => [],
    'logical' => [],
    'verbal' => [],
];

foreach ($rows as $row) {
    $category = strtolower((string) ($row['category'] ?? ''));
    if (!isset($questionBank[$category])) {
        continue;
    }
    $correct = strtoupper((string) ($row['correct_option'] ?? 'A'));
    $index = match ($correct) {
        'B' => 1,
        'C' => 2,
        'D' => 3,
        default => 0,
    };
    $questionBank[$category][] = [
        'q' => $row['question'] ?? '',
        'opts' => [$row['option_a'] ?? '', $row['option_b'] ?? '', $row['option_c'] ?? '', $row['option_d'] ?? ''],
        'ans' => $index,
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quiz & Aptitude | CPMS</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    body { margin:0; background:linear-gradient(180deg,#f7fafc 0%, #eef6f2 100%); font-family: Arial, sans-serif; }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 28px 18px 60px; }
    .header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; }
    .header h1 { margin:0; font-size: 28px; font-family:'Nunito',sans-serif; }
    .stats { display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap:12px; margin-bottom:16px; }
    .stat-card, .card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:16px; transition: transform .2s ease, box-shadow .2s ease; }
    .stat-card strong { display:block; font-size:22px; color:#1a202c; margin-bottom:4px; }
    .stat-card span { font-size:12px; color:#718096; }
    .grid, .recent { display:grid; gap:12px; }
    .grid { grid-template-columns: repeat(3, minmax(0,1fr)); }
    .recent { grid-template-columns: minmax(0,2fr) minmax(0,1fr); margin-top:16px; }
    .card h3 { margin:0 0 6px; font-size:15px; }
    .pill, .badge-level, .trophy { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:4px 10px; font-size:11px; font-weight:700; }
    .pill { background:#e6f4ef; color:#2d9e75; }
    .badge-level { background:#f3e8ff; color:#6b46c1; }
    .trophy { background:#e6f4ef; color:#2d9e75; }
    .trophy.gold { background:#fef3c7; color:#92400e; }
    .trophy.silver { background:#eef2f6; color:#475569; }
    .trophy.bronze { background:#fde8d6; color:#9a3412; }
    .trophy-icon { width:16px; height:16px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:10px; font-weight:900; background:#fff; }
    .row { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #eef2f6; font-size:12px; }
    .row:last-child { border-bottom:none; }
    .bar { height:6px; background:#eef2f6; border-radius:999px; overflow:hidden; }
    .bar span { display:block; height:100%; background:#2d9e75; }
    .rank-badge { width:18px; height:18px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:10px; font-weight:800; margin-right:8px; }
    .rank-gold { background:#f59e0b; color:#fff; }
    .rank-silver { background:#94a3b8; color:#fff; }
    .rank-bronze { background:#f97316; color:#fff; }
    .glow { position: relative; overflow: hidden; }
    .glow::after { content:''; position:absolute; top:-50%; left:-50%; width:200%; height:200%; background: radial-gradient(circle, rgba(45,158,117,0.15) 0%, rgba(255,255,255,0) 55%); opacity:.6; animation: pulse 3.5s infinite; pointer-events:none; }
    .stat-card:hover, .card:hover { transform: translateY(-3px); box-shadow:0 10px 20px rgba(16,24,40,0.08); }
    @keyframes pulse { 0%,100% { transform: scale(0.9); } 50% { transform: scale(1.05); } }
    .modal-overlay { position:fixed; inset:0; background:rgba(15,23,42,0.58); display:none; align-items:center; justify-content:center; padding:18px; z-index:999; }
    .modal-overlay.open { display:flex; }
    .modal { background:#fff; border-radius:18px; width:min(100%, 560px); padding:22px; box-shadow:0 24px 70px rgba(15,23,42,0.25); }
    .modal-header { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:10px; }
    .quiz-timer { font-size:13px; font-weight:700; color:#0f6e56; margin-bottom:8px; }
    .quiz-timer.urgent { color:#c53030; }
    .quiz-progress-bar { background:#e5f1ec; border-radius:999px; overflow:hidden; height:10px; margin-bottom:14px; }
    .quiz-progress-fill { height:100%; width:0%; background:linear-gradient(90deg,#1d9e75,#54c2a1); transition:width .25s ease; }
    .quiz-question { font-size:15px; font-weight:700; color:#1f2937; margin-bottom:12px; line-height:1.6; }
    .quiz-options { display:grid; gap:10px; }
    .quiz-option { border:1px solid #dbe7e2; background:#fff; color:#1f2937; border-radius:12px; padding:12px 14px; text-align:left; font-size:13px; cursor:pointer; transition:all .2s ease; }
    .quiz-option:hover { border-color:#1d9e75; background:#eef8f4; }
    .quiz-option.correct { background:#e7f8f1; border-color:#1d9e75; color:#0f6e56; font-weight:700; }
    .quiz-option.wrong { background:#fff1f1; border-color:#e53e3e; color:#c53030; font-weight:700; }
    @media (max-width: 900px) {
      .grid, .stats, .recent { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <h1>Quiz & Aptitude</h1>
      <div>
        <a class="btn btn-secondary" href="student-dashboard.php">Back to Dashboard</a>
      </div>
    </div>

    <div class="stats">
      <div class="stat-card"><strong><?php echo (int) $stats['attempts']; ?></strong><span>Attempts Completed</span></div>
      <div class="stat-card"><strong><?php echo (int) $stats['avg_score']; ?>%</strong><span>Average Score</span></div>
      <div class="stat-card"><strong><?php echo (int) $stats['best_score']; ?>%</strong><span>Best Score</span></div>
    </div>

    <div style="display:flex;align-items:center;gap:10px;margin:-4px 0 16px;flex-wrap:wrap;">
      <span class="badge-level">Level: <?php echo htmlspecialchars($stats['level']); ?></span>
      <span class="pill">XP <?php echo (int) $stats['xp']; ?></span>
      <span class="pill">Streak <?php echo (int) $stats['streak']; ?> days</span>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
      <?php if ($stats['streak'] >= 14): ?>
        <span class="trophy gold"><span class="trophy-icon">🏆</span>Streak Trophy • Gold</span>
      <?php elseif ($stats['streak'] >= 7): ?>
        <span class="trophy silver"><span class="trophy-icon">🥈</span>Streak Trophy • Silver</span>
      <?php elseif ($stats['streak'] >= 3): ?>
        <span class="trophy bronze"><span class="trophy-icon">🥉</span>Streak Trophy • Bronze</span>
      <?php else: ?>
        <span class="trophy"><span class="trophy-icon">⭐</span>Streak Trophy • In Progress</span>
      <?php endif; ?>
    </div>

    <div class="grid">
      <?php foreach([
        ['quant','Quantitative Aptitude','Numbers, percentages, speed'],
        ['logical','Logical Reasoning','Patterns, series, puzzles'],
        ['verbal','Verbal Ability','Grammar, vocabulary, reading']
      ] as [$cat,$name,$desc]): ?>
      <div class="card glow">
        <h3><?= htmlspecialchars($name) ?></h3>
        <p class="muted"><?= htmlspecialchars($desc) ?></p>
        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:12px;">
          <?php foreach([1=>'Easy',2=>'Medium',3=>'Hard',4=>'V.Hard',5=>'Extreme'] as $lvl=>$lname): ?>
          <button class="btn btn-sm"
            style="background:<?= ['#e1f5ee','#fff3e2','#ffe0e0','#f3e8ff','#1D9E75'][$lvl-1] ?>;
                   color:<?= ['#0F6E56','#a86114','#c00','#6b46c1','#fff'][$lvl-1] ?>;
                   border:1px solid <?= ['#9FE1CB','#FAC775','#f09595','#c4b5fd','#0F6E56'][$lvl-1] ?>;
                   border-radius:8px;padding:4px 10px;cursor:pointer;font-size:11px;font-weight:600;"
            onclick="startQuiz('<?= htmlspecialchars($cat) ?>', <?= (int) $lvl ?>)">
            L<?= (int) $lvl ?>: <?= htmlspecialchars($lname) ?>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="recent">
      <div class="card">
        <h3>Recent Attempts</h3>
        <?php if (empty($recentScores)): ?>
          <div class="muted" style="padding:8px 0;">No attempts yet.</div>
        <?php else: ?>
          <?php foreach ($recentScores as $scoreRow): ?>
            <?php $pct = ($scoreRow['total'] ?? 0) > 0 ? round(((int) $scoreRow['score'] / (int) $scoreRow['total']) * 100) : 0; ?>
            <div class="row">
              <span><?php echo htmlspecialchars(ucfirst((string) ($scoreRow['category'] ?? ''))); ?> • <?php echo htmlspecialchars((string) $scoreRow['date']); ?></span>
              <span class="pill"><?php echo (int) $pct; ?>%</span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="card">
        <h3>Category Progress</h3>
        <?php if (empty($categoryStats)): ?>
          <div class="muted" style="padding:8px 0;">No data yet.</div>
        <?php else: ?>
          <?php foreach ($categoryStats as $row): ?>
            <?php $avg = (int) round((float) ($row['avg_pct'] ?? 0)); ?>
            <div style="margin-bottom:10px;">
              <div class="row" style="border-bottom:none;padding:4px 0;"><span><?php echo htmlspecialchars(ucfirst((string) $row['category'])); ?></span><span><?php echo $avg; ?>%</span></div>
              <div class="bar"><span style="width:<?php echo $avg; ?>%;"></span></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="recent" style="margin-top:16px;">
      <div class="card">
        <h3>Leaderboard (Overall)</h3>
        <?php if (empty($leaderboard)): ?>
          <div class="muted" style="padding:8px 0;">No leaderboard data yet.</div>
        <?php else: ?>
          <?php foreach ($leaderboard as $index => $row): ?>
            <div class="row">
              <span>
                <?php if ($index === 0): ?><span class="rank-badge rank-gold">1</span>
                <?php elseif ($index === 1): ?><span class="rank-badge rank-silver">2</span>
                <?php elseif ($index === 2): ?><span class="rank-badge rank-bronze">3</span>
                <?php else: ?><span class="rank-badge" style="background:#e2e8f0;color:#475569;"><?php echo $index + 1; ?></span><?php endif; ?>
                <?php echo htmlspecialchars($row['full_name'] ?? 'Student'); ?>
              </span>
              <span class="pill"><?php echo (int) round((float) ($row['avg_pct'] ?? 0)); ?>%</span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="card">
        <h3>Leaderboard (My Branch)</h3>
        <?php if (empty($branchLeaderboard)): ?>
          <div class="muted" style="padding:8px 0;">No branch leaderboard data yet.</div>
        <?php else: ?>
          <?php foreach ($branchLeaderboard as $index => $row): ?>
            <div class="row">
              <span>
                <?php if ($index === 0): ?><span class="rank-badge rank-gold">1</span>
                <?php elseif ($index === 1): ?><span class="rank-badge rank-silver">2</span>
                <?php elseif ($index === 2): ?><span class="rank-badge rank-bronze">3</span>
                <?php else: ?><span class="rank-badge" style="background:#e2e8f0;color:#475569;"><?php echo $index + 1; ?></span><?php endif; ?>
                <?php echo htmlspecialchars($row['full_name'] ?? 'Student'); ?>
              </span>
              <span class="pill"><?php echo (int) round((float) ($row['avg_pct'] ?? 0)); ?>%</span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="modal-overlay" id="quizModal">
    <div class="modal">
      <div class="modal-header">
        <h3 id="quizCategoryTitle">Quiz</h3>
        <button class="btn btn-outline-pink" onclick="closeModal('quizModal');resetQuizUI()">Close</button>
      </div>
      <div class="quiz-timer" id="quizTimer">⏱ 60s</div>
      <div class="quiz-progress-bar"><div class="quiz-progress-fill" id="quizProgressFill"></div></div>
      <div class="quiz-question" id="quizQuestion"></div>
      <div class="quiz-options" id="quizOptions"></div>
      <div class="muted" id="quizCounter" style="margin-top:8px;"></div>
      <div id="quizResult" style="display:none;margin-top:16px;"></div>
    </div>
  </div>

  <script>
    window.quizBank = <?php echo json_encode($questionBank, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  </script>
  <script src="js/main.js"></script>
  <script src="js/quiz.js"></script>
</body>
</html>
