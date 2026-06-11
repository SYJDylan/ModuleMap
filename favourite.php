<?php
session_start();
require_once __DIR__ . '/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id  = (int)$_SESSION['user_id'];
$offer_id = isset($_POST['offer_id']) ? (int)$_POST['offer_id'] : 0;
$search   = $_POST['search']   ?? '';
$location = $_POST['location'] ?? '';
$job_type = $_POST['job_type'] ?? '';
$industry = $_POST['industry'] ?? '';
$query = [];
if ($search   != '') $query[] = 'search='   . urlencode($search);
if ($location != '') $query[] = 'location=' . urlencode($location);
if ($job_type != '') $query[] = 'job_type=' . urlencode($job_type);
if ($industry != '') $query[] = 'industry=' . urlencode($industry);
$redirect_url = isset($_POST['redirect']) ? $_POST['redirect'] : 'Job_Discovery.php';
if ($redirect_url === 'Job_Discovery.php' && count($query) > 0) {
    $redirect_url .= '?' . implode('&', $query);
} elseif (count($query) > 0) {
    $redirect_url .= '?' . implode('&', $query);
}
if ($offer_id <= 0) {
    $_SESSION['flash_message'] = 'Invalid job offer.';
    header("Location: " . $redirect_url);
    exit;
}
$chk = $pdo->prepare("SELECT user_id FROM user_interested WHERE user_id = ? AND offer_id = ?");
$chk->execute([$user_id, $offer_id]);
if ($chk->fetch()) {
    $pdo->prepare("DELETE FROM user_interested WHERE user_id = ? AND offer_id = ?")->execute([$user_id, $offer_id]);
    $_SESSION['flash_message'] = 'Removed from favourites.';
} else {
    $pdo->prepare("INSERT INTO user_interested (user_id, offer_id) VALUES (?, ?)")->execute([$user_id, $offer_id]);
    $_SESSION['flash_message'] = 'Added to favourites.';
}
header("Location: " . $redirect_url);
exit;
