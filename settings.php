<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$uid         = (int)$_SESSION['user_id'];
$action      = $_POST['action']      ?? '';
$redirect_to = $_POST['redirect_to'] ?? 'dashboard.php';

if (preg_match('#^https?://#i', $redirect_to)) {
    $redirect_to = 'dashboard.php';
}

function flashError(string $modal, string $msg): void {
    $_SESSION['mm_flash'] = ['type' => 'error', 'message' => $msg, 'modal' => $modal];
}
function flashSuccess(string $msg): void {
    $_SESSION['mm_flash'] = ['type' => 'success', 'message' => $msg, 'modal' => null];
}

// ── Update Profile ────────────────────────────────────────────
if ($action === 'update_profile') {
    $name  = trim($_POST['user_name']      ?? '');
    $email = trim($_POST['user_email']     ?? '');
    $phone = trim($_POST['user_phone']     ?? '');
    $gender= trim($_POST['user_gender']    ?? '');
    $edu   = trim($_POST['user_education'] ?? '');
    $exp   = trim($_POST['user_exp']       ?? '');

    if ($name === '' || $email === '') {
        flashError('profile', 'Username and Email are required.');
        header("Location: $redirect_to"); exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flashError('profile', 'Invalid email format.');
        header("Location: $redirect_to"); exit;
    }
    $chk = $pdo->prepare("SELECT user_id FROM user WHERE user_email = ? AND user_id != ?");
    $chk->execute([$email, $uid]);
    if ($chk->fetch()) {
        flashError('profile', 'That email address is already in use by another account.');
        header("Location: $redirect_to"); exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE user SET user_name=?, user_email=?, user_phone=?, user_gender=?, user_education=?, user_exp=? WHERE user_id=?"
    );
    $stmt->execute([$name, $email, $phone, $gender, $edu, $exp, $uid]);
    $_SESSION['user_name'] = $name;
    flashSuccess('Profile updated successfully.');
    header("Location: $redirect_to"); exit;
}

// ── Change Password ───────────────────────────────────────────
if ($action === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $row = $pdo->prepare("SELECT user_password FROM user WHERE user_id = ?");
    $row->execute([$uid]);
    $stored = $row->fetchColumn();

    if (!password_verify($current, $stored)) {
        flashError('password', 'Current password is incorrect.');
        header("Location: $redirect_to"); exit;
    }
    if (strlen($new) < 6) {
        flashError('password', 'New password must be at least 6 characters.');
        header("Location: $redirect_to"); exit;
    }
    if ($new !== $confirm) {
        flashError('password', 'New passwords do not match.');
        header("Location: $redirect_to"); exit;
    }

    $hash = password_hash($new, PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE user SET user_password = ? WHERE user_id = ?")->execute([$hash, $uid]);
    flashSuccess('Password changed successfully.');
    header("Location: $redirect_to"); exit;
}

// ── Delete Account ────────────────────────────────────────────
if ($action === 'delete_account') {
    $pass = $_POST['confirm_password'] ?? '';

    $row = $pdo->prepare("SELECT user_password FROM user WHERE user_id = ?");
    $row->execute([$uid]);
    $stored = $row->fetchColumn();

    if (!password_verify($pass, $stored)) {
        flashError('delete', 'Incorrect password. Account not deleted.');
        header("Location: $redirect_to"); exit;
    }

    $pdo->prepare("DELETE FROM user WHERE user_id = ?")->execute([$uid]);
    session_destroy();
    header("Location: index.php"); exit;
}

header("Location: $redirect_to");
exit;
