<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/admin_db.php';

$current_page = 'test_monitoring';

// ── Filters ───────────────────────────────────────────────────
$search    = trim($_GET['search']    ?? '');
$fType     = $_GET['ftype']          ?? '';
$fDone     = $_GET['fdone']          ?? '';
$fFrom     = $_GET['ffrom']          ?? '';
$fTo       = $_GET['fto']            ?? '';
$page      = max(1, (int)($_GET['p'] ?? 1));
$perPage   = 10;

// ── Build WHERE ───────────────────────────────────────────────
$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = "(u.user_name LIKE ? OR qa.user_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($fType !== '') {
    $where[]  = "qa.test_type = ?";
    $params[] = $fType;
}
if ($fDone !== '') {
    $where[]  = "qa.completed_indicator = ?";
    $params[] = (int)$fDone;
}
if ($fFrom !== '') {
    $where[]  = "DATE(qa.attempt_time) >= ?";
    $params[] = $fFrom;
}
if ($fTo !== '') {
    $where[]  = "DATE(qa.attempt_time) <= ?";
    $params[] = $fTo;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Count ─────────────────────────────────────────────────────
$countSql  = "SELECT COUNT(*) FROM quiz_attempt qa JOIN user u ON qa.user_id = u.user_id $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// ── Rows ──────────────────────────────────────────────────────
$rowSql = "SELECT qa.attempt_id, u.user_name, qa.user_id, qa.test_type,
                  qa.attempt_time, qa.completed_indicator
           FROM quiz_attempt qa
           JOIN user u ON qa.user_id = u.user_id
           $whereSql
           ORDER BY qa.attempt_id DESC
           LIMIT $perPage OFFSET $offset";
$rowStmt = $pdo->prepare($rowSql);
$rowStmt->execute($params);
$rows = $rowStmt->fetchAll();

// ── Summary stats (unfiltered totals) ────────────────────────
$totalAttempts  = (int)$pdo->query("SELECT COUNT(*)            FROM quiz_attempt")->fetchColumn();
$totalQuick     = (int)$pdo->query("SELECT COUNT(*) FROM quiz_attempt WHERE test_type='quick'")->fetchColumn();
$totalAdvanced  = (int)$pdo->query("SELECT COUNT(*) FROM quiz_attempt WHERE test_type='advanced'")->fetchColumn();
$totalCompleted = (int)$pdo->query("SELECT COUNT(*) FROM quiz_attempt WHERE completed_indicator=1")->fetchColumn();
$completionPct  = $totalAttempts > 0 ? round($totalCompleted / $totalAttempts * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Test Monitoring – ModuleMap Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    :root{--bg-page:#C4A882;--bg-card:#D4C9BD;--nav:#3B2F2A;--accent:#111;--muted:#555;--font:'DM Sans',sans-serif;}
    body{font-family:var(--font);background:var(--bg-page);min-height:100vh;display:flex;flex-direction:column;}
    .content{flex:1;padding:32px 36px;max-width:1300px;width:100%;margin:0 auto;}
    .page-heading{font-size:24px;font-weight:700;color:var(--accent);margin-bottom:4px;}
    .page-sub{font-size:15px;color:var(--muted);margin-bottom:28px;}

    /* stat pills */
    .stat-row{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:26px;}
    .stat-pill{background:var(--bg-card);border-radius:40px;padding:10px 22px;display:flex;align-items:center;gap:10px;box-shadow:0 2px 6px rgba(0,0,0,.08);}
    .sp-val{font-size:20px;font-weight:700;color:var(--accent);}
    .sp-lbl{font-size:13px;color:var(--muted);}
    .sp-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
    .dot-total{background:#3B2F2A;}
    .dot-quick{background:#C4A882;}
    .dot-adv  {background:#8B1A1A;}
    .dot-done {background:#166534;}

    /* toolbar */
    .toolbar{background:var(--bg-card);border-radius:14px;padding:16px 20px;display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px;align-items:flex-end;box-shadow:0 2px 6px rgba(0,0,0,.07);}
    .tb-group{display:flex;flex-direction:column;gap:5px;}
    .tb-label{font-size:12px;font-weight:600;color:var(--muted);}
    .tb-input{height:38px;padding:0 12px;border:1px solid #bbb;border-radius:8px;background:#fff;font-family:var(--font);font-size:13px;color:var(--accent);outline:none;}
    .tb-input:focus{border-color:var(--accent);}
    .tb-search{width:220px;}
    select.tb-input{cursor:pointer;padding-right:8px;}
    .tb-btn{height:38px;padding:0 18px;border:none;border-radius:8px;font-family:var(--font);font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;}
    .btn-filter{background:var(--accent);color:#fff;}
    .btn-filter:hover{background:#333;}
    .btn-clear{background:rgba(0,0,0,0.07);color:var(--accent);}
    .btn-clear:hover{background:rgba(0,0,0,0.13);}

    /* results count */
    .results-meta{font-size:13px;color:var(--muted);margin-bottom:12px;}
    .results-meta strong{color:var(--accent);}

    /* table card */
    .tbl-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,.07);
        margin-bottom: 20px;
        width: 100%;
    }

    table {
        width: 100%;
        min-width: 800px;
        border-collapse: collapse;
        font-size: 13px;
    }

    thead th {
        white-space: nowrap;
        padding: 12px 14px;
        text-align: left;
        font-weight: 600;
    }
    .table-card{background:var(--bg-card);border-radius:16px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08);}
    thead tr{background:#3B2F2A;color:#fff;}
    tbody tr{border-bottom:1px solid rgba(0,0,0,0.06);}
    tbody tr:last-child{border-bottom:none;}
    tbody tr:hover{background:rgba(0,0,0,0.03);}
    td{padding:13px 16px;font-size:13px;color:var(--accent);vertical-align:middle;}

    /* tags */
    .tag{display:inline-block;border-radius:20px;font-size:11px;font-weight:700;padding:3px 10px;white-space:nowrap;}
    .tag-quick   {background:#fef3c7;color:#92400e;}
    .tag-advanced{background:#fee2e2;color:#991b1b;}
    .tag-yes{background:#dcfce7;color:#166534;}
    .tag-no {background:#f3f4f6;color:#6b7280;}

    /* action btn */
    .act-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border:none;border-radius:7px;font-family:var(--font);font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;}
    .btn-view{background:var(--nav);color:#fff;}
    .btn-view:hover{background:#2a2018;}

    /* empty state */
    .empty-row td{text-align:center;padding:60px 20px;color:var(--muted);font-size:14px;}

    /* pagination */
    .pagination{display:flex;justify-content:center;align-items:center;gap:6px;margin-top:22px;flex-wrap:wrap;}
    .pg-btn{display:inline-block;height:36px;min-width:36px;padding:0 12px;line-height:36px;border-radius:8px;font-size:13px;font-weight:600;text-align:center;text-decoration:none;color:var(--accent);background:var(--bg-card);box-shadow:0 1px 3px rgba(0,0,0,.1);transition:background .15s;}
    .pg-btn:hover{background:#c8b89a;}
    .pg-btn.active{background:var(--nav);color:#fff;pointer-events:none;}
    .pg-btn.disabled{opacity:.4;pointer-events:none;}
    .pg-ellipsis{color:var(--muted);font-size:14px;padding:0 4px;}

    /* answers modal */
    .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:500;align-items:center;justify-content:center;}
    .modal-overlay.open{display:flex;}
    .modal-box{background:#fff;border-radius:18px;padding:30px 34px 28px;width:100%;max-width:680px;max-height:85vh;overflow-y:auto;position:relative;}
    .modal-box h3{font-size:18px;font-weight:700;margin-bottom:18px;}
    .modal-close{position:absolute;top:16px;right:18px;background:none;border:none;font-size:22px;cursor:pointer;color:#999;line-height:1;}
    .modal-close:hover{color:#111;}
    .ans-table{width:100%;border-collapse:collapse;font-size:13px;}
    .ans-table th{text-align:left;padding:8px 12px;background:#f3f4f6;font-weight:600;color:#555;}
    .ans-table td{padding:8px 12px;border-bottom:1px solid #eee;color:#111;}
    .ans-table tr:last-child td{border-bottom:none;}
    .modal-loading{text-align:center;padding:40px;color:#999;}

    @media(max-width:900px){.content{padding:20px 16px 75px;}.toolbar{gap:8px;}.tb-btn{margin-left:0;}}
  </style>
</head>
<body>
<?php include __DIR__ . '/mmheader.php'; ?>
<div class="content">
  <div class="page-heading">Test Monitoring</div>
  <div class="page-sub">Review all quiz attempt records across users.</div>

  <!-- Summary pills -->
  <div class="stat-row">
    <div class="stat-pill">
      <span class="sp-dot dot-total"></span>
      <span class="sp-val"><?= number_format($totalAttempts) ?></span>
      <span class="sp-lbl">Total Attempts</span>
    </div>
    <div class="stat-pill">
      <span class="sp-dot dot-quick"></span>
      <span class="sp-val"><?= number_format($totalQuick) ?></span>
      <span class="sp-lbl">Quick Tests</span>
    </div>
    <div class="stat-pill">
      <span class="sp-dot dot-adv"></span>
      <span class="sp-val"><?= number_format($totalAdvanced) ?></span>
      <span class="sp-lbl">Advanced Tests</span>
    </div>
    <div class="stat-pill">
      <span class="sp-dot dot-done"></span>
      <span class="sp-val"><?= $completionPct ?>%</span>
      <span class="sp-lbl">Completion Rate</span>
    </div>
  </div>

  <!-- Filter toolbar -->
  <form method="GET" action="">
    <div class="toolbar">
      <div class="tb-group">
        <span class="tb-label">Search</span>
        <input type="text" name="search" class="tb-input tb-search"
               placeholder="User name or ID…"
               value="<?= htmlspecialchars($search) ?>"/>
      </div>
      <div class="tb-group">
        <span class="tb-label">Test Type</span>
        <select name="ftype" class="tb-input">
          <option value="">All Types</option>
          <option value="quick"    <?= $fType==='quick'    ?'selected':'' ?>>Quick</option>
          <option value="advanced" <?= $fType==='advanced' ?'selected':'' ?>>Advanced</option>
        </select>
      </div>
      <div class="tb-group">
        <span class="tb-label">Status</span>
        <select name="fdone" class="tb-input">
          <option value="">All Statuses</option>
          <option value="1" <?= $fDone==='1'?'selected':'' ?>>Completed</option>
          <option value="0" <?= $fDone==='0'?'selected':'' ?>>Incomplete</option>
        </select>
      </div>
      <div class="tb-group">
        <span class="tb-label">From Date</span>
        <input type="date" name="ffrom" class="tb-input"
               value="<?= htmlspecialchars($fFrom) ?>"/>
      </div>
      <div class="tb-group">
        <span class="tb-label">To Date</span>
        <input type="date" name="fto" class="tb-input"
               value="<?= htmlspecialchars($fTo) ?>"/>
      </div>
      <button type="submit" class="tb-btn btn-filter">Filter</button>
      <?php if ($search || $fType || $fDone !== '' || $fFrom || $fTo): ?>
        <a href="test_monitoring.php" class="tb-btn btn-clear">Clear</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Result count -->
  <div class="results-meta">
    Showing <strong><?= number_format($totalRows) ?></strong> record<?= $totalRows !== 1 ? 's' : '' ?>
    <?php if ($search || $fType || $fDone !== '' || $fFrom || $fTo): ?>
      (filtered)
    <?php endif; ?>
    &nbsp;·&nbsp; Page <?= $page ?> of <?= $totalPages ?>
  </div>

  <!-- Table -->
  <div class="tbl-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Attempt ID</th>
          <th>User Name</th>
          <th>User ID</th>
          <th>Test Type</th>
          <th>Attempt Time</th>
          <th>Completed</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr class="empty-row">
            <td colspan="8">No records found.</td>
          </tr>
        <?php else: ?>
          <?php $rowNum = ($page - 1) * $perPage + 1; ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= $rowNum++ ?></td>
              <td><?= $r['attempt_id'] ?></td>
              <td><?= htmlspecialchars($r['user_name']) ?></td>
              <td><?= $r['user_id'] ?></td>
              <td>
                <?php if ($r['test_type'] === 'quick'): ?>
                  <span class="tag tag-quick">Quick</span>
                <?php else: ?>
                  <span class="tag tag-advanced">Advanced</span>
                <?php endif; ?>
              </td>
              <td><?= $r['attempt_time'] ? date('d M Y, g:i A', strtotime($r['attempt_time'])) : '—' ?></td>
              <td>
                <?php if ($r['completed_indicator']): ?>
                  <span class="tag tag-yes">Yes</span>
                <?php else: ?>
                  <span class="tag tag-no">No</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php
        $qs = function(int $p) use ($search, $fType, $fDone, $fFrom, $fTo): string {
            return '?' . http_build_query(array_filter([
                'search' => $search, 'ftype' => $fType, 'fdone' => $fDone,
                'ffrom'  => $fFrom,  'fto'   => $fTo,   'p'     => $p,
            ], fn($v) => $v !== ''));
        };
      ?>
      <a href="<?= $qs($page - 1) ?>" class="pg-btn <?= $page <= 1 ? 'disabled' : '' ?>">‹</a>
      <?php
        $from = max(1, $page - 2);
        $to   = min($totalPages, $page + 2);
        if ($from > 1) { echo '<a href="'.$qs(1).'" class="pg-btn">1</a>'; if ($from > 2) echo '<span class="pg-ellipsis">…</span>'; }
        for ($i = $from; $i <= $to; $i++) {
            echo '<a href="'.$qs($i).'" class="pg-btn '.($i === $page ? 'active' : '').'">'.$i.'</a>';
        }
        if ($to < $totalPages) { if ($to < $totalPages - 1) echo '<span class="pg-ellipsis">…</span>'; echo '<a href="'.$qs($totalPages).'" class="pg-btn">'.$totalPages.'</a>'; }
      ?>
      <a href="<?= $qs($page + 1) ?>" class="pg-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">›</a>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
