<?php
if (isset($_SESSION['guest'])) {
    header("Location: result.php");
    exit;
}
elseif (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}
elseif (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
else {
    header("Location: login.php");
    exit;
}
