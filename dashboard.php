<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

include 'MMheader.php';

$user_id = (int)$_SESSION['user_id'];

function getDashboardData(PDO $pdo, int $user_id): array {
    $data = ['profile' => null, 'insights' => null, 'jobs' => []];

    $stmt = $pdo->prepare("SELECT user_name, user_email, user_phone, user_gender, user_education, user_exp FROM user WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $data['profile'] = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT attempt_id, test_type FROM quiz_attempt WHERE user_id = ? AND completed_indicator = 1 ORDER BY attempt_time DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $attempt = $stmt->fetch();

    if ($attempt) {
        $attempt_id = (int)$attempt['attempt_id'];
        $test_type  = $attempt['test_type'] ?? 'quick';
        $insights   = ['personality' => '', 'drivers' => [], 'industries' => []];

        $mbti_config = [
            ['char' => 'E', 'alt_char' => 'I'],
            ['char' => 'S', 'alt_char' => 'N'],
            ['char' => 'T', 'alt_char' => 'F'],
            ['char' => 'J', 'alt_char' => 'P'],
        ];

        $personality = '';
        for ($i = 0; $i < 4; $i++) {
            if ($test_type == 'quick') {
                $start = 2 + ($i * 5);
                $end   = 6 + ($i * 5);
                $s = $pdo->prepare("SELECT SUM(quiz_answer) FROM quiz_answer WHERE attempt_id = ? AND quiz_question BETWEEN ? AND ?");
                $s->execute([$attempt_id, $start, $end]);
                $score = $s->fetchColumn() ?? 0;
                $personality .= ($score > 7.5) ? $mbti_config[$i]['char'] : $mbti_config[$i]['alt_char'];
            } else {
                $q_ids = [];
                if ($i == 0) {
                    for ($j = 2; $j <= 64; $j += 7) { $q_ids[] = $j; }
                } else {
                    for ($j = ($i * 2) + 2; $j <= 64; $j += 7) { $q_ids[] = $j; }
                    for ($j = ($i * 2) + 1; $j <= 64; $j += 7) { $q_ids[] = $j; }
                    $q_ids[] = $i + 64;
                }
                $q_list  = implode(',', $q_ids);
                $count_a = $pdo->query("SELECT COUNT(*) FROM quiz_answer WHERE attempt_id = $attempt_id AND quiz_question IN ($q_list) AND quiz_answer = 1")->fetchColumn();
                $count_b = $pdo->query("SELECT COUNT(*) FROM quiz_answer WHERE attempt_id = $attempt_id AND quiz_question IN ($q_list) AND quiz_answer = 2")->fetchColumn();
                $personality .= ($count_a > $count_b) ? $mbti_config[$i]['char'] : $mbti_config[$i]['alt_char'];
            }
        }
        $insights['personality'] = $personality;

        $driver_names        = ['Competition', 'Freedom', 'Management', 'Life Balance', 'Organisation Membership', 'Expertise', 'Learning', 'Entrepreneurship'];
        $driver_start_offset = ($test_type == 'advanced') ? 68 : 22;
        $driver_scores       = [];
        foreach ($driver_names as $idx => $name) {
            $start = $driver_start_offset + ($idx * 3);
            $end   = $start + 2;
            $s = $pdo->prepare("SELECT SUM(quiz_answer) FROM quiz_answer WHERE attempt_id = ? AND quiz_question BETWEEN ? AND ?");
            $s->execute([$attempt_id, $start, $end]);
            $driver_scores[] = ['name' => $name, 'score' => $s->fetchColumn() ?? 0];
        }
        usort($driver_scores, function($a, $b) { return $b['score'] <=> $a['score']; });
        $insights['drivers'] = array_slice($driver_scores, 0, 3);

        $industries_master = [
            1  => "Technology & Digital",
            2  => "Healthcare & Science",
            3  => "Creative Arts & Design",
            4  => "Business, Finance & Law",
            5  => "Energy, Oil & Gas",
            6  => "Manufacturing & Industrial",
            7  => "Real Estate & Construction",
            8  => "Retail & E-commerce",
            9  => "Agriculture & Food Production",
            10 => "Transportation & Logistics",
            11 => "Education & Knowledge Economy",
            12 => "Hospitality, Tourism & Leisure",
            13 => "Utilities & Environmental Services",
            14 => "Media, Information & Telecommunications",
            15 => "Chemicals & Mining"
        ];
        $s = $pdo->prepare("SELECT DISTINCT quiz_answer FROM quiz_answer WHERE attempt_id = ? AND quiz_question = 1");
        $s->execute([$attempt_id]);
        foreach ($s->fetchAll() as $row) {
            $val = (int)$row['quiz_answer'];
            if (isset($industries_master[$val])) {
                $insights['industries'][] = $industries_master[$val];
            }
        }

        $data['insights'] = $insights;
    }

    $stmt = $pdo->prepare("
        SELECT
            jo.offer_id,
            jo.job_type,
            j.job_name,
            j.job_description,
            c.company_name,
            c.company_email,
            c.company_location,
            c.company_website,
            GROUP_CONCAT(DISTINCT i.industry ORDER BY i.industry SEPARATOR ', ') AS industries
        FROM user_interested ui
        JOIN job_offer jo ON ui.offer_id = jo.offer_id
        JOIN job j ON jo.job_id = j.job_id
        JOIN company c ON jo.company_id = c.company_id
        LEFT JOIN job_industry ji ON j.job_id = ji.job_id
        LEFT JOIN industry i ON ji.ind_id = i.ind_id
        WHERE ui.user_id = ?
        GROUP BY jo.offer_id, jo.job_type, j.job_name, j.job_description, c.company_name, c.company_email, c.company_location, c.company_website
    ");
    $stmt->execute([$user_id]);
    $data['jobs'] = $stmt->fetchAll();

    return $data;
}

$dashboard = getDashboardData($pdo, $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – ModuleMap</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:          #C9AD93;
            --card-bg:     #C5C6C7;
            --card-border: #C5C6C7;
            --accent:      #3B2F2A;
            --text:        #333333;
            --muted:       #666666;
            --radius:      18px;
            --radius-sm:   10px;
            --shadow:      0 4px 16px rgba(0,0,0,0.12);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding-bottom: 80px;
        }

        .page-container {padding: 40px 60px;}

        .page-title {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 4px;
        }

        .page-subtitle {
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 24px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 20px;
            align-items: start;
        }

        .left-col {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow);
            border: 1.5px solid var(--card-border);
        }

        .profile-card {
            display: flex;
            align-items: center;
            gap: 24px;
            border: none;
            background: transparent;
            box-shadow: none;
            padding: 0 0 20px 0;
            margin: 0 auto;
        }

        .profile-avatar {
            width: 200px;
            height: 200px;
            min-width: 200px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid rgba(0,0,0,0.15);
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-info { flex: 1; }

        .profile-name {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 10px;
        }

        .profile-rows {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .profile-row {
            display: flex;
            align-items: center;
            font-size: 13px;
            color: var(--text);
        }

        .profile-row .p-label {
            font-weight: 700;
            min-width: 160px;
        }

        .profile-row .p-value {
            color: var(--muted);
        }

        .insights-card {
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }

        .insight-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            font-size: 14px;
        }

        .insight-row:last-of-type { border-bottom: none; }

        .insight-label {
            min-width: 160px;
            font-weight: 600;
            color: var(--text);
        }

        .insight-colon { color: var(--muted); margin-right: 8px; }

        .insight-value {
            font-weight: 700;
            font-size: 15px;
            color: #1a1a1a;
            letter-spacing: 1px;
        }

        .drivers-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .driver-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #1a1a1a;
        }

        .rank-circle {
            width: 22px;
            height: 22px;
            min-width: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: #444;
        }

        .rank-1 { background: #f1e031; }
        .rank-2 { background: #b1c6d8; }
        .rank-3 { background: #cc7a2b; }

        .industries-list {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .industry-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #1a1a1a;
        }

        .industry-dot {
            width: 6px;
            height: 6px;
            min-width: 6px;
            border-radius: 50%;
            background: #1a1a1a;
        }

        .no-attempt-card {
            text-align: center;
            padding: 32px 20px;
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }

        .no-attempt-card p {
            font-size: 16px;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 20px;
        }

        .btn-dark {
            display: inline-block;
            padding: 11px 28px;
            background: #1a1a1a;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-dark:hover { background: #333; }

        .show-more-wrap {
            margin-top: 16px;
            text-align: center;
        }

        .fav-card {
            display: flex;
            flex-direction: column;
            min-height: 523px;
        }

        .fav-card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(0,0,0,0.12);
            margin-bottom: 16px;
        }

        .fav-header-icon {
            width: 28px;
            height: 28px;
            object-fit: contain;
            opacity: 0.7;
        }

        .fav-header-title {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .fav-jobs-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex: 1;
        }

        .job-card {
            background: rgba(255,255,255,0.46);
            border-radius: var(--radius-sm);
            padding: 14px 16px;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
            border: 1px solid rgba(0,0,0,0.06);
        }

        .job-card:hover {
            background: rgba(255,255,255,0.65);
            transform: translateY(-2px);
        }

        .job-card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .job-name {
            font-weight: 700;
            font-size: 16px;
            color: #1a1a1a;
        }

        .job-company {
            font-size: 13px;
            color: var(--muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-top: 2px;
        }

        .fav-star {
            width: 18px;
            height: 18px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .job-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .job-meta-item {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
            color: var(--muted);
        }

        .meta-icon {
            width: 15px;
            height: 15px;
            object-fit: contain;
            opacity: 0.55;
            flex-shrink: 0;
        }

        .no-fav-msg {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 20px;
        }

        .no-fav-msg p {
            font-size: 15px;
            font-weight: 600;
            color: var(--muted);
            line-height: 1.6;
        }

        .seek-btn-wrap {
            margin-top: 16px;
            text-align: center;
        }

        .flash {
            margin-top: 16px;
            background: rgba(255,255,255,0.55);
            padding: 12px 14px;
            border-radius: 12px;
            color: #5a4135;
            opacity: 1;
            transition: opacity 0.6s ease;
        }

        .flash.hide { opacity: 0; }

        @media (max-width: 900px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .no-attempt-card { max-width: 100%; }
            .insights-card { max-width: 100%; }
            .fav-card { min-height: 0px; }
        }

        @media (max-width: 600px) {
            .page-container { padding: 20px 16px; }
            .profile-card { flex-direction: column; text-align: center; }
            .profile-avatar { width: 120px; height: 120px; min-width: 120px; margin-bottom: 10px; }
            .profile-row { justify-content: flex-start; display: flex; }
            .profile-row .p-label { min-width: 100px; text-align: left; margin-right: 6px; }
            .insight-label { min-width: 110px; }
        }
    </style>
</head>
<body>

<div class="page-container">

    <p class="page-title">Dashboard</p>
    <p class="page-subtitle">View Profile and Summarised Insights</p>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="flash" id="flashMessage"><?= htmlspecialchars($_SESSION['flash_message']) ?></div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>

    <div class="dashboard-grid">

        <div class="left-col">

            <div class="card profile-card">
                <div class="profile-avatar">
                    <img src="images/<?= ($dashboard['profile']['user_gender'] ?? '') === 'Female' ? 'female.png' : 'male.png' ?>" alt="Profile">
                </div>
                <div class="profile-info">
                    <div class="profile-name"><?= htmlspecialchars($dashboard['profile']['user_name'] ?? '') ?></div>
                    <div class="profile-rows">
                        <div class="profile-row">
                            <span class="p-label">Email</span>
                            <span class="p-value">: <?= htmlspecialchars($dashboard['profile']['user_email'] ?? '') ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="p-label">Phone Number</span>
                            <span class="p-value">: <?= htmlspecialchars($dashboard['profile']['user_phone'] ?? '') ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="p-label">Education Level</span>
                            <span class="p-value">: <?= htmlspecialchars($dashboard['profile']['user_education'] ?? '') ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="p-label">Professional Experience</span>
                            <span class="p-value">: <?= htmlspecialchars($dashboard['profile']['user_exp'] ?? '') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($dashboard['insights']): ?>
            <div class="card insights-card">
                <div class="insight-row">
                    <span class="insight-label">Personality</span>
                    <span class="insight-colon">:</span>
                    <span class="insight-value"><?= htmlspecialchars($dashboard['insights']['personality']) ?></span>
                </div>

                <div class="insight-row">
                    <span class="insight-label">Career Drivers</span>
                    <span class="insight-colon">:</span>
                    <div class="drivers-list">
                        <?php foreach ($dashboard['insights']['drivers'] as $idx => $driver): ?>
                        <div class="driver-item">
                            <div class="rank-circle rank-<?= $idx + 1 ?>"><?= $idx + 1 ?></div>
                            <?= htmlspecialchars($driver['name']) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="insight-row">
                    <span class="insight-label">Interested Industries</span>
                    <span class="insight-colon">:</span>
                    <div class="industries-list">
                        <?php foreach ($dashboard['insights']['industries'] as $industry): ?>
                        <div class="industry-item">
                            <div class="industry-dot"></div>
                            <?= htmlspecialchars($industry) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="show-more-wrap">
                    <a href="result.php" class="btn-dark">Show More</a>
                </div>
            </div>

            <?php else: ?>
            <div class="card no-attempt-card">
                <p>Nothing here yet, start your<br>first quiz attempt?</p>
                <a href="test.php" class="btn-dark">Start Quiz</a>
            </div>
            <?php endif; ?>

        </div>

        <div class="fav-card card">
            <div class="fav-card-header">
                <img src="images/job.png" class="fav-header-icon" alt="">
                <span class="fav-header-title">Favourited Jobs:</span>
            </div>

            <?php if (!empty($dashboard['jobs'])): ?>
                <div class="fav-jobs-list">
                    <?php foreach ($dashboard['jobs'] as $job): ?>
                    <a href="Job_Discovery.php?offer_id=<?= $job['offer_id'] ?>" class="job-link-wrapper" style="text-decoration: none; color: inherit;">
                        <div class="job-card">
                            <div class="job-card-top">
                                <div>
                                    <div class="job-name"><?= htmlspecialchars($job['job_name']) ?></div>
                                    <div class="job-company"><?= htmlspecialchars($job['company_name']) ?></div>
                                </div>
                                <form action="favourite.php" method="POST" style="margin: 0;" onclick="event.stopPropagation();">
                                    <input type="hidden" name="offer_id" value="<?= $job['offer_id'] ?>">
                                    <input type="hidden" name="redirect" value="dashboard.php">
                                    <button type="submit" style="background: none; border: none; padding: 0; cursor: pointer;">
                                        <img src="images/Fav.png" class="fav-star" alt="Unfavourite" title="Remove from Favourites">
                                    </button>
                                </form>
                            </div>
                            <div class="job-meta">
                                <div class="job-meta-item">
                                    <img src="images/job.png" class="meta-icon" alt="">
                                    <?= htmlspecialchars($job['job_type']) ?>
                                </div>
                                <div class="job-meta-item">
                                    <img src="images/mail.png" class="meta-icon" alt="">
                                    <?= htmlspecialchars($job['company_email']) ?>
                                </div>
                                <div class="job-meta-item">
                                    <img src="images/location.png" class="meta-icon" alt="">
                                    <?= htmlspecialchars($job['company_location']) ?>
                                </div>
                                <?php if ($job['industries']): ?>
                                <div class="job-meta-item">
                                    <img src="images/industry.png" class="meta-icon" alt="">
                                    <?= htmlspecialchars($job['industries']) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                <div class="no-fav-msg">
                    <p>Seek for interested jobs<br>and star it to access<br>here</p>
                </div>
            <?php endif; ?>

            <div class="seek-btn-wrap">
                <a href="Job_Discovery.php" class="btn-dark">Seek For Jobs</a>
            </div>
        </div>

    </div>
</div>
<script>
    const flashMessage = document.getElementById('flashMessage');
    if (flashMessage) {
        setTimeout(function () { flashMessage.classList.add('hide'); }, 2000);
        setTimeout(function () { flashMessage.style.display = 'none'; }, 2600);
    }
</script>
</body>
</html>
