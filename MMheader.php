<?php
require_once __DIR__ . '/db.php';

$_mmAdmin = isset($_SESSION['admin_id']);
$_mmUser  = isset($_SESSION['user_id']);

$user    = [];
$user_id = $_SESSION['user_id'] ?? null;

if ($_mmUser) {
    $s = $pdo->prepare("SELECT * FROM user WHERE user_id = ?");
    $s->execute([$user_id]);
    $user = $s->fetch() ?: [];
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<style>
* { box-sizing:border-box; }

body {
    margin:0;
    font-family: 'DM Sans', sans-serif;
}

/* ── Shared header styles (admin, user, guest) ──────────────── */
.header, .mobile-header { background: #554940; }

.header {
    display:flex; justify-content:space-between; padding:10px 20px;
    align-items:center; position: sticky; top: 0; z-index: 9999;
}

.mobile-header {
    display:none; padding:10px; justify-content:space-between;
    align-items:center; gap:10px; position: sticky; top: 0; z-index: 9999;
}

.mobile-right { display: flex; align-items: center; gap: 10px; flex: 1; }

.left { display: flex; align-items: center; gap: 8px; flex: 1; }

b {font-size: 14px; }

.logo { width: 40px; height: 40px; border-radius: 10px; overflow: hidden;
        display: flex; align-items: center; justify-content: center; }
.logo img { width: 200%; height: 200%; object-fit: cover; }

.img-box { width: 40px; height: 40px; border-radius: 10px; overflow: hidden; }
.img-box img { width: 100%; height: 100%; object-fit: cover; }

.search-wrapper { flex: 1; display: flex; justify-content: center; }
.search-box { position: relative; width: 100%; max-width: 520px; }
.search-input {
    width: 100%; padding: 10px 40px; border-radius: 20px; border: none;
    background: #f5f5f5; font-size: 14px; outline: none; font-family: 'DM Sans', sans-serif;
}
.search-icon-img, .filter-icon-img {
    position: absolute; top: 50%; transform: translateY(-50%);
    width: 18px; height: 18px; cursor: pointer;
}
.search-icon-img { left: 10px; }
.filter-icon-img { right: 10px; }

.guest-icon-btn {
    background: rgba(255,255,255,0.15);
    border: none;
    border-radius: 10px;
    width: 40px; height: 40px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; color: white; font-size: 20px; font-weight: bold;
    flex-shrink: 0;
}
.guest-icon-btn:hover { background: rgba(255,255,255,0.28); }

.nav { display: flex; align-items: center; flex-shrink: 0; margin-right: 20px; }

.mobile-nav a, .nav a {
    margin: 0 10px; text-decoration: none; color: white; font-weight: bold;
    padding: 8px 5px; border-radius: 20px; transition: 0.3s;
    display: inline-flex; align-items: center; justify-content: center; min-width: auto; font-size: 13px;
}
.nav a:hover, .nav a.active { background:#5a1a1a; }

.nav .guest-link { background: rgba(255,255,255,0.12); color: white; border: none; }
.nav .guest-link:hover { background: rgba(255,255,255,0.25); }
.nav .guest-link-primary { background: rgba(255,255,255,0.25); }

.admin-badge {
    font-size: 10px; font-weight: 700; background: #8B1A1A; color: #fff;
    padding: 2px 7px; border-radius: 10px; margin-left: 6px; vertical-align: middle; width: fit-content;
}

.profile-container { position:relative; cursor:pointer; }
.dropdown {
    display:none; position:absolute; right:0; top:50px; background:white;
    width:200px; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.2);
    z-index:2000; margin-top:10px;
}
.dropdown a { display:block; padding:10px; text-decoration:none; color:#333; }
.dropdown a:hover { background:#eee; border-radius:10px; }
.dropdown.active { display:block; }

.modal-overlay {
    display:none; position:fixed; top:0; left:0; width:100vw; height:100vh;
    background:rgba(0,0,0,0.6); z-index:9999;
}
.modal {
    display:none; position:fixed; z-index:10000; top:50%; left:50%;
    transform:translate(-50%,-50%); width:95%; max-width:500px;
    background:white; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.25);
    animation:fadeIn 0.25s ease;
}
@keyframes fadeIn {
    from { opacity:0; transform:translate(-50%,-60%); }
    to   { opacity:1; transform:translate(-50%,-50%); }
}
.modal-header {
    padding: 15px 20px; border-bottom: 1px solid #eee; font-weight: bold;
    display: flex; justify-content: space-between; align-items: center;
}
.modal-close { cursor:pointer; font-size:18px; font-weight:bold; color:#555; line-height:1; }
.modal-close:hover { color:#000; }
.modal-body { padding:20px; }
.modal-body input, .modal-body select {
    width:100%; padding:12px; margin-bottom:12px; border-radius:8px; border:1px solid #ddd;
    font-family: 'DM Sans', sans-serif; font-size: 14px;
}
.modal-footer {
    padding:15px 20px; border-top:1px solid #eee;
    display:flex; justify-content:flex-end; gap:10px;
}
.btn { padding:10px 16px; border:none; cursor:pointer; border-radius:6px; font-family: 'DM Sans', sans-serif; }
.btn-primary { background:#cbbba0; }
.btn-secondary { background:#eee; }
.btn-danger { background:#d9534f; color:white; }

.mobile-nav {
    display:none; position:fixed; bottom:0; width:100%;
    background:#554940; border-top:1px solid rgba(255,255,255,0.15);
    justify-content:space-around; padding:10px 0; z-index:9999;
}
.mobile-link {
    text-decoration:none; color:#ddd; font-size:13px; font-weight:500;
    padding:8px 14px; border-radius:20px; transition:0.3s;
}
.mobile-link:hover, .mobile-link.active { background:#5a1a1a; color:white; }

b { color:white; display: flex; flex-direction: column;}

@media(max-width:787px){
    .header { display:none; }
    .mobile-header { display:flex; }
    .mobile-nav { display:flex; }
    .search-input { padding:8px 30px; font-size:12px; }
    .modal { width:90%; max-width:90%; }
    .search-box { max-width: 250px; }
}
</style>
</head>

<body>

<?php if ($_mmAdmin): ?>
<?php $ap = $currentPage; ?>
<!-- ── Admin Desktop Header ─────────────────────────────────── -->
<div class="header">
<div class="left">
    <div class="logo"><img src="images/ModuleMap Logo.png" alt="ModuleMap"></div>
    <b>Module Map <span class="admin-badge">Admin</span></b>
</div>
<div class="nav">
    <a href="admin_dashboard.php"         class="<?= $ap==='admin_dashboard.php'         ?'active':'' ?>">Dashboard</a>
    <a href="job_management.php"          class="<?= $ap==='job_management.php'           ?'active':'' ?>">Job Management</a>
    <a href="test_monitoring.php"         class="<?= $ap==='test_monitoring.php'          ?'active':'' ?>">Test Monitoring</a>
    <a href="user_management.php" class="<?= $ap==='user_management.php' ?'active':'' ?>">User Management</a>
</div>
<div class="profile-container" onclick="toggleDropdown('adminDeskDrop')">
    <div class="img-box">
        <img src="images/user.png" alt="Admin">
    </div>
    <div id="adminDeskDrop" class="dropdown">
        <a onclick="openModal('adminNameModal')">Change Name</a>
        <a onclick="openModal('adminPassModal')">Change Password</a>
        <a onclick="openModal('adminDeleteModal')" style="color:red;">Delete Account</a>
        <a onclick="openModal('adminLogoutModal')">Logout</a>
    </div>
</div>
</div>

<!-- ── Admin Mobile Header ──────────────────────────────────── -->
<div class="mobile-header">
<div style="display:flex;align-items:center;gap:10px;">
    <div class="logo"><img src="images/ModuleMap Logo.png" alt="ModuleMap"></div>
    <b>Module Map <span class="admin-badge">Admin</span></b>
</div>
<div class="mobile-right" style="justify-content:flex-end;">
    <div class="profile-container" onclick="toggleDropdown('adminMobDrop')">
        <div class="img-box">
            <img src="images/user.png" alt="Admin">
        </div>
        <div id="adminMobDrop" class="dropdown">
            <a onclick="openModal('adminNameModal')">Change Name</a>
            <a onclick="openModal('adminPassModal')">Change Password</a>
            <a onclick="openModal('adminDeleteModal')" style="color:red;">Delete Account</a>
            <a onclick="openModal('adminLogoutModal')">Logout</a>
        </div>
    </div>
</div>
</div>

<!-- ── Admin Mobile Bottom Nav ──────────────────────────────── -->
<div class="mobile-nav">
    <a href="admin_dashboard.php"         class="mobile-link <?= $ap==='admin_dashboard.php'         ?'active':'' ?>">Dashboard</a>
    <a href="job_management.php"          class="mobile-link <?= $ap==='job_management.php'           ?'active':'' ?>">Jobs</a>
    <a href="test_monitoring.php"         class="mobile-link <?= $ap==='test_monitoring.php'          ?'active':'' ?>">Tests</a>
    <a href="user_management.php" class="mobile-link <?= $ap==='user_management.php' ?'active':'' ?>">Users</a>
</div>

<!-- ── Admin Modals ────────────────────────────────────────── -->
<div id="adminNameModal" class="modal">
<div class="modal-header">
    <div>Change Name</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="POST" action="admin_settings.php">
<input type="hidden" name="action" value="change_name"/>
<div class="modal-body">
    <input name="admin_name" placeholder="New Username" value="<?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?>">
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary">Save</button>
</div>
</form>
</div>

<div id="adminPassModal" class="modal">
<div class="modal-header">
    <div>Change Password</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="POST" action="admin_settings.php">
<input type="hidden" name="action" value="change_password"/>
<div class="modal-body">
    <input type="password" name="current_password" placeholder="Current Password">
    <input type="password" name="new_password"     placeholder="New Password (min. 6 characters)">
    <input type="password" name="confirm_password" placeholder="Confirm New Password">
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary">Update</button>
</div>
</form>
</div>

<div id="adminDeleteModal" class="modal">
<div class="modal-header">
    <div>Delete Account</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="POST" action="admin_settings.php">
<input type="hidden" name="action" value="delete_account"/>
<div class="modal-body">
    <input type="password" name="confirm_password" placeholder="Enter your password to confirm">
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-danger">Delete Account</button>
</div>
</form>
</div>

<div id="adminLogoutModal" class="modal">
<div class="modal-header">
    <div>Logout</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<div class="modal-body">Confirm logout?</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <a href="logout.php" class="btn btn-primary" style="text-decoration:none;">Logout</a>
</div>
</div>

<div id="overlay" class="modal-overlay"></div>

<?php elseif ($_mmUser): ?>
<!-- ── User Desktop Header ─────────────────────────────────── -->
<div class="header">
<div class="left">
    <div class="logo"><img src="images/ModuleMap Logo.png"></div>
    <b>Module Map</b>
    <div class="search-wrapper">
        <form method="GET" action="Job_Discovery.php" class="search-box" id="userDesktopSearchForm">
            <img src="images/search.png" class="search-icon-img">
            <input class="search-input" type="text" name="search" id="userDesktopSearch"
                   placeholder="Search jobs or companies"
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <img src="images/filter.png" class="filter-icon-img" onclick="openModal('filterModal')">
        </form>
    </div>
</div>
<div class="nav">
    <a href="dashboard.php"    class="<?= $currentPage=='dashboard.php'?'active':'' ?>">Dashboard</a>
    <a href="Job_Discovery.php" class="<?= $currentPage=='Job_Discovery.php'?'active':'' ?>">Jobs</a>
    <a href="result.php"       class="<?= in_array($currentPage,['test_question.php','result.php','test.php'])?'active':'' ?>">Test</a>
</div>
<div class="profile-container" onclick="toggleDropdown('deskDrop')">
    <div class="img-box">
        <img src="images/<?= ($user['user_gender'] ?? '') === 'Female' ? 'female.png' : 'male.png' ?>">
    </div>
    <div id="deskDrop" class="dropdown">
        <a onclick="openModal('editModal')">Edit Profile</a>
        <a onclick="openModal('passModal')">Change Password</a>
        <a onclick="openModal('deleteModal')" style="color:red;">Delete Account</a>
        <a onclick="openModal('logoutModal')">Logout</a>
    </div>
</div>
</div>

<!-- ── User Mobile Header ──────────────────────────────────── -->
<div class="mobile-header">
<div style="display:flex;align-items:center;gap:10px;">
    <div class="logo"><img src="images/ModuleMap Logo.png"></div>
    <b>Module Map</b>
</div>
<div class="mobile-right">
    <div class="search-wrapper">
        <form method="GET" action="Job_Discovery.php" class="search-box" id="userMobileSearchForm">
            <img src="images/search.png" class="search-icon-img">
            <input class="search-input" type="text" name="search" id="userMobileSearch"
                   placeholder="Search jobs or companies"
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <img src="images/filter.png" class="filter-icon-img" onclick="openModal('filterModal')">
        </form>
    </div>
    <div class="profile-container" onclick="toggleDropdown('mobDrop')">
        <div class="img-box">
            <img src="images/<?= ($user['user_gender'] ?? '') === 'Female' ? 'female.png' : 'male.png' ?>">
        </div>
        <div id="mobDrop" class="dropdown">
            <a onclick="openModal('editModal')">Edit Profile</a>
            <a onclick="openModal('passModal')">Change Password</a>
            <a onclick="openModal('deleteModal')" style="color:red;">Delete Account</a>
            <a onclick="openModal('logoutModal')">Logout</a>
        </div>
    </div>
</div>
</div>

<!-- ── Mobile Bottom Nav ───────────────────────────────────── -->
<div class="mobile-nav">
    <a href="dashboard.php"    class="mobile-link <?= $currentPage=='dashboard.php'?'active':'' ?>">Dashboard</a>
    <a href="Job_Discovery.php" class="mobile-link <?= $currentPage=='Job_Discovery.php'?'active':'' ?>">Jobs</a>
    <a href="result.php"       class="mobile-link <?= in_array($currentPage,['test_question.php','result.php','test.php'])?'active':'' ?>">Test</a>
</div>

<!-- ── Filter Modal ───────────────────────────────────────── -->
<div id="filterModal" class="modal">
<div class="modal-header">
    <div>Filter</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="GET" action="Job_Discovery.php" id="userFilterForm">
<input type="hidden" name="search" id="userFilterSearch" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
<div class="modal-body">
    <select name="industry">
        <option value="">All Industry</option>
        <?php
        $currentIndustry = $_GET['industry'] ?? '';
        foreach ($pdo->query("SELECT DISTINCT industry FROM industry ORDER BY industry") as $row) {
            $sel = ($row['industry'] === $currentIndustry) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($row['industry']).'" '.$sel.'>'
                .htmlspecialchars($row['industry']).'</option>';
        }
        ?>
    </select>
    <select name="location">
        <option value="">All Location</option>
        <?php
        $currentLocation = $_GET['location'] ?? '';
        foreach ($pdo->query("SELECT DISTINCT company_location FROM company ORDER BY company_location") as $row) {
            $sel = ($row['company_location'] === $currentLocation) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($row['company_location']).'" '.$sel.'>'
                .htmlspecialchars($row['company_location']).'</option>';
        }
        ?>
    </select>
    <select name="job_type">
        <option value="">All Job Type</option>
        <?php
        $currentJobType = $_GET['job_type'] ?? '';
        foreach ($pdo->query("SELECT DISTINCT job_type FROM job_offer WHERE job_type IS NOT NULL AND job_type <> '' ORDER BY job_type") as $row) {
            $sel = ($row['job_type'] === $currentJobType) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($row['job_type']).'" '.$sel.'>'
                .htmlspecialchars($row['job_type']).'</option>';
        }
        ?>
    </select>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="cancelFilter()">Cancel</button>
    <button class="btn btn-primary">Apply</button>
</div>
</form>
</div>

<!-- ── Edit Profile Modal ─────────────────────────────────── -->
<div id="editModal" class="modal">
<div class="modal-header">
    <div>Edit Profile</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="POST" action="settings.php">
<input type="hidden" name="action"      value="update_profile"/>
<input type="hidden" name="redirect_to" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>"/>
<div class="modal-body">
    <input name="user_name"  placeholder="Username"     value="<?= htmlspecialchars($user['user_name'] ?? '') ?>">
    <input name="user_email" placeholder="Email"        value="<?= htmlspecialchars($user['user_email'] ?? '') ?>">
    <input name="user_phone" placeholder="Phone Number" value="<?= htmlspecialchars($user['user_phone'] ?? '') ?>">
    <select name="user_gender">
        <option value="Male"   <?= ($user['user_gender']??'')==='Male'  ?'selected':'' ?>>Male</option>
        <option value="Female" <?= ($user['user_gender']??'')==='Female'?'selected':'' ?>>Female</option>
    </select>
    <select name="user_education">
        <option value="High School/Vocational"                 <?= ($user['user_education']??'')==='High School/Vocational'                ?'selected':'' ?>>High School / Vocational</option>
        <option value="Undergraduate Degree"                   <?= ($user['user_education']??'')==='Undergraduate Degree'                  ?'selected':'' ?>>Undergraduate Degree</option>
        <option value="Postgraduate"                           <?= ($user['user_education']??'')==='Postgraduate'                          ?'selected':'' ?>>Postgraduate (Masters/PhD)</option>
        <option value="Self-Taught/Professional Certifications" <?= ($user['user_education']??'')==='Self-Taught/Professional Certifications'?'selected':'' ?>>Self-Taught / Professional Certifications</option>
    </select>
    <select name="user_exp">
        <option value="Student/Entry Level" <?= ($user['user_exp']??'')==='Student/Entry Level'?'selected':'' ?>>Student / Entry Level (0-1 years)</option>
        <option value="Junior"              <?= ($user['user_exp']??'')==='Junior'             ?'selected':'' ?>>Junior (2–5 years)</option>
        <option value="Mid-Senior"          <?= ($user['user_exp']??'')==='Mid-Senior'         ?'selected':'' ?>>Mid-Senior (6–12 years)</option>
        <option value="Executive/Veteran"   <?= ($user['user_exp']??'')==='Executive/Veteran'  ?'selected':'' ?>>Executive / Veteran (13+ years)</option>
    </select>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary">Save</button>
</div>
</form>
</div>

<!-- ── Change Password Modal ─────────────────────────────── -->
<div id="passModal" class="modal">
<div class="modal-header">
    <div>Change Password</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="POST" action="settings.php">
<input type="hidden" name="action"      value="change_password"/>
<input type="hidden" name="redirect_to" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>"/>
<div class="modal-body">
    <input type="password" name="current_password" placeholder="Current Password">
    <input type="password" name="new_password"     placeholder="New Password (min. 6 characters)">
    <input type="password" name="confirm_password" placeholder="Confirm New Password">
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary">Update</button>
</div>
</form>
</div>

<!-- ── Delete Account Modal ──────────────────────────────── -->
<div id="deleteModal" class="modal">
<div class="modal-header">
    <div>Delete Account</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<form method="POST" action="settings.php">
<input type="hidden" name="action"      value="delete_account"/>
<div class="modal-body">
    <input type="password" name="confirm_password" placeholder="Enter your password to confirm">
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-danger">Delete Account</button>
</div>
</form>
</div>

<!-- ── Logout Modal ───────────────────────────────────────── -->
<div id="logoutModal" class="modal">
<div class="modal-header">
    <div>Logout</div>
    <div class="modal-close" onclick="closeModal()">✖</div>
</div>
<div class="modal-body">Confirm logout?</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
    <a href="logout.php" class="btn btn-primary" style="text-decoration:none;">Logout</a>
</div>
</div>

<div id="overlay" class="modal-overlay"></div>

<?php else: ?>
<!-- ── Guest Header ────────────────────────────────────────── -->
<div class="header">
<div class="left">
    <div class="logo"><img src="images/ModuleMap Logo.png"></div>
    <b>Module Map</b>
    <div class="search-wrapper">
        <form method="GET" action="Job_Discovery.php" class="search-box" id="guestDesktopSearchForm">
            <img src="images/search.png" class="search-icon-img">
            <input class="search-input" type="text" name="search" id="guestDesktopSearch"
                   placeholder="Search jobs or companies"
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <img src="images/filter.png" class="filter-icon-img" onclick="guestOpenModal('guestFilterModal')">
        </form>
    </div>
</div>
<div class="nav">
    <a href="Job_Discovery.php" class="<?= $currentPage=='Job_Discovery.php'?'active':'' ?>">Jobs</a>
    <a href="result.php"          class="<?= $currentPage=='result.php'||$currentPage=='test.php'?'active':'' ?>">Test</a>
    <a href="login.php"    class="guest-link">Login</a>
    <a href="register.php" class="guest-link guest-link-primary">Register</a>
</div>
</div>
<div class="mobile-header">
<div style="display:flex;align-items:center;gap:10px;">
    <div class="logo"><img src="images/ModuleMap Logo.png"></div>
    <b>Module Map</b>
</div>
<div class="mobile-right">
    <div class="search-wrapper">
        <form method="GET" action="Job_Discovery.php" class="search-box" id="guestMobileSearchForm">
            <img src="images/search.png" class="search-icon-img">
            <input class="search-input" type="text" name="search" id="guestMobileSearch"
                   placeholder="Search jobs or companies"
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <img src="images/filter.png" class="filter-icon-img" onclick="guestOpenModal('guestFilterModal')">
        </form>
    </div>
    <div class="profile-container" onclick="toggleGuestDrop()">
        <button class="guest-icon-btn">&#9776;</button>
        <div id="guestMobileDrop" class="dropdown">
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>
    </div>
</div>
</div>
<div class="mobile-nav">
    <a href="Job_Discovery.php" class="mobile-link <?= $currentPage=='Job_Discovery.php'?'active':'' ?>">Jobs</a>
    <a href="result.php" class="mobile-link <?= $currentPage=='result.php'||$currentPage=='test.php'?'active':'' ?>">Test</a>
</div>
<!-- ── Guest Filter Modal ──────────────────────────────────── -->
<div id="guestFilterModal" class="modal">
<div class="modal-header">
    <div>Filter Jobs</div>
    <div class="modal-close" onclick="guestCloseModal()">✖</div>
</div>
<form method="GET" action="Job_Discovery.php" id="guestFilterForm">
<input type="hidden" name="search" id="guestFilterSearch" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
<div class="modal-body">
    <select name="industry" id="guestFilterIndustry">
        <option value="">All Industry</option>
        <?php
        $currentIndustry = $_GET['industry'] ?? '';
        foreach ($pdo->query("SELECT DISTINCT industry FROM industry ORDER BY industry") as $row) {
            $sel = ($row['industry'] === $currentIndustry) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($row['industry']).'" '.$sel.'>'
                .htmlspecialchars($row['industry']).'</option>';
        }
        ?>
    </select>
    <select name="location" id="guestFilterLocation">
        <option value="">All Location</option>
        <?php
        $currentLocation = $_GET['location'] ?? '';
        foreach ($pdo->query("SELECT DISTINCT company_location FROM company ORDER BY company_location") as $row) {
            $sel = ($row['company_location'] === $currentLocation) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($row['company_location']).'" '.$sel.'>'
                .htmlspecialchars($row['company_location']).'</option>';
        }
        ?>
    </select>
    <select name="job_type" id="guestFilterJobType">
        <option value="">All Job Type</option>
        <?php
        $currentJobType = $_GET['job_type'] ?? '';
        foreach ($pdo->query("SELECT DISTINCT job_type FROM job_offer WHERE job_type IS NOT NULL AND job_type <> '' ORDER BY job_type") as $row) {
            $sel = ($row['job_type'] === $currentJobType) ? 'selected' : '';
            echo '<option value="'.htmlspecialchars($row['job_type']).'" '.$sel.'>'
                .htmlspecialchars($row['job_type']).'</option>';
        }
        ?>
    </select>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" onclick="guestCancelFilter()">Cancel</button>
    <button class="btn btn-primary">Apply</button>
</div>
</form>
</div>

<div id="guestOverlay" class="modal-overlay"></div>
<script>
function guestOpenModal(id) {
    // Sync current search bar value into the hidden field before showing modal
    var desktopVal = (document.getElementById('guestDesktopSearch') || {}).value || '';
    var mobileVal  = (document.getElementById('guestMobileSearch')  || {}).value || '';
    var searchVal  = desktopVal || mobileVal;
    document.getElementById('guestFilterSearch').value = searchVal;

    document.getElementById('guestOverlay').style.display = 'block';
    document.getElementById(id).style.display = 'block';
}
function guestCloseModal() {
    document.getElementById('guestOverlay').style.display = 'none';
    document.querySelectorAll('.modal').forEach(m => m.style.display = 'none');
}
function guestCancelFilter() {
    guestCloseModal();
    // Preserve current search + filters when cancelling
    var params = new URLSearchParams(window.location.search);
    window.location.href = 'Job_Discovery.php' + (params.toString() ? '?' + params.toString() : '');
}
document.getElementById('guestOverlay').onclick = guestCloseModal;

function toggleGuestDrop() {
    var d = document.getElementById('guestMobileDrop');
    d.classList.toggle('active');
}
window.addEventListener('click', function(e) {
    if (!e.target.closest('.profile-container'))
        document.getElementById('guestMobileDrop').classList.remove('active');
});
</script>
<?php endif; ?>

<?php if ($_mmAdmin || $_mmUser): ?>
<script>
function openModal(id){
    if (id === 'filterModal') {
        var desktopVal = (document.getElementById('userDesktopSearch') || {}).value || '';
        var mobileVal  = (document.getElementById('userMobileSearch')  || {}).value || '';
        var searchVal  = desktopVal || mobileVal;
        document.getElementById('userFilterSearch').value = searchVal;
    }
    document.getElementById("overlay").style.display="block";
    document.querySelectorAll(".modal").forEach(m=>m.style.display="none");
    document.getElementById(id).style.display="block";
}
function closeModal(){
    document.getElementById("overlay").style.display="none";
    document.querySelectorAll(".modal").forEach(m=>m.style.display="none");
}
document.getElementById("overlay").onclick = closeModal;
function toggleDropdown(id){
    document.querySelectorAll('.dropdown').forEach(d=>{ if(d.id!==id) d.classList.remove('active'); });
    document.getElementById(id).classList.toggle('active');
}
window.onclick = function(e){
    if(!e.target.closest('.profile-container'))
        document.querySelectorAll('.dropdown').forEach(d=>d.classList.remove('active'));
};
<?php if ($_mmUser): ?>
function cancelFilter(){
    closeModal();
    var params = new URLSearchParams(window.location.search);
    window.location.href = 'Job_Discovery.php' + (params.toString() ? '?' + params.toString() : '');
}
<?php endif; ?>

<?php
if (!empty($_SESSION['mm_flash'])) {
    $flash = $_SESSION['mm_flash'];
    unset($_SESSION['mm_flash']);
    
    // Base styles for the toast
    $baseStyle = "position:fixed;top:80px;right:20px;padding:12px 20px;border-radius:12px;font-family:DM Sans,sans-serif;font-size:14px;font-weight:600;box-shadow:0 4px 16px rgba(0,0,0,.12);z-index:11000;";

    if ($flash['type'] === 'success') {
        $style = $baseStyle . "background:#dcfce7;color:#166534;";
        echo "setTimeout(function(){var t=document.createElement('div');t.style.cssText='". $style ."';t.textContent=".json_encode($flash['message']).";document.body.appendChild(t);setTimeout(()=>t.remove(),3000);},100);";
    } 
    else if ($flash['type'] === 'error') {
        $style = $baseStyle . "background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;";
        // This will show the error toast and automatically reopen the modal if one was specified
        $js = "setTimeout(function(){"
            . "var t=document.createElement('div');t.style.cssText='". $style ."';t.textContent=".json_encode($flash['message']).";document.body.appendChild(t);"
            . "setTimeout(()=>t.remove(),5000);"; // Errors stay slightly longer (5s)
        
        if (!empty($flash['modal'])) {
            $modalId = '';
            if($flash['modal'] === 'profile') $modalId = 'editModal';
            if($flash['modal'] === 'password') $modalId = 'passModal';
            if($flash['modal'] === 'delete') $modalId = 'deleteModal';
            
            if ($modalId) {
                $js .= "if(typeof openModal === 'function') openModal('$modalId');";
            }
        }
        
        $js .= "},100);";
        echo $js;
    }
}
?>
</script>
<?php endif; ?>
