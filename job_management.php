<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/admin_db.php';

$current_page = 'job_management';
$tab          = $_GET['tab'] ?? 'offers';
$flash        = '';
$flashType    = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── JOB OFFER actions ─────────────────────────────────────
    if ($action === 'add_offer') {
        $job_id    = (int)($_POST['job_id']    ?? 0);
        $company_id= (int)($_POST['company_id']?? 0);
        $job_type  = trim($_POST['job_type']   ?? '');
        $add_req   = trim($_POST['add_req']    ?? '');
        if ($job_id && $company_id && $job_type) {
            $pdo->prepare("INSERT INTO job_offer (job_id,company_id,job_type) VALUES (?,?,?)")
                ->execute([$job_id, $company_id, $job_type]);
            $oid = $pdo->lastInsertId();
            if ($add_req !== '') {
                $pdo->prepare("INSERT INTO additional_requirement (offer_id,requirement) VALUES (?,?)")
                    ->execute([$oid, $add_req]);
            }
            $_SESSION['jm_flash'] = ['msg'=>'Job offer added successfully.','type'=>'ok'];
        } else { $_SESSION['jm_flash'] = ['msg'=>'All required fields must be filled.','type'=>'err']; }
        header("Location: job_management.php?tab=offers"); exit;
    }

    if ($action === 'edit_offer') {
        $oid       = (int)($_POST['offer_id']  ?? 0);
        $job_id    = (int)($_POST['job_id']    ?? 0);
        $company_id= (int)($_POST['company_id']?? 0);
        $job_type  = trim($_POST['job_type']   ?? '');
        $add_req   = trim($_POST['add_req']    ?? '');
        if ($oid && $job_id && $company_id && $job_type) {
            $pdo->prepare("UPDATE job_offer SET job_id=?,company_id=?,job_type=? WHERE offer_id=?")
                ->execute([$job_id, $company_id, $job_type, $oid]);
            $pdo->prepare("DELETE FROM additional_requirement WHERE offer_id=?")->execute([$oid]);
            if ($add_req !== '') {
                $pdo->prepare("INSERT INTO additional_requirement (offer_id,requirement) VALUES (?,?)")
                    ->execute([$oid, $add_req]);
            }
            $_SESSION['jm_flash'] = ['msg'=>'Job offer updated successfully.','type'=>'ok'];
        } else { $_SESSION['jm_flash'] = ['msg'=>'All required fields must be filled.','type'=>'err']; }
        header("Location: job_management.php?tab=offers"); exit;
    }

    if ($action === 'delete_offer') {
        $oid = (int)($_POST['offer_id'] ?? 0);
        if ($oid) {
            $pdo->prepare("DELETE FROM job_offer WHERE offer_id=?")->execute([$oid]);
            $_SESSION['jm_flash'] = ['msg'=>'Job offer deleted.','type'=>'ok'];
        }
        header("Location: job_management.php?tab=offers"); exit;
    }

    // ── COMPANY actions ───────────────────────────────────────
    if ($action === 'add_company') {
        $name    = trim($_POST['company_name']     ?? '');
        $email   = trim($_POST['company_email']    ?? '');
        $loc     = trim($_POST['company_location'] ?? '');
        $website = trim($_POST['company_website']  ?? '');
        if ($name) {
            $pdo->prepare("INSERT INTO company (company_name,company_email,company_location,company_website) VALUES (?,?,?,?)")
                ->execute([$name, $email, $loc, $website]);
            $_SESSION['jm_flash'] = ['msg'=>'Company added successfully.','type'=>'ok'];
        } else { $_SESSION['jm_flash'] = ['msg'=>'Company name is required.','type'=>'err']; }
        header("Location: job_management.php?tab=companies"); exit;
    }

    if ($action === 'edit_company') {
        $cid     = (int)($_POST['company_id']      ?? 0);
        $name    = trim($_POST['company_name']     ?? '');
        $email   = trim($_POST['company_email']    ?? '');
        $loc     = trim($_POST['company_location'] ?? '');
        $website = trim($_POST['company_website']  ?? '');
        if ($cid && $name) {
            $pdo->prepare("UPDATE company SET company_name=?,company_email=?,company_location=?,company_website=? WHERE company_id=?")
                ->execute([$name, $email, $loc, $website, $cid]);
            $_SESSION['jm_flash'] = ['msg'=>'Company updated successfully.','type'=>'ok'];
        } else { $_SESSION['jm_flash'] = ['msg'=>'Company name is required.','type'=>'err']; }
        header("Location: job_management.php?tab=companies"); exit;
    }

    if ($action === 'delete_company') {
        $cid = (int)($_POST['company_id'] ?? 0);
        if ($cid) {
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM job_offer WHERE company_id=?");
            $cnt->execute([$cid]);
            if ($cnt->fetchColumn() > 0) {
                $_SESSION['jm_flash'] = ['msg'=>'Cannot delete: company has active job offers. Remove those first.','type'=>'err'];
            } else {
                $pdo->prepare("DELETE FROM company WHERE company_id=?")->execute([$cid]);
                $_SESSION['jm_flash'] = ['msg'=>'Company deleted.','type'=>'ok'];
            }
        }
        header("Location: job_management.php?tab=companies"); exit;
    }

    // ── JOB actions ───────────────────────────────────────────
    if ($action === 'add_job') {
        $job_name   = trim($_POST['job_name']        ?? '');
        $job_desc   = trim($_POST['job_description'] ?? '');
        $industries = $_POST['industries']    ?? [];
        $matches    = $_POST['match_elements']?? [];
        $reqs       = array_filter(array_map('trim', (array)($_POST['requirements'] ?? [])));

        if ($job_name === '') {
            $_SESSION['jm_flash'] = ['msg'=>'Job name is required.','type'=>'err'];
            header("Location: job_management.php?tab=jobs"); exit;
        }
        $pdo->prepare("INSERT INTO job (job_name,job_description) VALUES (?,?)")
            ->execute([$job_name, $job_desc]);
        $jid = (int)$pdo->lastInsertId();

        foreach ($industries as $ind_id) {
            $pdo->prepare("INSERT INTO job_industry (job_id,ind_id) VALUES (?,?)")->execute([$jid,(int)$ind_id]);
        }
        foreach ($matches as $mid) {
            $pdo->prepare("INSERT INTO job_match (job_id,match_id) VALUES (?,?)")->execute([$jid,(int)$mid]);
        }
        foreach ($reqs as $req) {
            $pdo->prepare("INSERT INTO general_requirement (job_id,requirement) VALUES (?,?)")->execute([$jid,$req]);
        }
        $_SESSION['jm_flash'] = ['msg'=>'Job added successfully.','type'=>'ok'];
        header("Location: job_management.php?tab=jobs"); exit;
    }

    if ($action === 'edit_job') {
        $jid        = (int)($_POST['job_id']         ?? 0);
        $job_name   = trim($_POST['job_name']        ?? '');
        $job_desc   = trim($_POST['job_description'] ?? '');
        $industries = $_POST['industries']    ?? [];
        $matches    = $_POST['match_elements']?? [];
        $reqs       = array_filter(array_map('trim', (array)($_POST['requirements'] ?? [])));

        if (!$jid || $job_name === '') {
            $_SESSION['jm_flash'] = ['msg'=>'Job name is required.','type'=>'err'];
            header("Location: job_management.php?tab=jobs"); exit;
        }
        $pdo->prepare("UPDATE job SET job_name=?,job_description=? WHERE job_id=?")->execute([$job_name,$job_desc,$jid]);
        $pdo->prepare("DELETE FROM job_industry        WHERE job_id=?")->execute([$jid]);
        $pdo->prepare("DELETE FROM job_match           WHERE job_id=?")->execute([$jid]);
        $pdo->prepare("DELETE FROM general_requirement WHERE job_id=?")->execute([$jid]);

        foreach ($industries as $ind_id) {
            $pdo->prepare("INSERT INTO job_industry (job_id,ind_id) VALUES (?,?)")->execute([$jid,(int)$ind_id]);
        }
        foreach ($matches as $mid) {
            $pdo->prepare("INSERT INTO job_match (job_id,match_id) VALUES (?,?)")->execute([$jid,(int)$mid]);
        }
        foreach ($reqs as $req) {
            $pdo->prepare("INSERT INTO general_requirement (job_id,requirement) VALUES (?,?)")->execute([$jid,$req]);
        }
        $_SESSION['jm_flash'] = ['msg'=>'Job updated successfully.','type'=>'ok'];
        header("Location: job_management.php?tab=jobs"); exit;
    }

    if ($action === 'delete_job') {
        $jid = (int)($_POST['job_id'] ?? 0);
        if ($jid) {
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM job_offer WHERE job_id=?");
            $cnt->execute([$jid]);
            if ($cnt->fetchColumn() > 0) {
                $_SESSION['jm_flash'] = ['msg'=>'Cannot delete: job has active offers. Remove those first.','type'=>'err'];
            } else {
                $pdo->prepare("DELETE FROM job WHERE job_id=?")->execute([$jid]);
                $_SESSION['jm_flash'] = ['msg'=>'Job deleted.','type'=>'ok'];
            }
        }
        header("Location: job_management.php?tab=jobs"); exit;
    }
}

if ($flash === '' && isset($_GET['flash'])) {
    $flash     = $_GET['flash'];
    $flashType = $_GET['ft'] ?? 'ok';
}
if (isset($_SESSION['jm_flash'])) {
    $flash     = $_SESSION['jm_flash']['msg'];
    $flashType = $_SESSION['jm_flash']['type'];
    unset($_SESSION['jm_flash']);
}

// ── Pagination ───────────────────────────────────────────────
$perPage = 10;
$pageOff = function(string $t) use ($perPage): int {
    $p = max(1, (int)($_GET['p_'.$t] ?? 1));
    return ($p - 1) * $perPage;
};
$pageNum = function(string $t): int {
    return max(1, (int)($_GET['p_'.$t] ?? 1));
};

// ── Load data for each tab ────────────────────────────────────
// Offers
$searchOffer    = trim($_GET['so'] ?? '');
$filterJobType  = trim($_GET['ft_jo'] ?? '');
$offerWhere     = "WHERE 1=1";
$offerParams    = [];
if ($searchOffer) {
    $offerWhere .= " AND (j.job_name LIKE ? OR c.company_name LIKE ?)";
    $offerParams[] = "%$searchOffer%";
    $offerParams[] = "%$searchOffer%";
}
if ($filterJobType) {
    $offerWhere .= " AND jo.job_type = ?";
    $offerParams[] = $filterJobType;
}
$offerTotal = $pdo->prepare("SELECT COUNT(*) FROM job_offer jo JOIN job j ON jo.job_id=j.job_id JOIN company c ON jo.company_id=c.company_id $offerWhere");
$offerTotal->execute($offerParams);
$offerTotal = (int)$offerTotal->fetchColumn();
$offerPages = max(1, (int)ceil($offerTotal / $perPage));

$offerStmt = $pdo->prepare(
    "SELECT jo.offer_id,j.job_id,j.job_name,c.company_id,c.company_name,jo.job_type,
            GROUP_CONCAT(DISTINCT i.industry ORDER BY i.industry SEPARATOR ', ') AS industries,
            (SELECT requirement FROM additional_requirement WHERE offer_id=jo.offer_id LIMIT 1) AS add_req
     FROM job_offer jo
     JOIN job j ON jo.job_id=j.job_id
     JOIN company c ON jo.company_id=c.company_id
     LEFT JOIN job_industry ji ON ji.job_id=j.job_id
     LEFT JOIN industry i ON i.ind_id=ji.ind_id
     $offerWhere
     GROUP BY jo.offer_id ORDER BY jo.offer_id DESC
     LIMIT $perPage OFFSET ".$pageOff('offers')
);
$offerStmt->execute($offerParams);
$offers = $offerStmt->fetchAll();

// Companies
$searchCo = trim($_GET['sc'] ?? '');
$coWhere  = $searchCo ? "WHERE company_name LIKE ? OR company_location LIKE ?" : "";
$coParams = $searchCo ? ["%$searchCo%","%$searchCo%"] : [];
$coTotal  = $pdo->prepare("SELECT COUNT(*) FROM company $coWhere");
$coTotal->execute($coParams);
$coTotal  = (int)$coTotal->fetchColumn();
$coPages  = max(1,(int)ceil($coTotal/$perPage));

$coStmt = $pdo->prepare("SELECT * FROM company $coWhere ORDER BY company_id DESC LIMIT $perPage OFFSET ".$pageOff('companies'));
$coStmt->execute($coParams);
$companies = $coStmt->fetchAll();

// Jobs
$searchJob = trim($_GET['sj'] ?? '');
$jobWhere  = $searchJob ? "WHERE j.job_name LIKE ?" : "";
$jobParams = $searchJob ? ["%$searchJob%"] : [];
$jobTotal  = $pdo->prepare("SELECT COUNT(*) FROM job j $jobWhere");
$jobTotal->execute($jobParams);
$jobTotal  = (int)$jobTotal->fetchColumn();
$jobPages  = max(1,(int)ceil($jobTotal/$perPage));

$jobStmt = $pdo->prepare(
    "SELECT j.job_id, j.job_name, j.job_description,
            GROUP_CONCAT(DISTINCT i.industry ORDER BY i.industry SEPARATOR ', ')   AS industries,
            GROUP_CONCAT(DISTINCT me.match_element ORDER BY me.match_id SEPARATOR ', ') AS elements,
            COUNT(DISTINCT gr.requirement) AS req_count
     FROM job j
     LEFT JOIN job_industry ji ON ji.job_id=j.job_id
     LEFT JOIN industry i ON i.ind_id=ji.ind_id
     LEFT JOIN job_match jm ON jm.job_id=j.job_id
     LEFT JOIN match_elements me ON me.match_id=jm.match_id
     LEFT JOIN general_requirement gr ON gr.job_id=j.job_id
     $jobWhere
     GROUP BY j.job_id ORDER BY j.job_id DESC
     LIMIT $perPage OFFSET ".$pageOff('jobs')
);
$jobStmt->execute($jobParams);
$jobs = $jobStmt->fetchAll();

// Reference data for form dropdowns
$allJobs       = $pdo->query("SELECT job_id,job_name FROM job ORDER BY job_name")->fetchAll();
$allCompanies  = $pdo->query("SELECT company_id,company_name FROM company ORDER BY company_name")->fetchAll();
$allIndustries = $pdo->query("SELECT ind_id,industry FROM industry ORDER BY industry")->fetchAll();
$allMatches    = $pdo->query("SELECT match_id,match_element FROM match_elements ORDER BY match_id")->fetchAll();
$allJobTypes   = ['Full Time','Part Time','Contract','Internship'];

// For edit forms — pre-load selected values
function getJobIndustries(PDO $pdo, int $jid): array {
    return $pdo->prepare("SELECT ind_id FROM job_industry WHERE job_id=?")
               ->execute([$jid]) ? [] : [];
}
function selectedInds(PDO $pdo, int $jid): array {
    $s = $pdo->prepare("SELECT ind_id FROM job_industry WHERE job_id=?");
    $s->execute([$jid]);
    return array_column($s->fetchAll(), 'ind_id');
}
function selectedMatches(PDO $pdo, int $jid): array {
    $s = $pdo->prepare("SELECT match_id FROM job_match WHERE job_id=?");
    $s->execute([$jid]);
    return array_column($s->fetchAll(), 'match_id');
}
function getReqs(PDO $pdo, int $jid): array {
    $s = $pdo->prepare("SELECT requirement FROM general_requirement WHERE job_id=?");
    $s->execute([$jid]);
    return array_column($s->fetchAll(), 'requirement');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Job Management – ModuleMap Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    :root{--bg-page:#C4A882;--bg-card:#D4C9BD;--nav:#3B2F2A;--accent:#111;--muted:#555;--font:'DM Sans',sans-serif;}
    body{font-family:var(--font);background:var(--bg-page);min-height:100vh;display:flex;flex-direction:column;}
    .content{flex:1;padding:32px 36px;max-width:1300px;width:100%;margin:0 auto;}
    .page-heading{font-size:24px;font-weight:700;color:var(--accent);margin-bottom:4px;}
    .page-sub{font-size:15px;color:var(--muted);margin-bottom:20px;}
    /* flash */
    .flash{padding:10px 16px;border-radius:10px;font-size:13px;font-weight:600;margin-bottom:20px;}
    .flash.ok {background:#dcfce7;color:#166534;border-left:4px solid #166534;}
    .flash.err{background:#fde8e8;color:#b91c1c;border-left:4px solid #b91c1c;}
    /* inner tabs */
    .inner-tabs{display:flex;border-bottom:2px solid rgba(0,0,0,0.1);margin-bottom:22px;}
    .itab{padding:10px 22px;font-size:14px;font-weight:600;color:var(--muted);cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px;transition:all .15s;text-decoration:none;}
    .itab:hover,.itab.active{color:var(--accent);border-bottom-color:var(--accent);}
    /* toolbar */
    .toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;}
    .t-search{display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
    .t-search input,.t-search select{height:36px;padding:0 12px;border:1px solid #bbb;border-radius:8px;font-family:var(--font);font-size:13px;background:#fff;}
    .t-search input{width:220px;}
    /* table */
    .tbl-wrap{overflow-x:auto;border-radius:14px;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.07);}
    table{width:100%;border-collapse:collapse;font-size:13px;}
    thead tr{background:#3B2F2A;color:#fff;}
    thead th{padding:12px 14px;text-align:left;font-weight:600;white-space:nowrap;}
    tbody tr{border-bottom:1px solid #eee;}
    tbody tr:hover{background:#faf7f3;}
    tbody tr:last-child{border-bottom:none;}
    tbody td{padding:11px 14px;color:#333;vertical-align:middle;}
    .tag{display:inline-block;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:600;}
    .tag-green{background:#dcfce7;color:#166534;}
    .tag-blue {background:#dbeafe;color:#1d4ed8;}
    .tag-amber{background:#fef9c3;color:#854d0e;}
    .tag-gray {background:#f3f4f6;color:#374151;}
    .tag-pur  {background:#ede9fe;color:#5b21b6;}
    /* buttons */
    .btn{display:inline-block;height:36px;padding:0 18px;background:#111;color:#fff;border:none;border-radius:30px;font-family:var(--font);font-size:13px;font-weight:600;cursor:pointer;text-align:center;text-decoration:none;}
    .btn:hover{background:#333;}
    .btn.sm{height:30px;padding:0 14px;font-size:12px;}
    .btn.out{background:transparent;border:2px solid #111;color:#111;}
    .btn.out:hover{background:#111;color:#fff;}
    .btn.red{background:#b91c1c;}.btn.red:hover{background:#991b1b;}
    .btn.sec{background:#5f5a55;}.btn.sec:hover{background:#403d3a;}
    .ag{display:flex;gap:6px;}
    /* pagination */
    .pagination{display:flex;justify-content:center;align-items:center;gap:6px;margin-top:22px;flex-wrap:wrap;}
    .pg-btn{display:inline-block;height:36px;min-width:36px;padding:0 12px;line-height:36px;border-radius:8px;font-size:13px;font-weight:600;text-align:center;text-decoration:none;color:var(--accent);background:var(--bg-card);box-shadow:0 1px 3px rgba(0,0,0,.1);transition:background .15s;}
    .pg-btn:hover{background:#c8b89a;}
    .pg-btn.active{background:var(--nav);color:#fff;pointer-events:none;}
    .pg-btn.disabled{opacity:.4;pointer-events:none;}
    .pg-ellipsis{color:var(--muted);font-size:14px;padding:0 4px;}
    .results-meta{font-size:13px;color:var(--muted);margin-bottom:12px;}
    .results-meta strong{color:var(--accent);}
    /* modal */
    .overlay{position:fixed;inset:0;background:rgba(0,0,0,.35);display:none;align-items:center;justify-content:center;z-index:9999;}
    .overlay.open{display:flex;}
    .modal{background:#D4C9BD;border-radius:18px;padding:28px 32px;width:100%;box-shadow:0 16px 48px rgba(0,0,0,.25);max-height:88vh;overflow-y:auto;}
    .mtitle{font-size:19px;font-weight:700;margin-bottom:18px;}
    .field{margin-bottom:14px;}
    .field label{display:block;font-size:13px;font-weight:600;margin-bottom:5px;}
    .inp{width:100%;height:42px;padding:0 12px;border:1px solid #bbb;border-radius:8px;background:#fff;font-family:var(--font);font-size:13px;color:#111;outline:none;}
    .inp:focus{border-color:#111;}
    .sel{width:100%;height:42px;padding:0 12px;border:1px solid #bbb;border-radius:8px;background:#fff;font-family:var(--font);font-size:13px;}
    .textarea{width:100%;padding:10px 12px;border:1px solid #bbb;border-radius:8px;background:#fff;font-family:var(--font);font-size:13px;resize:vertical;min-height:80px;}
    .frow{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    .mactions{display:flex;gap:10px;margin-top:18px;justify-content:flex-end;}
    /* checkbox grid */
    .cb-box{background:#fff;border:1px solid #bbb;border-radius:8px;padding:10px 12px;}
    .cb-section{font-size:11px;font-weight:700;color:#aaa;letter-spacing:.05em;margin-bottom:6px;margin-top:10px;}
    .cb-section:first-child{margin-top:0;}
    .cb-grid-4{display:grid;grid-template-columns:repeat(4,1fr);gap:4px 8px;}
    .cb-grid-2{display:grid;grid-template-columns:repeat(2,1fr);gap:4px 8px;}
    .cb-lbl{font-size:13px;font-weight:400;display:flex;align-items:center;gap:5px;cursor:pointer;margin-bottom:0;}
    .cb-lbl input[type=checkbox]{width:auto;}
    /* dynamic req list */
    .req-list{display:flex;flex-direction:column;gap:7px;}
    .req-row{display:flex;gap:8px;align-items:center;}
    .req-row .inp{flex:1;}
    .req-rm{background:none;border:none;color:#b91c1c;font-size:20px;cursor:pointer;line-height:1;padding:0 4px;}
    .add-req-btn{margin-top:7px;font-family:var(--font);font-size:13px;font-weight:600;color:#3B2F2A;background:none;border:1px dashed #aaa;border-radius:8px;padding:6px 12px;cursor:pointer;width:100%;}
    /* tag type colours for job_type */
    .jt-Full-Time  {background:#dcfce7;color:#166534;}
    .jt-Part-Time  {background:#f3f4f6;color:#374151;}
    .jt-Contract    {background:#fef9c3;color:#854d0e;}
    .jt-Internship  {background:#dbeafe;color:#1d4ed8;}
    .overlay .modal{display:block;position:relative;top:auto;left:auto;transform:none;animation:none;width:100%;max-height:88vh;overflow-y:auto;}
    @media(max-width:900px){.content{padding:20px 16px 75px;}.toolbar{gap:8px;}.tb-btn{margin-left:0;}}
  </style>
</head>
<body>
<?php include __DIR__ . '/mmheader.php'; ?>
<div class="content">
  <div class="page-heading">Job Management</div>
  <div class="page-sub">Add, edit, and delete job offers, companies, and jobs.</div>

  <?php if ($flash !== ''): ?>
    <div class="flash <?= htmlspecialchars($flashType) ?>"><?= htmlspecialchars($flash) ?></div>
  <?php endif; ?>

  <!-- Inner tabs -->
  <div class="inner-tabs">
    <a href="?tab=offers"    class="itab <?= $tab==='offers'   ?'active':'' ?>">Job Offers</a>
    <a href="?tab=companies" class="itab <?= $tab==='companies'?'active':'' ?>">Companies</a>
    <a href="?tab=jobs"      class="itab <?= $tab==='jobs'     ?'active':'' ?>">Jobs</a>
  </div>

  <?php /* ══════════════ TAB: JOB OFFERS ══════════════ */ if ($tab==='offers'): ?>
  <form method="GET" action="">
    <input type="hidden" name="tab" value="offers"/>
    <div class="toolbar">
      <div class="t-search">
        <input type="text" name="so" placeholder="Search job or company…" value="<?= htmlspecialchars($searchOffer) ?>"/>
        <select name="ft_jo">
          <option value="">All Job Types</option>
          <?php foreach($allJobTypes as $jt): ?>
          <option value="<?= $jt ?>" <?= $filterJobType===$jt?'selected':'' ?>><?= $jt ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filter</button>
        <a href="?tab=offers" class="btn out">Reset</a>
      </div>
      <button type="button" class="btn" onclick="openModal('modal-add-offer')">+ Add Job Offer</button>
    </div>
  </form>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>#</th><th>Job Title</th><th>Company</th><th>Job Type</th><th>Industries</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if ($offers): foreach($offers as $o): ?>
        <tr>
          <td><?= $o['offer_id'] ?></td>
          <td><?= htmlspecialchars($o['job_name']) ?></td>
          <td><?= htmlspecialchars($o['company_name']) ?></td>
          <td><span class="tag <?= 'jt-'.str_replace(' ','-',$o['job_type']) ?>"><?= htmlspecialchars($o['job_type']) ?></span></td>
          <td style="font-size:12px;"><?= htmlspecialchars($o['industries'] ?? '—') ?></td>
          <td><div class="ag">
            <button class="btn sm sec" onclick="openEditOffer(<?= htmlspecialchars(json_encode($o)) ?>)">Edit</button>
            <form method="POST" onsubmit="return confirm('Delete this offer?');" style="margin:0;">
              <input type="hidden" name="action"   value="delete_offer"/>
              <input type="hidden" name="offer_id" value="<?= $o['offer_id'] ?>"/>
              <button type="submit" class="btn sm red">Delete</button>
            </form>
          </div></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="6" style="text-align:center;color:#888;padding:24px;">No job offers found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($offerPages > 1):
    $cp = max(1, $pageNum('offers'));
    $qsOffer = function(int $p) use ($searchOffer, $filterJobType): string {
        return '?' . http_build_query(array_filter(['tab'=>'offers','so'=>$searchOffer,'ft_jo'=>$filterJobType,'p_offers'=>$p], fn($v)=>$v!==''));
    };
  ?>
  <div class="pagination">
    <a href="<?= $qsOffer($cp - 1) ?>" class="pg-btn <?= $cp <= 1 ? 'disabled' : '' ?>">‹</a>
    <?php
      $from = max(1, $cp - 2);
      $to   = min($offerPages, $cp + 2);
      if ($from > 1) { echo '<a href="'.$qsOffer(1).'" class="pg-btn">1</a>'; if ($from > 2) echo '<span class="pg-ellipsis">…</span>'; }
      for ($i = $from; $i <= $to; $i++) {
          echo '<a href="'.$qsOffer($i).'" class="pg-btn '.($i===$cp?'active':'').'">'.$i.'</a>';
      }
      if ($to < $offerPages) { if ($to < $offerPages - 1) echo '<span class="pg-ellipsis">…</span>'; echo '<a href="'.$qsOffer($offerPages).'" class="pg-btn">'.$offerPages.'</a>'; }
    ?>
    <a href="<?= $qsOffer($cp + 1) ?>" class="pg-btn <?= $cp >= $offerPages ? 'disabled' : '' ?>">›</a>
  </div>
  <?php endif; ?>

  <?php /* ══════════════ TAB: COMPANIES ══════════════ */ elseif($tab==='companies'): ?>
  <form method="GET" action="">
    <input type="hidden" name="tab" value="companies"/>
    <div class="toolbar">
      <div class="t-search">
        <input type="text" name="sc" placeholder="Search company name or location…" value="<?= htmlspecialchars($searchCo) ?>"/>
        <button type="submit" class="btn">Filter</button>
        <a href="?tab=companies" class="btn out">Reset</a>
      </div>
      <button type="button" class="btn" onclick="openModal('modal-add-company')">+ Add Company</button>
    </div>
  </form>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>#</th><th>Company Name</th><th>Email</th><th>Location</th><th>Website</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if($companies): foreach($companies as $c): ?>
        <tr>
          <td><?= $c['company_id'] ?></td>
          <td><?= htmlspecialchars($c['company_name']) ?></td>
          <td style="font-size:12px;"><?= htmlspecialchars($c['company_email']) ?></td>
          <td><?= htmlspecialchars($c['company_location']) ?></td>
          <td style="font-size:12px;"><?= htmlspecialchars($c['company_website']) ?></td>
          <td><div class="ag">
            <button class="btn sm sec" onclick="openEditCompany(<?= htmlspecialchars(json_encode($c)) ?>)">Edit</button>
            <form method="POST" onsubmit="return confirm('Delete this company?');" style="margin:0;">
              <input type="hidden" name="action"     value="delete_company"/>
              <input type="hidden" name="company_id" value="<?= $c['company_id'] ?>"/>
              <button type="submit" class="btn sm red">Delete</button>
            </form>
          </div></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="6" style="text-align:center;color:#888;padding:24px;">No companies found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($coPages > 1):
    $cp = max(1, $pageNum('companies'));
    $qsCo = function(int $p) use ($searchCo): string {
        return '?' . http_build_query(array_filter(['tab'=>'companies','sc'=>$searchCo,'p_companies'=>$p], fn($v)=>$v!==''));
    };
  ?>
  <div class="pagination">
    <a href="<?= $qsCo($cp - 1) ?>" class="pg-btn <?= $cp <= 1 ? 'disabled' : '' ?>">‹</a>
    <?php
      $from = max(1, $cp - 2);
      $to   = min($coPages, $cp + 2);
      if ($from > 1) { echo '<a href="'.$qsCo(1).'" class="pg-btn">1</a>'; if ($from > 2) echo '<span class="pg-ellipsis">…</span>'; }
      for ($i = $from; $i <= $to; $i++) {
          echo '<a href="'.$qsCo($i).'" class="pg-btn '.($i===$cp?'active':'').'">'.$i.'</a>';
      }
      if ($to < $coPages) { if ($to < $coPages - 1) echo '<span class="pg-ellipsis">…</span>'; echo '<a href="'.$qsCo($coPages).'" class="pg-btn">'.$coPages.'</a>'; }
    ?>
    <a href="<?= $qsCo($cp + 1) ?>" class="pg-btn <?= $cp >= $coPages ? 'disabled' : '' ?>">›</a>
  </div>
  <?php endif; ?>

  <?php /* ══════════════ TAB: JOBS ══════════════ */ else: ?>
  <form method="GET" action="">
    <input type="hidden" name="tab" value="jobs"/>
    <div class="toolbar">
      <div class="t-search">
        <input type="text" name="sj" placeholder="Search job name…" value="<?= htmlspecialchars($searchJob) ?>"/>
        <button type="submit" class="btn">Filter</button>
        <a href="?tab=jobs" class="btn out">Reset</a>
      </div>
      <button type="button" class="btn" onclick="openModal('modal-add-job')">+ Add Job</button>
    </div>
  </form>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>#</th><th>Job Name</th><th>Industries</th><th>Match Elements</th><th>Requirements</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if($jobs): foreach($jobs as $j):
          $elems = $j['elements'] ? explode(', ',$j['elements']) : [];
          $shown = array_slice($elems,0,2);
          $more  = count($elems) - count($shown);
        ?>
        <tr>
          <td><?= $j['job_id'] ?></td>
          <td><strong><?= htmlspecialchars($j['job_name']) ?></strong></td>
          <td style="font-size:12px;"><?= htmlspecialchars($j['industries'] ?? '—') ?></td>
          <td>
            <?php foreach($shown as $el): ?><span class="tag tag-pur"><?= htmlspecialchars($el) ?></span> <?php endforeach; ?>
            <?php if($more>0): ?><span style="font-size:11px;color:#888;">+<?=$more?> more</span><?php endif; ?>
          </td>
          <td><?= $j['req_count'] ?> req<?= $j['req_count']!=1?'s':'' ?></td>
          <td><div class="ag">
            <button class="btn sm sec" onclick="openEditJob(<?= $j['job_id'] ?>)">Edit</button>
            <form method="POST" onsubmit="return confirm('Delete this job?');" style="margin:0;">
              <input type="hidden" name="action" value="delete_job"/>
              <input type="hidden" name="job_id" value="<?= $j['job_id'] ?>"/>
              <button type="submit" class="btn sm red">Delete</button>
            </form>
          </div></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="6" style="text-align:center;color:#888;padding:24px;">No jobs found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($jobPages > 1):
    $cp = max(1, $pageNum('jobs'));
    $qsJob = function(int $p) use ($searchJob): string {
        return '?' . http_build_query(array_filter(['tab'=>'jobs','sj'=>$searchJob,'p_jobs'=>$p], fn($v)=>$v!==''));
    };
  ?>
  <div class="pagination">
    <a href="<?= $qsJob($cp - 1) ?>" class="pg-btn <?= $cp <= 1 ? 'disabled' : '' ?>">‹</a>
    <?php
      $from = max(1, $cp - 2);
      $to   = min($jobPages, $cp + 2);
      if ($from > 1) { echo '<a href="'.$qsJob(1).'" class="pg-btn">1</a>'; if ($from > 2) echo '<span class="pg-ellipsis">…</span>'; }
      for ($i = $from; $i <= $to; $i++) {
          echo '<a href="'.$qsJob($i).'" class="pg-btn '.($i===$cp?'active':'').'">'.$i.'</a>';
      }
      if ($to < $jobPages) { if ($to < $jobPages - 1) echo '<span class="pg-ellipsis">…</span>'; echo '<a href="'.$qsJob($jobPages).'" class="pg-btn">'.$jobPages.'</a>'; }
    ?>
    <a href="<?= $qsJob($cp + 1) ?>" class="pg-btn <?= $cp >= $jobPages ? 'disabled' : '' ?>">›</a>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<!-- ══════════════ MODALS ══════════════ -->

<!-- Add Job Offer -->
<div id="modal-add-offer" class="overlay" onclick="if(event.target===this)closeModal(this.id)">
  <div class="modal" style="max-width:500px;">
    <div class="mtitle">Add New Job Offer</div>
    <form method="POST">
      <input type="hidden" name="action" value="add_offer"/>
      <div class="field"><label>Job Title</label>
        <select class="sel" name="job_id" required>
          <option value="">Select a Job</option>
          <?php foreach($allJobs as $j): ?><option value="<?=$j['job_id']?>"><?= htmlspecialchars($j['job_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Company</label>
        <select class="sel" name="company_id" required>
          <option value="">Select a Company</option>
          <?php foreach($allCompanies as $c): ?><option value="<?=$c['company_id']?>"><?= htmlspecialchars($c['company_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Job Type</label>
        <select class="sel" name="job_type" required>
          <option value="">Select Job Type</option>
          <?php foreach($allJobTypes as $jt): ?><option value="<?=$jt?>"><?=$jt?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Additional Requirement <span style="font-weight:400;color:#888;">(optional)</span></label>
        <input class="inp" type="text" name="add_req" placeholder="e.g. Azure certification preferred"/></div>
      <div class="mactions">
        <button type="button" class="btn out" onclick="closeModal('modal-add-offer')">Cancel</button>
        <button type="submit" class="btn">Add Offer</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Job Offer -->
<div id="modal-edit-offer" class="overlay" onclick="if(event.target===this)closeModal(this.id)">
  <div class="modal" style="max-width:500px;">
    <div class="mtitle">Edit Job Offer</div>
    <form method="POST" id="edit-offer-form">
      <input type="hidden" name="action"   value="edit_offer"/>
      <input type="hidden" name="offer_id" id="eof-id"/>
      <div class="field"><label>Job Title</label>
        <select class="sel" name="job_id" id="eof-job" required>
          <?php foreach($allJobs as $j): ?><option value="<?=$j['job_id']?>"><?= htmlspecialchars($j['job_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Company</label>
        <select class="sel" name="company_id" id="eof-company" required>
          <?php foreach($allCompanies as $c): ?><option value="<?=$c['company_id']?>"><?= htmlspecialchars($c['company_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Job Type</label>
        <select class="sel" name="job_type" id="eof-type" required>
          <?php foreach($allJobTypes as $jt): ?><option value="<?=$jt?>"><?=$jt?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label>Additional Requirement</label>
        <input class="inp" type="text" name="add_req" id="eof-addreq"/></div>
      <div class="mactions">
        <button type="button" class="btn out" onclick="closeModal('modal-edit-offer')">Cancel</button>
        <button type="submit" class="btn">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Company -->
<div id="modal-add-company" class="overlay" onclick="if(event.target===this)closeModal(this.id)">
  <div class="modal" style="max-width:480px;">
    <div class="mtitle">Add New Company</div>
    <form method="POST">
      <input type="hidden" name="action" value="add_company"/>
      <div class="field"><label>Company Name</label>
        <input class="inp" type="text" name="company_name" placeholder="e.g. Microsoft Malaysia" required/></div>
      <div class="frow">
        <div class="field"><label>Email Address</label>
          <input class="inp" type="email" name="company_email" placeholder="careers@company.com"/></div>
        <div class="field"><label>Location</label>
          <input class="inp" type="text" name="company_location" placeholder="e.g. Kuala Lumpur"/></div>
      </div>
      <div class="field"><label>Website</label>
        <input class="inp" type="text" name="company_website" placeholder="e.g. www.company.com"/></div>
      <div class="mactions">
        <button type="button" class="btn out" onclick="closeModal('modal-add-company')">Cancel</button>
        <button type="submit" class="btn">Add Company</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Company -->
<div id="modal-edit-company" class="overlay" onclick="if(event.target===this)closeModal(this.id)">
  <div class="modal" style="max-width:480px;">
    <div class="mtitle">Edit Company</div>
    <form method="POST">
      <input type="hidden" name="action"     value="edit_company"/>
      <input type="hidden" name="company_id" id="eco-id"/>
      <div class="field"><label>Company Name</label>
        <input class="inp" type="text" name="company_name" id="eco-name" required/></div>
      <div class="frow">
        <div class="field"><label>Email Address</label>
          <input class="inp" type="email" name="company_email" id="eco-email"/></div>
        <div class="field"><label>Location</label>
          <input class="inp" type="text" name="company_location" id="eco-loc"/></div>
      </div>
      <div class="field"><label>Website</label>
        <input class="inp" type="text" name="company_website" id="eco-web"/></div>
      <div class="mactions">
        <button type="button" class="btn out" onclick="closeModal('modal-edit-company')">Cancel</button>
        <button type="submit" class="btn">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Job -->
<div id="modal-add-job" class="overlay" onclick="if(event.target===this)closeModal(this.id)">
  <div class="modal" style="max-width:600px;">
    <div class="mtitle">Add New Job</div>
    <form method="POST" id="add-job-form">
      <input type="hidden" name="action" value="add_job"/>
      <div class="field"><label>Job Name</label>
        <input class="inp" type="text" name="job_name" placeholder="e.g. Software Engineer" required/></div>
      <div class="field"><label>Job Description</label>
        <textarea class="textarea" name="job_description" placeholder="Describe the role, responsibilities, and career path…"></textarea></div>
      <div class="field"><label>Industries <span style="font-weight:400;color:#888;">(select all that apply)</span></label>
        <div class="cb-box"><div class="cb-grid-2">
          <?php foreach($allIndustries as $ind): ?>
          <label class="cb-lbl"><input type="checkbox" name="industries[]" value="<?=$ind['ind_id']?>"> <?= htmlspecialchars($ind['industry']) ?></label>
          <?php endforeach; ?>
        </div></div></div>
      <div class="field"><label>Match Elements <span style="font-weight:400;color:#888;">(personality &amp; career drivers)</span></label>
        <div class="cb-box">
          <div class="cb-section">MBTI PERSONALITY TYPES</div>
          <div class="cb-grid-4">
            <?php foreach($allMatches as $m): if($m['match_id']>16)break; ?>
            <label class="cb-lbl"><input type="checkbox" name="match_elements[]" value="<?=$m['match_id']?>"> <?= htmlspecialchars($m['match_element']) ?></label>
            <?php endforeach; ?>
          </div>
          <div class="cb-section">CAREER DRIVERS</div>
          <div class="cb-grid-2">
            <?php foreach($allMatches as $m): if($m['match_id']<=16)continue; ?>
            <label class="cb-lbl"><input type="checkbox" name="match_elements[]" value="<?=$m['match_id']?>"> <?= htmlspecialchars(ucwords($m['match_element'])) ?></label>
            <?php endforeach; ?>
          </div>
        </div></div>
      <div class="field"><label>General Requirements</label>
        <div class="req-list" id="add-req-list">
          <div class="req-row"><input class="inp" type="text" name="requirements[]" placeholder="e.g. Bachelor's degree in Computer Science"/><button type="button" class="req-rm" onclick="rmReq(this)">×</button></div>
        </div>
        <button type="button" class="add-req-btn" onclick="addReq('add-req-list')">+ Add Requirement</button>
      </div>
      <div class="mactions">
        <button type="button" class="btn out" onclick="closeModal('modal-add-job')">Cancel</button>
        <button type="submit" class="btn">Add Job</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Job (populated via AJAX-like fetch on button click) -->
<div id="modal-edit-job" class="overlay" onclick="if(event.target===this)closeModal(this.id)">
  <div class="modal" style="max-width:600px;">
    <div class="mtitle">Edit Job</div>
    <form method="POST" id="edit-job-form">
      <input type="hidden" name="action" value="edit_job"/>
      <input type="hidden" name="job_id" id="ejob-id"/>
      <div class="field"><label>Job Name</label>
        <input class="inp" type="text" name="job_name" id="ejob-name" required/></div>
      <div class="field"><label>Job Description</label>
        <textarea class="textarea" name="job_description" id="ejob-desc"></textarea></div>
      <div class="field"><label>Industries</label>
        <div class="cb-box"><div class="cb-grid-2" id="ejob-industries">
          <?php foreach($allIndustries as $ind): ?>
          <label class="cb-lbl"><input type="checkbox" class="ejob-ind" name="industries[]" value="<?=$ind['ind_id']?>"> <?= htmlspecialchars($ind['industry']) ?></label>
          <?php endforeach; ?>
        </div></div></div>
      <div class="field"><label>Match Elements</label>
        <div class="cb-box">
          <div class="cb-section">MBTI PERSONALITY TYPES</div>
          <div class="cb-grid-4">
            <?php foreach($allMatches as $m): if($m['match_id']>16)break; ?>
            <label class="cb-lbl"><input type="checkbox" class="ejob-match" name="match_elements[]" value="<?=$m['match_id']?>"> <?= htmlspecialchars($m['match_element']) ?></label>
            <?php endforeach; ?>
          </div>
          <div class="cb-section">CAREER DRIVERS</div>
          <div class="cb-grid-2">
            <?php foreach($allMatches as $m): if($m['match_id']<=16)continue; ?>
            <label class="cb-lbl"><input type="checkbox" class="ejob-match" name="match_elements[]" value="<?=$m['match_id']?>"> <?= htmlspecialchars(ucwords($m['match_element'])) ?></label>
            <?php endforeach; ?>
          </div>
        </div></div>
      <div class="field"><label>General Requirements</label>
        <div class="req-list" id="edit-req-list"></div>
        <button type="button" class="add-req-btn" onclick="addReq('edit-req-list')">+ Add Requirement</button>
      </div>
      <div class="mactions">
        <button type="button" class="btn out" onclick="closeModal('modal-edit-job')">Cancel</button>
        <button type="submit" class="btn">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Job data for JS edit (embedded JSON) -->
<script>
const JOB_DATA = <?= json_encode(array_combine(
    array_column($jobs,'job_id'),
    array_map(function($j) use ($pdo){
        return [
            'job_id'          => $j['job_id'],
            'job_name'        => $j['job_name'],
            'job_description' => $j['job_description'],
            'industries'      => selectedInds($pdo,(int)$j['job_id']),
            'matches'         => selectedMatches($pdo,(int)$j['job_id']),
            'requirements'    => getReqs($pdo,(int)$j['job_id']),
        ];
    }, $jobs)
)) ?>;

function openModal(id){
    var el = document.getElementById(id);
    if (!el) return;
    if (el.classList.contains('overlay')) {
        el.classList.add('open');
    } else {
        var bg = document.getElementById('overlay');
        if (bg) bg.style.display = 'block';
        document.querySelectorAll('.modal').forEach(function(m){ m.style.display = 'none'; });
        el.style.display = 'block';
    }
}
function closeModal(id){
    if (id) {
        var el = document.getElementById(id);
        if (el && el.classList.contains('overlay')) {
            el.classList.remove('open');
            return;
        }
    }
    var bg = document.getElementById('overlay');
    if (bg) bg.style.display = 'none';
    document.querySelectorAll('.modal').forEach(function(m){ m.style.display = 'none'; });
}

function showJobValidationError(formEl, msg) {
    var existing = formEl.querySelector('.job-val-error');
    if (existing) existing.remove();
    var err = document.createElement('div');
    err.className = 'job-val-error';
    err.style.cssText = 'background:#fde8e8;color:#b91c1c;border-left:4px solid #b91c1c;padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:12px;';
    err.textContent = msg;
    var actions = formEl.querySelector('.mactions');
    formEl.insertBefore(err, actions);
    err.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function validateJobForm(formEl, reqListId, indSelector, matchSelector) {
    var jobName = formEl.querySelector('[name="job_name"]').value.trim();
    if (!jobName) {
        showJobValidationError(formEl, 'Job name is required.');
        return false;
    }
    var jobDesc = formEl.querySelector('[name="job_description"]').value.trim();
    if (!jobDesc) {
        showJobValidationError(formEl, 'Job description is required.');
        return false;
    }
    var checkedInds = formEl.querySelectorAll(indSelector + ':checked');
    if (checkedInds.length === 0) {
        showJobValidationError(formEl, 'Please select at least one industry.');
        return false;
    }
    var checkedMatches = formEl.querySelectorAll(matchSelector + ':checked');
    if (checkedMatches.length === 0) {
        showJobValidationError(formEl, 'Please select at least one match element.');
        return false;
    }
    var reqInputs = document.getElementById(reqListId).querySelectorAll('input[name="requirements[]"]');
    var hasReq = false;
    reqInputs.forEach(function(inp) { if (inp.value.trim()) hasReq = true; });
    if (!hasReq) {
        showJobValidationError(formEl, 'Please add at least one general requirement.');
        return false;
    }
    return true;
}

document.getElementById('add-job-form').addEventListener('submit', function(e) {
    if (!validateJobForm(this, 'add-req-list', 'input[name="industries[]"]', 'input[name="match_elements[]"]')) {
        e.preventDefault();
    }
});

document.getElementById('edit-job-form').addEventListener('submit', function(e) {
    if (!validateJobForm(this, 'edit-req-list', '.ejob-ind', '.ejob-match')) {
        e.preventDefault();
    }
});

function openEditOffer(o){
  document.getElementById('eof-id').value      = o.offer_id;
  document.getElementById('eof-job').value     = o.job_id;
  document.getElementById('eof-company').value = o.company_id;
  document.getElementById('eof-type').value    = o.job_type;
  document.getElementById('eof-addreq').value  = o.add_req || '';
  openModal('modal-edit-offer');
}
function openEditCompany(c){
  document.getElementById('eco-id').value    = c.company_id;
  document.getElementById('eco-name').value  = c.company_name;
  document.getElementById('eco-email').value = c.company_email;
  document.getElementById('eco-loc').value   = c.company_location;
  document.getElementById('eco-web').value   = c.company_website;
  openModal('modal-edit-company');
}
function openEditJob(jid){
  const d = JOB_DATA[jid];
  if(!d) return;
  document.getElementById('ejob-id').value   = d.job_id;
  document.getElementById('ejob-name').value = d.job_name;
  document.getElementById('ejob-desc').value = d.job_description;
  document.querySelectorAll('.ejob-ind').forEach(cb => cb.checked = d.industries.includes(+cb.value));
  document.querySelectorAll('.ejob-match').forEach(cb => cb.checked = d.matches.includes(+cb.value));
  const rl = document.getElementById('edit-req-list');
  rl.innerHTML = '';
  (d.requirements.length ? d.requirements : ['']).forEach(req => {
    const row = document.createElement('div');
    row.className = 'req-row';
    row.innerHTML = `<input class="inp" type="text" name="requirements[]" value="${req.replace(/"/g,'&quot;')}"/>` +
                    `<button type="button" class="req-rm" onclick="rmReq(this)">×</button>`;
    rl.appendChild(row);
  });
  // Clear any leftover validation error when reopening
  var existing = document.getElementById('edit-job-form').querySelector('.job-val-error');
  if (existing) existing.remove();
  openModal('modal-edit-job');
}
function addReq(listId){
  const list = document.getElementById(listId);
  const row  = document.createElement('div');
  row.className = 'req-row';
  row.innerHTML = '<input class="inp" type="text" name="requirements[]" placeholder="Add a requirement"/>' +
                  '<button type="button" class="req-rm" onclick="rmReq(this)">×</button>';
  list.appendChild(row);
}
function rmReq(btn){
  const row = btn.parentElement;
  if(row.parentElement.children.length > 1) row.remove();
}

// Auto-dismiss flash messages
(function() {
    var flash = document.querySelector('.flash');
    if (!flash) return;
    var timeout = setTimeout(function() {
        flash.style.transition = 'opacity 0.5s ease';
        flash.style.opacity = '0';
        setTimeout(function() { flash.remove(); }, 500);
    }, 4000);
    flash.addEventListener('click', function() {
        clearTimeout(timeout);
        flash.style.transition = 'opacity 0.3s ease';
        flash.style.opacity = '0';
        setTimeout(function() { flash.remove(); }, 300);
    });
})();
</script>
</body>
</html>