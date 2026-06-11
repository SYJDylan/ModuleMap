<?php
session_start();
require_once __DIR__ . '/db.php';

$is_guest = isset($_SESSION['guest']) && !isset($_SESSION['user_id']);

if (!$is_guest && !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if ($is_guest) {

    $guest_att_id = isset($_GET['guest_att_id'])
        ? (int)$_GET['guest_att_id']
        : (int)($_SESSION['guest_att_id'] ?? 0);

    if ($guest_att_id <= 0) {
        header("Location: test.php");
        exit;
    }

    $check = $pdo->prepare(
        "SELECT guest_att_id FROM guest_attempt
         WHERE guest_att_id = ? AND completed_indicator = 1"
    );
    $check->execute([$guest_att_id]);
    if (!$check->fetch()) {
        header("Location: test.php");
        exit;
    }

} else {

    $user_id = (int)$_SESSION['user_id'];
    $check = $pdo->prepare("SELECT attempt_id FROM quiz_attempt WHERE user_id = ? AND completed_indicator = 1 LIMIT 1");
    $check->execute([$user_id]);
    if (!$check->fetch()) {
        header("Location: test.php");
        exit();
    }
}

include 'MMheader.php';

function getReportData(PDO $pdo, int $user_id, bool $is_guest = false, int $guest_att_id = 0): ?array {

    if ($is_guest) {
        $stmt = $pdo->prepare(
            "SELECT guest_att_id AS attempt_id, test_type
             FROM guest_attempt WHERE guest_att_id = ? AND completed_indicator = 1"
        );
        $stmt->execute([$guest_att_id]);
        $attempt = $stmt->fetch();
        if (!$attempt) return null;
        $attempt_id = (int)$attempt['attempt_id'];
        $test_type  = $attempt['test_type'] ?? 'quick';
        $answer_table      = 'guest_answer';
        $attempt_id_column = 'guest_att_id';
    } else {
        $stmt = $pdo->prepare(
            "SELECT attempt_id, test_type FROM quiz_attempt
             WHERE user_id = ? AND completed_indicator = 1
             ORDER BY attempt_time DESC LIMIT 1"
        );
        $stmt->execute([$user_id]);
        $attempt = $stmt->fetch();
        if (!$attempt) return null;
        $attempt_id = (int)$attempt['attempt_id'];
        $test_type  = $attempt['test_type'] ?? 'quick';
        $answer_table      = 'quiz_answer';
        $attempt_id_column = 'attempt_id';
    }

    $data = ['mbti' => [], 'drivers' => [], 'industries' => [], 'jobs' => [], 'full_type' => ''];

    // 1. Industry Domains
    $industries_master = [
        1  => ["name" => "Technology & Digital",                      "desc" => "Focuses on the development of intangible assets like software and data, relying on algorithms and the network effect."],
        2  => ["name" => "Healthcare & Science",                      "desc" => "Provides goods and services to treat patients, divided into healthcare equipment and life sciences."],
        3  => ["name" => "Creative Arts & Design",                    "desc" => "Generates wealth through intellectual property in diverse fields like fashion, film, music, and design."],
        4  => ["name" => "Business, Finance & Law",                   "desc" => "Manages the flow of capital and the legal frameworks that govern corporate performance."],
        5  => ["name" => "Energy, Oil & Gas",                         "desc" => "Covers the lifecycle of energy production, including extraction, distribution, and renewable sources."],
        6  => ["name" => "Manufacturing & Industrial",                 "desc" => "Involves the systematic transformation of raw materials into finished products using machinery and labor."],
        7  => ["name" => "Real Estate & Construction",                 "desc" => "Focuses on buying, selling, leasing, and managing residential, commercial, and industrial property."],
        8  => ["name" => "Retail & E-commerce",                       "desc" => "Involves the sale of products directly to consumers via physical or online platforms."],
        9  => ["name" => "Agriculture & Food Production",              "desc" => "Satisfies the human need for food through farming, fisheries, and complex global supply chains."],
        10 => ["name" => "Transportation & Logistics",                 "desc" => "The physical movement of goods and the strategic management of warehousing and inventory."],
        11 => ["name" => "Education & Knowledge Economy",              "desc" => "Driven by knowledge-intensive activities where human capital and innovation are the primary value."],
        12 => ["name" => "Hospitality, Tourism & Leisure",             "desc" => "Focuses on providing guest services, hotels, travel, and event management."],
        13 => ["name" => "Utilities & Environmental Services",         "desc" => "Provides essential public services like water and power, alongside waste management services."],
        14 => ["name" => "Media, Information & Telecommunications",    "desc" => "Manages content distribution and the infrastructure required for global communication."],
        15 => ["name" => "Chemicals & Mining",                        "desc" => "Converts minerals and oil into industrial products and extracts raw materials from the earth."]
    ];

    $stmt = $pdo->prepare("SELECT DISTINCT quiz_answer FROM $answer_table WHERE $attempt_id_column = ? AND quiz_question = 1");
    $stmt->execute([$attempt_id]);
    $selected_industry_ids = [];
    foreach ($stmt->fetchAll() as $row) {
        $val = (int)$row['quiz_answer'];
        if (isset($industries_master[$val])) {
            $data['industries'][]   = $industries_master[$val];
            $selected_industry_ids[] = $val;
        }
    }

    // 2. Personality Elements
    $mbti_config = [
        ['label' => 'Extraversion', 'char' => 'E', 'color' => '#2D89EF', 'desc' => 'Outwardly focused. You prefer being talkative, working in fast-paced environments, and being the center of attention.', 'alt' => 'Introversion', 'alt_char' => 'I', 'alt_color' => '#1E5B71', 'alt_desc' => 'Inwardly focused. You prefer being reserved, private, and having time for internal contemplation.'],
        ['label' => 'Sensing',      'char' => 'S', 'color' => '#4CAF50', 'desc' => 'Focuses on reality and concrete facts. You prefer details and ideas with clear practical applications.', 'alt' => 'Intuition', 'alt_char' => 'N', 'alt_color' => '#9C27B0', 'alt_desc' => 'Imagines possibilities and sees connections. You prefer the "big picture" and ideas for their own sake.'],
        ['label' => 'Thinking',     'char' => 'T', 'color' => '#E51C23', 'desc' => 'Decides using logical reasoning. You value justice and fairness, prioritizing impersonal, level-headed analysis.', 'alt' => 'Feeling', 'alt_char' => 'F', 'alt_color' => '#E91E63', 'alt_desc' => 'Decides based on personal values. You value harmony and empathy, considering how actions affect others.'],
        ['label' => 'Judging',      'char' => 'J', 'color' => '#FFC107', 'desc' => 'Prefers settled matters and structure. You think rules and deadlines should be respected and like detailed plans.', 'alt' => 'Perceiving', 'alt_char' => 'P', 'alt_color' => '#FF9800', 'alt_desc' => 'Prefers keeping options open. You see rules as flexible and enjoy improvising as you go.']
    ];

    $type_str = "";
    for ($i = 0; $i < 4; $i++) {
        if ($test_type == 'quick') {
            $start = 2 + ($i * 5); $end = 6 + ($i * 5);
            $s = $pdo->prepare("SELECT SUM(quiz_answer) FROM $answer_table WHERE $attempt_id_column = ? AND quiz_question BETWEEN ? AND ?");
            $s->execute([$attempt_id, $start, $end]);
            $score   = $s->fetchColumn() ?? 0;
            $pct_val = round(($score / 15) * 100);
            if ($score > 7.5) {
                $data['mbti'][] = ['trait' => $mbti_config[$i]['label'], 'char' => $mbti_config[$i]['char'], 'pct' => $pct_val, 'color' => $mbti_config[$i]['color'], 'opp_color' => $mbti_config[$i]['alt_color'], 'desc' => $mbti_config[$i]['desc']];
                $type_str .= $mbti_config[$i]['char'];
            } else {
                $data['mbti'][] = ['trait' => $mbti_config[$i]['alt'], 'char' => $mbti_config[$i]['alt_char'], 'pct' => (100 - $pct_val), 'color' => $mbti_config[$i]['alt_color'], 'opp_color' => $mbti_config[$i]['color'], 'desc' => $mbti_config[$i]['alt_desc']];
                $type_str .= $mbti_config[$i]['alt_char'];
            }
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
            $count_a = $pdo->query("SELECT COUNT(*) FROM $answer_table WHERE $attempt_id_column = $attempt_id AND quiz_question IN ($q_list) AND quiz_answer = 1")->fetchColumn();
            $count_b = $pdo->query("SELECT COUNT(*) FROM $answer_table WHERE $attempt_id_column = $attempt_id AND quiz_question IN ($q_list) AND quiz_answer = 2")->fetchColumn();
            $total   = $count_a + $count_b;
            if ($count_a > $count_b) {
                $pct = ($total > 0) ? round(($count_a / $total) * 100) : 0;
                $data['mbti'][] = ['trait' => $mbti_config[$i]['label'], 'char' => $mbti_config[$i]['char'], 'pct' => $pct, 'color' => $mbti_config[$i]['color'], 'opp_color' => $mbti_config[$i]['alt_color'], 'desc' => $mbti_config[$i]['desc']];
                $type_str .= $mbti_config[$i]['char'];
            } else {
                $pct = ($total > 0) ? round(($count_b / $total) * 100) : 0;
                $data['mbti'][] = ['trait' => $mbti_config[$i]['alt'], 'char' => $mbti_config[$i]['alt_char'], 'pct' => $pct, 'color' => $mbti_config[$i]['alt_color'], 'opp_color' => $mbti_config[$i]['color'], 'desc' => $mbti_config[$i]['alt_desc']];
                $type_str .= $mbti_config[$i]['alt_char'];
            }
        }
    }
    $data['full_type'] = $type_str;

    // 3. Career Drivers
    $driver_master = [
        "Competition"             => "You see your career like a competition. Winning and clear signs of success matter a lot to you.",
        "Freedom"                 => "Needs a role where the \"how\" is left up to them, as long as the \"result\" is delivered.",
        "Management"              => "You enjoy getting results by working with others. Status and good pay are important to you.",
        "Life Balance"            => "You look for a good balance between work and personal life, prioritizing flexible working hours.",
        "Organisation Membership" => "You feel connected to your company's goals and values and are seen as a loyal person.",
        "Expertise"               => "Does not want to be a generalist; career satisfaction comes from mastery of specific tech stacks.",
        "Learning"                => "Will likely leave a company if the work becomes repetitive or the tech stack becomes obsolete.",
        "Entrepreneurship"        => "You enjoy taking risks and want to control your own work, creating something new."
    ];

    $driver_start_offset = ($test_type == 'advanced') ? 68 : 22;
    $driver_scores = []; $idx = 0;
    foreach ($driver_master as $name => $desc) {
        $start = $driver_start_offset + ($idx * 3);
        $end   = $start + 2;
        $s = $pdo->prepare("SELECT SUM(quiz_answer) FROM $answer_table WHERE $attempt_id_column = ? AND quiz_question BETWEEN ? AND ?");
        $s->execute([$attempt_id, $start, $end]);
        $driver_scores[] = ['name' => $name, 'score' => $s->fetchColumn() ?? 0, 'desc' => $desc];
        $idx++;
    }
    usort($driver_scores, function($a, $b) { return $b['score'] <=> $a['score']; });
    $top_three     = array_slice($driver_scores, 0, 3);
    $data['drivers'] = [
        ['rank' => 2, 'data' => $top_three[1]],
        ['rank' => 1, 'data' => $top_three[0]],
        ['rank' => 3, 'data' => $top_three[2]]
    ];

    // 4. Job Recommendations
    $user_elements = [$type_str];
    foreach ($top_three as $top) { $user_elements[] = strtolower($top['name']); }

    $placeholders = implode(',', array_fill(0, count($user_elements), '?'));
    $stmt = $pdo->prepare("SELECT match_id FROM match_elements WHERE match_element IN ($placeholders)");
    $stmt->execute($user_elements);
    $user_match_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($selected_industry_ids) && !empty($user_match_ids)) {
        $ind_list = implode(',', array_map('intval', $selected_industry_ids));
        $id_list  = implode(',', array_map('intval', $user_match_ids));
        $stmt = $pdo->query(
            "SELECT j.job_name, j.job_description, COUNT(jm.match_id) as match_count
             FROM job j
             JOIN job_industry ji ON j.job_id = ji.job_id
             JOIN job_match jm ON j.job_id = jm.job_id
             WHERE ji.ind_id IN ($ind_list) AND jm.match_id IN ($id_list)
             GROUP BY j.job_id
             ORDER BY match_count DESC
             LIMIT 3"
        );
        $data['jobs'] = $stmt->fetchAll();
    }

    return $data;
}

$type_insights = [
    "ISTJ" => "Responsible, sincere, and systematic. You are hardworking and possess sound practical judgment.",
    "ISFJ" => "Warm, considerate, and thorough. You are a devoted caretaker who enjoys being helpful.",
    "INFJ" => "Idealistic, organized, and insightful. You seek harmony and enjoy intellectual stimulation.",
    "INTJ" => "Innovative, independent, and strategic. You are driven by original ideas to achieve improvements.",
    "ISTP" => "Action-oriented and logical. You enjoy adventure and are skilled at understanding mechanical systems.",
    "ISFP" => "Gentle, sensitive, and realistic. You seek to create an environment that is beautiful and practical.",
    "INFP" => "Sensitive, creative, and caring. You value inner harmony and focus on dreams and possibilities.",
    "INTP" => "Intellectual, logical, and imaginative. You are an original thinker who enjoys speculation.",
    "ESTP" => "Outgoing, realistic, and curious. You are a pragmatic problem solver and a skillful negotiator.",
    "ESFP" => "Playful, enthusiastic, and friendly. You have strong common sense and enjoy helping people.",
    "ENFP" => "Enthusiastic, creative, and optimistic. You value inspiration and see potential in others.",
    "ENTP" => "Inventive, strategic, and inquisitive. You enjoy new challenges and value intellectual versatility.",
    "ESTJ" => "Efficient, outgoing, and systematic. You like to 'run the show' and get things done in order.",
    "ESFJ" => "Friendly, outgoing, and conscientious. You seek to be helpful and please others.",
    "ENFJ" => "Caring, enthusiastic, and diplomatic. You are a skilled communicator who values connection.",
    "ENTJ" => "Strategic, logical, and ambitious. You are an effective organizer and long-range planner."
];

if ($is_guest) {
    $report = getReportData($pdo, 0, true, $guest_att_id);
} else {
    $report = getReportData($pdo, $user_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results and Analysis</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        h1 {margin: 0; font-size: 22px;}
        .subtitle { font-size: 16px; color: #6b6262; margin-top: 8px;}
        :root { --bg-color: #C9AD93; --card-bg: #C5C6C7; --text-main: #000000; --accent-blue: #2c5e77; }
        body { background-color: var(--bg-color); font-family: 'DM Sans', sans-serif; margin: 0; padding: 0; color: var(--text-main);}
        .page-container {padding: 40px 60px;}
        .card { background-color: var(--card-bg); border-radius: 40px; padding: 40px; margin-bottom: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .section-title { font-size: 26px; font-weight: 700; color: #000; margin-bottom: 25px; }
        .item-title { font-size: 20px; font-weight: 700; color: #444; margin: 10px 0; }
        .item-desc { font-size: 14px; color: #555; line-height: 1.5; }
        .mbti-container { display: flex; justify-content: space-around; text-align: center; margin: 40px 0; gap: 15px; }
        .circle { width: 140px; height: 140px; border-radius: 50%; background: conic-gradient(var(--dominant-color) 0% var(--pct), var(--opposite-color) var(--pct) 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; position: relative; }
        .circle::after { content: ''; position: absolute; width: 110px; height: 110px; background: #c4c4c4; border-radius: 50%; z-index: 1; }
        .circle span { position: relative; z-index: 2; font-size: 55px; font-weight: bold; color: #000; }
        .drivers-container { display: flex; justify-content: space-around; align-items: flex-end; text-align: center; margin-top: 30px; }
        .driver-item { width: 30%; display: flex; flex-direction: column; align-items: center; }
        .rank-circle { border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-bottom: 20px; color: #555; }
        .rank-1-circle { width: 120px; height: 120px; font-size: 65px; background-color: #f1e031; }
        .rank-2-circle { width: 90px; height: 90px; font-size: 45px; background-color: #b1c6d8; }
        .rank-3-circle { width: 90px; height: 90px; font-size: 45px; background-color: #cc7a2b; }
        .industry-item { margin-bottom: 25px; border-left: 4px solid var(--accent-blue); padding-left: 20px; }
        .job-rec-item { margin-bottom: 20px; padding: 15px; background: rgba(255,255,255,0.2); border-radius: 15px; border-left: 6px solid var(--accent-blue); }
        .match-badge { background-color: var(--accent-blue); color: #fff; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; margin-left: 10px; vertical-align: middle; }
        .floating-btn {position: fixed; bottom: 25px; right: 25px; background: #2c5e77; color: #fff; text-decoration: none; padding: 14px 20px; border-radius:12px; font-weight: 600; font-size: 14px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); z-index: 1000; transition: all 0.3s ease;}
        .floating-btn:hover {background: #1f4456; transform: translateY(-3px);}
        @media (max-width: 768px) {
            .page-container { padding-left: 16px; padding-right: 16px; }
            .floating-btn { bottom: 68.6px; right: 15px; padding: 12px 16px; font-size: 13px; }
            .mbti-container { flex-direction: column; align-items: center; gap: 30px; }
            .circle { width: 110px; height: 110px; }
            .circle::after { width: 85px; height: 85px; }
            .circle span { font-size: 40px; }
            .drivers-container { flex-direction: column; align-items: center; gap: 25px; }
            .driver-item { width: 100%; max-width: 300px; }
            .card { padding: 25px; border-radius: 25px; }
            .section-title { font-size: 20px; }
            .item-title { font-size: 16px; }
            .item-desc { font-size: 13px; }
            .rank-1-circle { width: 90px; height: 90px; font-size: 45px;}
            .driver-item:nth-child(1) { order: 2; }
            .driver-item:nth-child(2) { order: 1; }
            .driver-item:nth-child(3) { order: 3; }
        }
    </style>
</head>
<body>
    <div class="page-container">
        <h1>Results and Analysis</h1>
        <p class="subtitle">Here's a Report of Your Quiz Attempt with Personalized Career Advice</p>

        <?php if ($is_guest): ?>
        <div style="margin-top:20px; margin-bottom:20px; background:#fff8e1; border-left:5px solid #f59e0b; padding:18px 22px; border-radius:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <strong style="font-size:15px;">⚠️ Your results are temporary</strong>
                <p style="margin:4px 0 0; font-size:13px; color:#555;">
                    These results will be deleted once you closed the tab.
                    Register now to save them permanently to your account.
                </p>
            </div>
            <a href="register.php?from_guest=1&guest_att_id=<?= $guest_att_id ?>"
               style="background:#2c5e77; color:#fff; padding:10px 22px;
                      border-radius:10px; text-decoration:none; font-weight:600;
                      font-size:14px; white-space:nowrap;">
                Register &amp; Save Results
            </a>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2 class="section-title">Your Primary Personality Profile: <?= $report['full_type'] ?></h2>
            <div class="mbti-container">
                <?php foreach ($report['mbti'] as $m): ?>
                <div class="mbti-item">
                    <div class="circle" style="--pct: <?= $m['pct'] ?>%; --dominant-color: <?= $m['color'] ?>; --opposite-color: <?= $m['opp_color'] ?>;">
                        <span><?= $m['char'] ?></span>
                    </div>
                    <h3 class="item-title"><?= $m['pct'] ?>% <?= $m['trait'] ?></h3>
                    <div class="item-desc" style="max-width: 180px; margin: auto;"><?= $m['desc'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <p style="background: rgba(255,255,255,0.4); padding: 25px; border-radius: 20px; font-size: 16px;">
                <strong>Profile Summary:</strong> <?= $type_insights[$report['full_type']] ?? "Analysis in progress." ?>
            </p>
        </div>

        <div class="card">
            <h2 class="section-title">Your Key Career Drivers:</h2>
            <div class="drivers-container">
                <?php foreach ($report['drivers'] as $d): ?>
                <div class="driver-item">
                    <div class="rank-circle rank-<?= $d['rank'] ?>-circle"><?= $d['rank'] ?></div>
                    <h3 class="item-title"><?= $d['data']['name'] ?></h3>
                    <p class="item-desc"><?= $d['data']['desc'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="section-title">Interested Industry Domains:</h2>
            <div>
                <?php foreach ($report['industries'] as $i => $ind): ?>
                <div class="industry-item">
                    <h3 class="item-title" style="margin-top: 0;"><?= ($i+1) . ". " . $ind['name'] ?></h3>
                    <p class="item-desc"><?= $ind['desc'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="section-title">Highly Compatible Jobs:</h2>
            <div>
                <?php if (!empty($report['jobs'])): ?>
                    <?php foreach ($report['jobs'] as $idx => $job): ?>
                    <a href="Job_Discovery.php?search=<?= urlencode($job['job_name']) ?>" style="text-decoration: none; color: inherit; display: block;">
                        <div class="job-rec-item" style="cursor: pointer; transition: transform 0.2s ease;" onmouseover="this.style.transform='scale(1.01)'" onmouseout="this.style.transform='scale(1)'">
                            <h3 class="item-title" style="margin-top: 0; color: #000;">
                                <?= ($idx + 1) . ". " . $job['job_name'] ?>
                                <span class="match-badge">Match Score: <?= $job['match_count'] ?></span>
                            </h3>
                            <p class="item-desc"><strong>Job Description:</strong> <?= $job['job_description'] ?></p>
                            <p style="font-size: 12px; color: var(--accent-blue); font-weight: bold; margin-top: 10px;">Click to view current openings &rarr;</p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="item-desc">No job matches found for your profile in the selected industries.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <a href="test.php" class="floating-btn">Reattempt Quiz</a>
</body>
</html>