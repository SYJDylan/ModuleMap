<?php
session_start();
require_once __DIR__ . '/admin_db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: admin_dashboard.php");
    exit;
}

$uid    = (int)$_SESSION['admin_id'];
$action = $_POST['action'] ?? '';

$redirect_to = $_SERVER['HTTP_REFERER'] ?? 'admin_dashboard.php';
if (preg_match('#^https?://#i', $redirect_to) && !preg_match('#^'.preg_quote((isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'],'#').'#', $redirect_to)) {
    $redirect_to = 'admin_dashboard.php';
}

function adminFlashSuccess(string $msg): void {
    $_SESSION['mm_flash'] = ['type' => 'success', 'message' => $msg, 'modal' => null];
}
function adminFlashError(string $modal, string $msg): void {
    $_SESSION['mm_flash'] = ['type' => 'error', 'message' => $msg, 'modal' => $modal];
}

// ── Change Name ───────────────────────────────────────────────
if ($action === 'change_name') {
    $name = trim($_POST['admin_name'] ?? '');
    if ($name === '') {
        adminFlashError('adminNameModal', 'Name cannot be empty.');
        header("Location: $redirect_to"); exit;
    }
    $chk = $pdo->prepare("SELECT admin_id FROM admin WHERE admin_name = ? AND admin_id != ?");
    $chk->execute([$name, $uid]);
    if ($chk->fetch()) {
        adminFlashError('adminNameModal', 'That username is already taken.');
        header("Location: $redirect_to"); exit;
    }
    $pdo->prepare("UPDATE admin SET admin_name = ? WHERE admin_id = ?")->execute([$name, $uid]);
    $_SESSION['admin_name'] = $name;
    adminFlashSuccess('Username updated successfully.');
    header("Location: $redirect_to"); exit;
}

// ── Change Password ───────────────────────────────────────────
if ($action === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $row = $pdo->prepare("SELECT password FROM admin WHERE admin_id = ?");
    $row->execute([$uid]);
    $stored = $row->fetchColumn();

    if (!password_verify($current, $stored)) {
        adminFlashError('adminPassModal', 'Current password is incorrect.');
        header("Location: $redirect_to"); exit;
    }
    if (strlen($new) < 6) {
        adminFlashError('adminPassModal', 'New password must be at least 6 characters.');
        header("Location: $redirect_to"); exit;
    }
    if ($new !== $confirm) {
        adminFlashError('adminPassModal', 'New passwords do not match.');
        header("Location: $redirect_to"); exit;
    }

    $pdo->prepare("UPDATE admin SET password = ? WHERE admin_id = ?")->execute([password_hash($new, PASSWORD_BCRYPT), $uid]);
    adminFlashSuccess('Password changed successfully.');
    header("Location: $redirect_to"); exit;
}

// ── Delete Account ────────────────────────────────────────────
if ($action === 'delete_account') {
    $pass = $_POST['confirm_password'] ?? '';

    $row = $pdo->prepare("SELECT password FROM admin WHERE admin_id = ?");
    $row->execute([$uid]);
    $stored = $row->fetchColumn();

    if (!password_verify($pass, $stored)) {
        adminFlashError('adminDeleteModal', 'Incorrect password. Account not deleted.');
        header("Location: $redirect_to"); exit;
    }

    $pdo->prepare("DELETE FROM admin WHERE admin_id = ?")->execute([$uid]);
    session_destroy();
    header("Location: login.php"); exit;
}

header("Location: $redirect_to");
exit;
