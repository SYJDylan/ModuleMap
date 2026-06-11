<?php
session_start();
require_once __DIR__ . '/db.php';

$is_guest = isset($_SESSION['guest']);

if (!isset($_SESSION['guest_favourites'])) {
    $_SESSION['guest_favourites'] = [];
}

if (
    !isset($_SESSION['user_id']) &&
    !$is_guest
) {
    header("Location: index.php");
    exit;
}

include 'MMheader.php';

$user_id = $_SESSION['user_id'] ?? 0;

$search          = isset($_GET['search'])   ? trim($_GET['search'])   : '';
$location        = isset($_GET['location']) ? trim($_GET['location']) : '';
$job_type        = isset($_GET['job_type']) ? trim($_GET['job_type']) : '';
$industry        = isset($_GET['industry']) ? trim($_GET['industry']) : '';
$offer_id_filter = isset($_GET['offer_id']) ? (int)$_GET['offer_id'] : 0;

$flash_message = '';
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

function getDisplayEmail($company_email, $company_website) {
    if (filter_var($company_email, FILTER_VALIDATE_EMAIL)) return $company_email;
    if (filter_var($company_website, FILTER_VALIDATE_EMAIL)) return $company_website;
    return $company_email;
}

$location_rows   = $pdo->query("SELECT DISTINCT company_location FROM company ORDER BY company_location")->fetchAll();
$industry_rows   = $pdo->query("SELECT ind_id, industry FROM industry ORDER BY industry")->fetchAll();
$job_type_rows   = $pdo->query("SELECT DISTINCT job_type FROM job_offer WHERE job_type IS NOT NULL AND job_type <> '' ORDER BY job_type")->fetchAll();
$job_type_options = array_column($job_type_rows, 'job_type');

$sql = "SELECT jo.offer_id,
               j.job_id,
               j.job_name,
               j.job_description,
               c.company_name,
               c.company_email,
               c.company_location,
               c.company_website,
               jo.job_type,

               (SELECT GROUP_CONCAT(DISTINCT i.industry SEPARATOR '||')
                FROM job_industry ji
                INNER JOIN industry i
                ON ji.ind_id = i.ind_id
                WHERE ji.job_id = j.job_id
               ) AS industries,

               (SELECT GROUP_CONCAT(requirement SEPARATOR '||')
                FROM general_requirement
                WHERE job_id = j.job_id
               ) AS general_requirements,

               (SELECT GROUP_CONCAT(requirement SEPARATOR '||')
                FROM additional_requirement
                WHERE offer_id = jo.offer_id
               ) AS additional_requirements";

if(!$is_guest){

    $sql .= ",
        (SELECT COUNT(*)
         FROM user_interested ui
         WHERE ui.user_id = ?
         AND ui.offer_id = jo.offer_id
        ) AS favourite_count";

}else{

    $sql .= ",
        0 AS favourite_count";
}

$sql .= "
        FROM job_offer jo
        INNER JOIN job j
        ON jo.job_id = j.job_id

        INNER JOIN company c
        ON jo.company_id = c.company_id

        WHERE 1=1";

$params = [];

if(!$is_guest){
    $params[] = $user_id;
}

if ($offer_id_filter > 0) {

    $sql .= " AND jo.offer_id = ?";
    $params[] = $offer_id_filter;

} else {

    if ($search !== '') {
        $sql .= " AND (
                    j.job_name LIKE ?
                    OR c.company_name LIKE ?
                    OR c.company_email LIKE ?
                  )";
        $sv = '%' . $search . '%';
        $params = array_merge(
            $params,
            [$sv, $sv, $sv]
        );
    }
    if ($location !== '') {
        $sql .= " AND c.company_location = ?";
        $params[] = $location;
    }
    if ($industry !== '') {
        $sql .= " AND EXISTS (
                    SELECT 1
                    FROM job_industry ji2
                    INNER JOIN industry i2
                    ON ji2.ind_id = i2.ind_id
                    WHERE ji2.job_id = j.job_id
                    AND i2.industry = ?
                  )";
        $params[] = $industry;
    }
    if ($job_type !== '') {

        $sql .= " AND jo.job_type = ?";
        $params[] = $job_type;
    }
}
$sql .= " ORDER BY jo.offer_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();
$job_count = count($jobs);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Discovery</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            background: #C9AD93;
            font-family: 'DM Sans', sans-serif;
        }

        .container { padding: 40px 60px; }

        h1 { margin: 0; font-size: 22px; }

        .subtitle { font-size: 16px; color: #6b6262; margin-top: 8px; }

        .toolbar {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .count-pill {
            background: #efefef;
            padding: 9px 14px;
            border-radius: 18px;
            color: #666;
            font-size: 13px;
            display: inline-block;
        }

        .filters {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filters select {
            height: 42px;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 12px;
            background: #f8f9fa;
            padding: 0 15px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: #444;
            min-width: 150px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filters select:hover { border-color: #5d5d5d; background: #ffffff; }

        .filters button {
            height: 42px;
            padding: 0 25px;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filters button[type="submit"] {
            background-color: #565656;
            color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .filters button[type="submit"]:hover {
            background-color: #333333;
            transform: translateY(-1px);
        }

        .filters button[type="button"] {
            background-color: rgba(255,255,255,0.4);
            color: #565656;
            border: 1px solid rgba(0,0,0,0.1);
        }

        .filters button[type="button"]:hover {
            background-color: rgba(255,255,255,0.6);
            color: #000;
        }

        .flash-message {
            margin-top: 16px;
            background: rgba(255,255,255,0.55);
            padding: 12px 14px;
            border-radius: 12px;
            color: #5a4135;
            opacity: 1;
            transition: opacity 0.6s ease;
        }

        .flash-message.hide { opacity: 0; }

        .job-list { margin-top: 24px; }

        .job-card {
            background: #C5C6C7;
            border-radius: 40px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            position: relative;
        }

        .job-flex {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 20px;
        }

        .job-title {
            font-size: 18px;
            font-weight: bold;
            color: #565656;
            margin-bottom: 8px;
            padding-right: 30px;
            word-break: break-word;
        }

        .company-name {
            color: #5d5d5d;
            font-size: 14px;
            text-transform: uppercase;
            margin-bottom: 25px;
            word-break: break-word;
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 12px;
            color: #666;
            font-size: 16px;
            word-break: break-word;
        }

        .info-icon { width: 20px; height: 20px; object-fit: contain; flex-shrink: 0; }

        .requirements-title {
            font-size: 16px;
            font-weight: bold;
            color: #565656;
            margin-bottom: 10px;
        }

        .requirements-list {
            margin: 0;
            padding-left: 22px;
            color: #555;
            word-break: break-word;
        }

        .star-form { position: absolute; top: 18px; right: 22px; margin: 0; }

        .star-btn { border: none; background: transparent; font-size: 28px; color: #8b1d1d; cursor: pointer; }

        .empty-box {
            margin-top: 28px;
            background: rgba(255,255,255,0.45);
            padding: 28px;
            border-radius: 16px;
            text-align: center;
            color: #5f4b40;
        }

        @media (max-width: 800px) {
            .job-flex { grid-template-columns: 1fr; }
            .container { padding-left: 16px; padding-right: 16px; }
            .filters select, .filters button { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="container">
        <h1>Job Search</h1>
        <div class="subtitle">Find Jobs that Match You</div>

        <?php if($is_guest): ?>
        <div class="flash-message">
            You are browsing as guest.
            Favourite jobs will not be saved permanently.
        </div>
        <?php endif; ?>

        <div class="toolbar">
            <div class="count-pill"><?= $job_count ?> jobs</div>

            <form method="GET" action="Job_Discovery.php" class="filters">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">

                <select name="location">
                    <option value="">Location</option>
                    <?php foreach ($location_rows as $row): ?>
                    <option value="<?= htmlspecialchars($row['company_location']) ?>"
                        <?= $location === $row['company_location'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['company_location']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <select name="job_type">
                    <option value="">Job Type</option>
                    <?php foreach ($job_type_options as $type): ?>
                    <option value="<?= htmlspecialchars($type) ?>" <?= $job_type === $type ? 'selected' : '' ?>>
                        <?= htmlspecialchars($type) ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <select name="industry">
                    <option value="">Industry</option>
                    <?php foreach ($industry_rows as $row): ?>
                    <option value="<?= htmlspecialchars($row['industry']) ?>"
                        <?= $industry === $row['industry'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['industry']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Filter</button>
                <button type="button" onclick="window.location.href='Job_Discovery.php'">Reset</button>
            </form>
        </div>

        <?php if ($flash_message != ''): ?>
            <div class="flash-message" id="flashMessage"><?= htmlspecialchars($flash_message) ?></div>
        <?php endif; ?>

        <div class="job-list">
            <?php if (!empty($jobs)): ?>
                <?php foreach ($jobs as $job): ?>
                    <?php
                    $industry_text    = $job['industries'] ? str_replace('||', ', ', $job['industries']) : 'No industry listed';
                    $display_email    = getDisplayEmail($job['company_email'], $job['company_website']);
                    // fav
                    if($is_guest){
                        $is_favourite = in_array(
                            $job['offer_id'],
                            $_SESSION['guest_favourites'] ?? []
                        );

                    } else {

                        $is_favourite = !empty($job['favourite_count']);
                    }
                    
                    $requirements     = [];
                    if (!empty($job['general_requirements'])) {
                        foreach (explode('||', $job['general_requirements']) as $part) {
                            if (trim($part) != '') $requirements[] = trim($part);
                        }
                    }
                    if (!empty($job['additional_requirements'])) {
                        foreach (explode('||', $job['additional_requirements']) as $part) {
                            if (trim($part) != '') $requirements[] = trim($part);
                        }
                    }
                    ?>
                    <div class="job-card">
                        <form method="POST"
                            action="favourite.php"
                            class="star-form">

                            <input type="hidden" name="offer_id"  value="<?= (int)$job['offer_id'] ?>">
                            <input type="hidden" name="search"    value="<?= htmlspecialchars($search) ?>">
                            <input type="hidden" name="location"  value="<?= htmlspecialchars($location) ?>">
                            <input type="hidden" name="job_type"  value="<?= htmlspecialchars($job_type) ?>">
                            <input type="hidden" name="industry"  value="<?= htmlspecialchars($industry) ?>">
                            <?php if(!$is_guest): ?>
                            <button type="submit" class="star-btn">
                                <img src="<?= $is_favourite ? 'images/Fav.png' : 'images/Unfav.png' ?>"
                                    alt="Favourite"
                                    style="width:20px;height:20px;">
                            </button>
                            <?php else: ?>
                            <button type="button"
                                    class="star-btn"
                                    onclick="alert('Guest favourites are temporary and will not be saved.')">

                                <img src="images/Unfav.png"
                                    alt="Favourite"
                                    style="width:20px;height:20px;">
                            </button>
                            <?php endif; ?>
                        </form>

                        <div class="job-flex">
                            <div>
                                <div class="job-title"><?= htmlspecialchars($job['job_name']) ?></div>
                                <div class="company-name"><?= htmlspecialchars($job['company_name']) ?></div>
                                <div class="detail-row">
                                    <img src="images/job.png" class="info-icon" alt="Job Type">
                                    <div><?= htmlspecialchars($job['job_type']) ?></div>
                                </div>
                                <div class="detail-row">
                                    <img src="images/mail.png" class="info-icon" alt="Email">
                                    <div><?= htmlspecialchars($display_email) ?></div>
                                </div>
                                <div class="detail-row">
                                    <img src="images/location.png" class="info-icon" alt="Location">
                                    <div><?= htmlspecialchars($job['company_location']) ?></div>
                                </div>
                                <div class="detail-row">
                                    <img src="images/industry.png" class="info-icon" alt="Industry">
                                    <div><?= htmlspecialchars($industry_text) ?></div>
                                </div>
                            </div>
                            <div>
                                <div class="requirements-title">Requirements:</div>
                                <ul class="requirements-list">
                                    <?php if (!empty($requirements)): ?>
                                        <?php foreach ($requirements as $req): ?>
                                            <li><?= htmlspecialchars($req) ?></li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li>No requirements listed.</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-box">No jobs matched your search and filter.</div>
            <?php endif; ?>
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