<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/admin_db.php';

$current_page = 'dashboard';

// ── Stat cards ────────────────────────────────────────────────
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM user")->fetchColumn();
$totalAttempts = $pdo->query("SELECT COUNT(*) FROM quiz_attempt")->fetchColumn();
$totalOffers   = $pdo->query("SELECT COUNT(*) FROM job_offer")->fetchColumn();
$totalCompanies= $pdo->query("SELECT COUNT(*) FROM company")->fetchColumn();

// ── Monthly quick tests (last 12 months) ─────────────────────
function monthlyTests(PDO $pdo, string $type): array {
    $rows = $pdo->prepare(
        "SELECT YEAR(attempt_time) yr, MONTH(attempt_time) mo, COUNT(*) cnt
         FROM quiz_attempt
         WHERE test_type = ? AND attempt_time >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
         GROUP BY yr, mo ORDER BY yr, mo"
    );
    $rows->execute([$type]);
    $labels = [];
    for ($i = 11; $i >= 0; $i--) {
        $labels[] = date('M Y', strtotime("-$i months"));
    }
    $map = [];
    foreach ($labels as $lbl) {
        $map[$lbl] = 0;
    }
    foreach ($rows->fetchAll() as $r) {
        $key = date('M Y', mktime(0,0,0,$r['mo'],1,$r['yr']));
        if (isset($map[$key])) $map[$key] = (int)$r['cnt'];
    }
    return ['labels' => array_keys($map), 'data' => array_values($map)];
}
$quickData    = monthlyTests($pdo, 'quick');
$advancedData = monthlyTests($pdo, 'advanced');

$attempts = $pdo->query(
    "SELECT attempt_id, test_type
     FROM quiz_attempt
     WHERE attempt_id IN (
         SELECT MAX(attempt_id)
         FROM quiz_attempt
         WHERE completed_indicator = 1
         GROUP BY user_id
     )"
)->fetchAll();

// ── MBTI distribution ─────────────────────────────────────────
$mbtiConfig = [
    ['char' => 'E', 'alt' => 'I'],
    ['char' => 'S', 'alt' => 'N'],
    ['char' => 'T', 'alt' => 'F'],
    ['char' => 'J', 'alt' => 'P'],
];
$allTypes = array_keys(array_flip([
    'ISTJ','ISFJ','INFJ','INTJ','ISTP','ISFP','INFP','INTP',
    'ESTP','ESFP','ENFP','ENTP','ESTJ','ESFJ','ENFJ','ENTJ'
]));
$mbtiCountMap = array_fill_keys($allTypes, 0);

foreach ($attempts as $attempt) {
    $aid  = (int)$attempt['attempt_id'];
    $type = $attempt['test_type'] ?? 'quick';
    $type_str = '';

    for ($i = 0; $i < 4; $i++) {
        if ($type === 'quick') {
            $start = 2 + ($i * 5);
            $end   = 6 + ($i * 5);
            $s = $pdo->prepare(
                "SELECT SUM(quiz_answer) FROM quiz_answer
                 WHERE attempt_id = ? AND quiz_question BETWEEN ? AND ?"
            );
            $s->execute([$aid, $start, $end]);
            $score = (float)($s->fetchColumn() ?? 0);
            $type_str .= ($score > 7.5) ? $mbtiConfig[$i]['char'] : $mbtiConfig[$i]['alt'];
        } else {
            $q_ids = [];
            if ($i === 0) {
                for ($j = 2; $j <= 64; $j += 7) { $q_ids[] = $j; }
            } else {
                for ($j = ($i * 2) + 2; $j <= 64; $j += 7) { $q_ids[] = $j; }
                for ($j = ($i * 2) + 1; $j <= 64; $j += 7) { $q_ids[] = $j; }
                $q_ids[] = $i + 64;
            }
            $q_list  = implode(',', array_map('intval', $q_ids));
            $count_a = (int)$pdo->query(
                "SELECT COUNT(*) FROM quiz_answer
                 WHERE attempt_id = $aid AND quiz_question IN ($q_list) AND quiz_answer = 1"
            )->fetchColumn();
            $count_b = (int)$pdo->query(
                "SELECT COUNT(*) FROM quiz_answer
                 WHERE attempt_id = $aid AND quiz_question IN ($q_list) AND quiz_answer = 2"
            )->fetchColumn();
            $type_str .= ($count_a >= $count_b) ? $mbtiConfig[$i]['char'] : $mbtiConfig[$i]['alt'];
        }
    }

    if (isset($mbtiCountMap[$type_str])) {
        $mbtiCountMap[$type_str]++;
    }
}
$mbtiLabels = array_keys($mbtiCountMap);
$mbtiCounts = array_values($mbtiCountMap);

// ── Career driver distribution ────────────────────────────────
$driverNames = [
    'Competition', 'Freedom', 'Management', 'Life Balance',
    'Organisation Membership', 'Expertise', 'Learning', 'Entrepreneurship'
];
$driverLabels = $driverNames;
$driverCountMap = array_fill_keys($driverNames, 0);

foreach ($attempts as $attempt) {
    $aid  = (int)$attempt['attempt_id'];
    $type = $attempt['test_type'] ?? 'quick';
    $driver_start_offset = ($type === 'advanced') ? 68 : 22;

    $scores = [];
    foreach ($driverNames as $idx => $name) {
        $start = $driver_start_offset + ($idx * 3);
        $end   = $start + 2;
        $s = $pdo->prepare(
            "SELECT SUM(quiz_answer) FROM quiz_answer
             WHERE attempt_id = ? AND quiz_question BETWEEN ? AND ?"
        );
        $s->execute([$aid, $start, $end]);
        $scores[$name] = (float)($s->fetchColumn() ?? 0);
    }
    arsort($scores);
    $topThree = array_slice(array_keys($scores), 0, 3);
    foreach ($topThree as $driverName) {
        if (isset($driverCountMap[$driverName])) {
            $driverCountMap[$driverName]++;
        }
    }
}
$driverLabels = array_keys($driverCountMap);
$driverCounts = array_values($driverCountMap);

// ── Monthly delta ─────────────────────────────────────────────
$attemptsThisMonth = $pdo->query(
    "SELECT COUNT(*) FROM quiz_attempt WHERE MONTH(attempt_time)=MONTH(NOW()) AND YEAR(attempt_time)=YEAR(NOW())"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard – ModuleMap Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    :root{--bg-page:#C4A882;--bg-card:#D4C9BD;--nav:#3B2F2A;--accent:#111;--muted:#555;--font:'DM Sans',sans-serif;}
    body{font-family:var(--font);background:var(--bg-page);min-height:100vh;display:flex;flex-direction:column;}
    .content{flex:1;padding:32px 36px;max-width:1300px;width:100%;margin:0 auto;}
    .welcome{background:var(--nav);border-radius:16px;padding:22px 28px;margin-bottom:28px;display:flex;align-items:center;gap:16px;}.w-text h2{color:#fff;font-size:19px;font-weight:700;margin-bottom:3px;}
    .w-text p{color:rgba(255,255,255,.6);font-size:13px;}
    .stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
    .stat-card{background:var(--bg-card);border-radius:16px;padding:20px 22px;box-shadow:0 2px 8px rgba(0,0,0,.08);}
    .s-val{font-size:30px;font-weight:700;line-height:1;}
    .s-lbl{font-size:13px;color:var(--muted);margin-top:4px;}
    .s-delta{font-size:12px;font-weight:600;color:#166534;margin-top:4px;}
    .chart-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
    .chart-card{background:var(--bg-card);border-radius:16px;padding:22px 24px;box-shadow:0 2px 8px rgba(0,0,0,.08);}
    .chart-title{font-size:15px;font-weight:700;margin-bottom:14px;}
    .chart-note{font-size:11px;color:var(--muted);margin-top:8px;font-style:italic;}

.chart-card {
    background: var(--bg-card);
    border-radius: 16px;
    padding: 22px 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,.08);
    overflow: hidden; 
}

.chart-scroll {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
}

.chart-wrapper {
    position: relative;
    height: 220px; 
    width: 100%;
}

    @media(max-width:900px){
      .stat-grid{grid-template-columns:1fr 1fr;}
      .chart-grid{grid-template-columns:1fr;}
    }

    @media(max-width:768px){
      body{padding-bottom:70px;}

      .content{padding:16px 14px;}

      .welcome{padding:14px 16px;gap:12px;margin-bottom:16px;}
      .w-text h2{font-size:15px;}
      .w-text p{font-size:11px;}

      .stat-grid{grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;}
      .stat-card{padding:14px 12px;}
      .s-val{font-size:22px;}
      .s-lbl{font-size:11px;}
      .s-delta{font-size:10px;}

      .chart-grid{grid-template-columns:1fr;gap:12px;}
      .chart-card{padding:16px 14px;}
      .chart-title{font-size:13px;margin-bottom:10px;}
      .chart-note{font-size:10px;}

.   chart-scroll {
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
    }

.chart-wrapper {
        min-width: 700px;
        height: 320px;
    }

    .chart-wrapper canvas {
        width: 100% !important;
        height: 100% !important;
    }
    }

    @media(max-width:420px){
      .w-text h2{font-size:14px;}
      .s-val{font-size:20px;}
    }
  </style>
</head>
<body>
<?php include __DIR__ . '/MMheader.php'; ?>
<div class="content">
  <div class="welcome">
    <div class="w-text">
      <h2>Welcome back, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?>!</h2>
      <p>Here's what's happening in ModuleMap today &nbsp;·&nbsp; <?= date('l, j F Y') ?></p>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="s-val"><?= number_format($totalUsers) ?></div>
      <div class="s-lbl">Total Registered Users</div>
    </div>
    <div class="stat-card">
      <div class="s-val"><?= number_format($totalAttempts) ?></div>
      <div class="s-lbl">Total Test Attempts</div>
      <div class="s-delta">↑ <?= $attemptsThisMonth ?> this month</div>
    </div>
    <div class="stat-card">
      <div class="s-val"><?= number_format($totalOffers) ?></div>
      <div class="s-lbl">Active Job Offers</div>
    </div>
    <div class="stat-card">
      <div class="s-val"><?= number_format($totalCompanies) ?></div>
      <div class="s-lbl">Registered Companies</div>
    </div>
  </div>

  <div class="chart-grid">
    <div class="chart-card">
      <div class="chart-title">Quick Tests Taken per Month</div>
      <div class="chart-scroll"><div class="chart-wrapper"><canvas id="chartQuick"></canvas></div></div>
    </div>
    <div class="chart-card">
      <div class="chart-title">Advanced Tests Taken per Month</div>
      <div class="chart-scroll"><div class="chart-wrapper"><canvas id="chartAdv"></canvas></div></div>
    </div>
    <div class="chart-card">
      <div class="chart-title">User Personality Distribution (16 Types)</div>
      <div class="chart-scroll"><div class="chart-wrapper"><canvas id="chartMBTI"></canvas></div></div>

    </div>
    <div class="chart-card">
      <div class="chart-title">Career Driver Frequency (8 Drivers)</div>
      <div class="chart-scroll"><div class="chart-wrapper"><canvas id="chartDrivers"></canvas></div></div>

    </div>
  </div>
</div>

<script>
const NAV  = '#3B2F2A';
const TAN  = '#C4A882';
const RED  = '#8B1A1A';

const quickLabels  = <?= json_encode($quickData['labels']) ?>;
const quickData_   = <?= json_encode($quickData['data']) ?>;
const advLabels    = <?= json_encode($advancedData['labels']) ?>;
const advData_     = <?= json_encode($advancedData['data']) ?>;
const mbtiLabels   = <?= json_encode($mbtiLabels) ?>;
const mbtiData_    = <?= json_encode($mbtiCounts) ?>;
const driverLabels = <?= json_encode($driverLabels) ?>;
const driverData_  = <?= json_encode($driverCounts) ?>;

const barOpts = (color) => ({
  responsive:true,
  maintainAspectRatio:false,
  plugins:{legend:{display:false}},
  scales:{
    y:{beginAtZero:true,grid:{color:'rgba(0,0,0,0.05)'},ticks:{font:{family:'DM Sans'}}},
    x:{grid:{display:false},ticks:{font:{family:'DM Sans',size:11}}}
  }
});

new Chart(document.getElementById('chartQuick'),{
  type:'bar',
  data:{labels:quickLabels,datasets:[{label:'Quick Tests',data:quickData_,backgroundColor:NAV,borderRadius:5}]},
  options:barOpts(NAV)
});
new Chart(document.getElementById('chartAdv'),{
  type:'bar',
  data:{labels:advLabels,datasets:[{label:'Advanced Tests',data:advData_,backgroundColor:RED,borderRadius:5}]},
  options:barOpts(RED)
});
new Chart(document.getElementById('chartMBTI'),{
  type:'bar',
  data:{labels:mbtiLabels,datasets:[{label:'Users',data:mbtiData_,backgroundColor:TAN,borderRadius:4}]},
  options:{
    responsive:true,
    maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{
      y:{beginAtZero:true,grid:{color:'rgba(0,0,0,0.05)'}},
      x:{grid:{display:false},ticks:{font:{family:'DM Sans',size:10}}}
    }
  }
});
new Chart(document.getElementById('chartDrivers'),{
  type:'bar',
  data:{labels:driverLabels,datasets:[{label:'Users',data:driverData_,backgroundColor:NAV,borderRadius:5}]},
  options:{
    responsive:true,
    maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{
      y:{beginAtZero:true,grid:{color:'rgba(0,0,0,0.05)'}},
      x:{grid:{display:false},ticks:{font:{family:'DM Sans',size:10}}}
    }
  }
});
</script>
</body>
</html>