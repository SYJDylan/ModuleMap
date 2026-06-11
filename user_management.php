<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/admin_db.php';

$current_page = 'user_management';
$flash = '';
$flashType = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_status') {

        $userid = (int)($_POST['user_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';

        if ($userid && in_array($newStatus, ['active', 'inactive', 'suspend'])) {

            $pdo->prepare("UPDATE user SET status=? WHERE user_id=?")
                ->execute([$newStatus, $userid]);

            $flash = "User status updated.";
        } else {
            $flash = "Invalid action.";
            $flashType = "err";
        }

        header("Location: user_management.php?flash=" . urlencode($flash) . "&ft=$flashType");
        exit;
    }
}

if ($flash === '' && isset($_GET['flash'])) {
    $flash = $_GET['flash'];
    $flashType = $_GET['ft'] ?? 'ok';
}

// Pagination
$perPage = 10;

$pageNum = function(string $t) {
    return max(1, (int)($_GET['p_'.$t] ?? 1));
};

$pageOff = function(string $t) use ($perPage) {
    $p = max(1, (int)($_GET['p_'.$t] ?? 1));
    return ($p - 1) * $perPage;
};

// Seacrh
$searchUser = trim($_GET['su'] ?? '');
$statusFilter = trim($_GET['st'] ?? '');

$where = "WHERE 1=1";
$params = [];

if ($searchUser) {
    $where .= " AND user_name LIKE ?";
    $params[] = "%$searchUser%";
}

if ($statusFilter) {
    $where .= " AND status = ?";
    $params[] = $statusFilter;
}

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM user $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));

$stmt = $pdo->prepare("
    SELECT user_id, user_name, user_phone, user_email, last_login, status
    FROM user
    $where
    ORDER BY user_id ASC
    LIMIT $perPage OFFSET " . $pageOff('users')
);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title>User Management</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>

<style>
    *,*::before,*::after{
        box-sizing:border-box;
        margin:0;
        padding:0;
    }
    :root{
        --bg-page:#C4A882;
        --bg-card:#D4C9BD;
        --nav:#3B2F2A;
        --accent:#111;
        --muted:#555;
        --font:'DM Sans',sans-serif;
    }

    body{
        font-family:var(--font);
        background:var(--bg-page);
        min-height:100vh;
        display:flex;
        flex-direction:column;
    }

    .content{
        flex:1;
        padding:32px 36px;
        max-width:1300px;
        width:100%;
        margin:0 auto;
    }

    .page-heading{
        font-size:24px;
        font-weight:700;
        color:var(--accent);
        margin-bottom:4px;
    }

    .page-sub{
        font-size:15px;
        color:var(--muted);
        margin-bottom:20px;
    }

    .flash{
        padding:10px 16px;
        border-radius:10px;
        font-size:13px;
        font-weight:600;
        margin-bottom:20px;
    }

    .flash.ok{
        background:#dcfce7;
        color:#166534;
        border-left:4px solid #166534;
    }

    .flash.err{
        background:#fde8e8;
        color:#b91c1c;
        border-left:4px solid #b91c1c;
    }

    .toolbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        margin-bottom:18px;
        flex-wrap:wrap;
        gap:10px;
    }

    .t-search{
        display:flex;
        gap:8px;
        flex-wrap:wrap;
        align-items:center;
    }

    .t-search input,.t-search select{
        height:36px;
        padding:0 12px;
        border:1px solid #bbb;
        border-radius:8px;
        font-family:var(--font);
        font-size:13px;
        background:#fff;
    }

    .t-search input{
        width:220px;
    }

    .btn{
        display:inline-block;
        height:36px;
        padding:0 18px;
        background:#111;
        color:#fff;
        border:none;
        border-radius:30px;
        font-size:13px;
        font-weight:600;
        cursor:pointer;
        width:110px;
        text-align:center;
    }

    .btn:hover{
        background:#333;
    }

    .btn.red{
        background:#b91c1c;
    }

    .btn.red:hover{
        background:#991b1b;
    }

    .btn.sec{
        background:#5f5a55;
    }

    .btn.sec:hover{
        background:#403d3a;
    }

    .tbl-wrap{
        overflow-x:auto;
        border-radius:14px;
        background:#fff;
        box-shadow:0 2px 8px rgba(0,0,0,.07);
    }

    table{
        width:100%;
        border-collapse:collapse;
        font-size:13px;
    }

    thead tr{
        background:#3B2F2A;
        color:#fff;
    }

    thead th{
        padding:12px 14px;
        text-align:left;
    }

    tbody td{
        padding:11px 14px;
        border-bottom:1px solid #eee;
    }

    tbody tr:hover{
        background:#faf7f3;
    }

    .tag{
        display:inline-block;
        padding:2px 9px;
        border-radius:20px;
        font-size:11px;
        font-weight:600;
    }

    .tag.active{
        background:#dcfce7;
        color:#166534;
    }

    .tag.inactive{
        background:#fef9c3;
        color:#854d0e;
    }

    .tag.suspended{
        background:#fee2e2;
        color:#991b1b;
    }

    .ag{
        display:flex;
        gap:6px;
    }

    .pagination{
        display:flex;
        justify-content:center;
        gap:6px;
        margin-top:22px;
        flex-wrap:wrap;
    }

    .pg-btn{
        display:inline-block;
        height:36px;min-width:36px;
        padding:0 12px;
        line-height:36px;
        border-radius:8px;
        font-size:13px;
        font-weight:600;
        text-align:center;
        text-decoration:none;
        color:var(--accent);
        background:var(--bg-card);
        box-shadow:0 1px 3px rgba(0,0,0,.1);
        transition:background .15s;
    }

    .pg-btn.active{
        background:var(--nav);
        color:#fff;
    }

    .pg-btn.disabled{
        opacity:.4;
        pointer-events:none;
    }

    .pg-ellipsis{
        display:inline-block;
        height:36px;
        line-height:36px;
        padding:0 4px;
        color:#888;
        font-weight:600;
    }

    @media(max-width:640px){
        table, thead, tbody, th, td, tr{
            display:block;
        }

        thead{
            display:none;
        }

        tbody tr{
            margin-bottom:14px;
            border-radius:14px;
            overflow:hidden;
            box-shadow:0 2px 8px rgba(0,0,0,.08);
            padding:10px 12px;
        }

        tbody td{
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:8px 6px;
            border:none;
        }

        tbody tr:nth-child(odd){
            background:#ffffff;
        }

        tbody tr:nth-child(even){
            background:#f6f1ea;
        }

        tbody tr:hover{
            background:#efe7dd;
        }

        tbody td::before{
            content:attr(data-label);
            font-weight:600;
            color:#555;
            flex:1;
        }

        tbody td > *{
            flex:1;
            text-align:right;
        }

        .ag{
            justify-content:flex-end;
            width:100%;
        }
    }

</style>
</head>

<body>

<?php include __DIR__ . '/mmheader.php'; ?>

<div class="content">

<div class="page-heading">User Management</div>
<div class="page-sub">Search, filter and manage system users.</div>

<?php if ($flash): ?>
<div class="flash <?= htmlspecialchars($flashType) ?>">
    <?= htmlspecialchars($flash) ?>
</div>
<?php endif; ?>

<!-- SEARCH + FILTER -->
<form method="GET">
<div class="toolbar">
    <div class="t-search">
        <input type="text" name="su" placeholder="Search username..."
               value="<?= htmlspecialchars($searchUser) ?>"/>

        <select name="st">
            <option value="">All Status</option>
            <option value="active" <?= $statusFilter==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $statusFilter==='inactive'?'selected':'' ?>>Inactive</option>
            <option value="suspend" <?= $statusFilter==='suspend'?'selected':'' ?>>Suspended</option>
        </select>

        <button class="btn" type="submit">Filter</button>
        <a class="btn sec" href="user_management.php">Reset</a>
    </div>
</div>
</form>

<div class="tbl-wrap">
<table>
<thead>
<tr>
    <th>ID</th>
    <th>Username</th>
    <th>Phone</th>
    <th>Email</th>
    <th>Last Login</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>
<?php if ($users): foreach ($users as $u): ?>
<tr>
    <td data-label="ID"><?= $u['user_id'] ?></td>

    <td data-label="Username">
        <strong><?= htmlspecialchars($u['user_name']) ?></strong>
    </td>

    <td data-label="Phone"><?= htmlspecialchars($u['user_phone']) ?></td>

    <td data-label="Email"><?= htmlspecialchars($u['user_email']) ?></td>

    <td data-label="Last Login"><?= htmlspecialchars($u['last_login']) ?></td>

    <td data-label="Status">
        <span class="tag <?= $u['status'] ?>">
            <?= htmlspecialchars($u['status']) ?>
        </span>
    </td>

    <td data-label="Action">
        <div class="ag">

            <!-- Active -->
            <?php if ($u['status'] === 'Active'): ?>
                <span class="btn sec" style="opacity:0.5;cursor:not-allowed;">
                    Active
                </span>

            <!-- INACTIVE -->
            <?php elseif ($u['status'] === 'Inactive'): ?>
                <form method="POST"
                    onsubmit="return confirm('Suspend this user?');"
                    style="margin:0;">
                    <input type="hidden" name="action" value="update_status"/>
                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>"/>
                    <input type="hidden" name="new_status" value="suspend"/>

                    <button class="btn red">
                        Suspend
                    </button>
                </form>

            <!-- SUSPEND -->
            <?php elseif ($u['status'] === 'Suspend'): ?>
                <form method="POST"
                    onsubmit="return confirm('Recover this user to active?');"
                    style="margin:0;">
                    <input type="hidden" name="action" value="update_status"/>
                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>"/>
                    <input type="hidden" name="new_status" value="active"/>

                    <button class="btn" style="background:#16a34a;">
                        Recover
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </td>

</tr>
<?php endforeach; else: ?>
<tr>
    <td colspan="7" style="text-align:center;padding:24px;color:#888;">
        No users found.
    </td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>

<?php if ($pages > 1):
    $cp = $pageNum('users');
    $qs = function($p) use ($searchUser, $statusFilter) {
        return '?' . http_build_query(array_filter([
            'su'      => $searchUser,
            'st'      => $statusFilter,
            'p_users' => $p
        ], fn($v) => $v !== ''));
    };
?>
<div class="pagination">
    <a class="pg-btn <?= $cp <= 1 ? 'disabled' : '' ?>" href="<?= $qs($cp - 1) ?>">‹</a>

    <?php
        $from = max(1, $cp - 2);
        $to   = min($pages, $cp + 2);

        // Always show page 1
        if ($from > 1) {
            echo '<a href="' . $qs(1) . '" class="pg-btn">1</a>';
            if ($from > 2) echo '<span class="pg-ellipsis">…</span>';
        }

        // Window around current page
        for ($i = $from; $i <= $to; $i++) {
            echo '<a href="' . $qs($i) . '" class="pg-btn ' . ($i === $cp ? 'active' : '') . '">' . $i . '</a>';
        }

        // Always show last page
        if ($to < $pages) {
            if ($to < $pages - 1) echo '<span class="pg-ellipsis">…</span>';
            echo '<a href="' . $qs($pages) . '" class="pg-btn">' . $pages . '</a>';
        }
    ?>

    <a class="pg-btn <?= $cp >= $pages ? 'disabled' : '' ?>" href="<?= $qs($cp + 1) ?>">›</a>
</div>
<?php endif; ?>

</div>

</body>
</html>