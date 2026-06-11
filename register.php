<?php
session_start();
require_once __DIR__ . '/admin_db.php';

define('ADMIN_AUTH_KEY', 'MM_ADMIN');

$error   = '';
$success = '';
$old     = $_POST ?? [];
$role    = $_POST['role'] ?? 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($role === 'admin') {
        $admin_name     = trim($_POST['admin_name']      ?? '');
        $admin_password = trim($_POST['admin_password']  ?? '');
        $confirm_pass   = trim($_POST['confirm_password']?? '');
        $auth_key       = trim($_POST['auth_key']        ?? '');

        if ($admin_name==='' || $admin_password==='' || $confirm_pass==='' || $auth_key==='') {
            $error = 'Error: All fields are required.';
        } elseif ($auth_key !== ADMIN_AUTH_KEY) {
            $error = 'Rejected: Invalid authorisation key.';
        } elseif (strlen($admin_password) < 6) {
            $error = 'Error: Password must be at least 6 characters.';
        } elseif ($admin_password !== $confirm_pass) {
            $error = 'Error: Passwords do not match.';
        } else {
            $chk = $pdo->prepare("SELECT admin_id FROM admin WHERE admin_name = ?");
            $chk->execute([$admin_name]);
            if ($chk->fetch()) {
                $error = 'Error: Admin username already exists.';
            } else {
                $hash = password_hash($admin_password, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO admin (admin_name, password) VALUES (?, ?)")
                    ->execute([$admin_name, $hash]);
                $success = 'Admin account created! Redirecting to login…';
                $old = [];
                header('Refresh: 2; url=login.php');
            }
        }

    } else {
        $user_name      = trim($_POST['user_name']      ?? '');
        $user_email     = trim($_POST['user_email']     ?? '');
        $user_password  = trim($_POST['user_password']  ?? '');
        $confirm_pass   = trim($_POST['confirm_password']?? '');
        $user_phone     = trim($_POST['user_phone']     ?? '');
        $user_gender    = trim($_POST['user_gender']    ?? '');
        $user_education = trim($_POST['user_education'] ?? '');
        $user_exp       = trim($_POST['user_exp']       ?? '');

        if ($user_name==='' || $user_email==='' || $user_password==='' ||
            $confirm_pass==='' || $user_phone==='' || $user_gender==='' ||
            $user_education==='' || $user_exp==='') {
            $error = 'Error: All fields are required.';
        } elseif ($user_password !== $confirm_pass) {
            $error = 'Error: Passwords do not match.';
        } elseif (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Error: Invalid email format.';
        } elseif (strlen($user_password) < 6) {
            $error = 'Error: Password must be at least 6 characters.';
        } else {
            $chk = $pdo->prepare("SELECT user_id FROM user WHERE user_email = ?");
            $chk->execute([$user_email]);
            if ($chk->fetch()) {
                $error = '⚠️ Email is already registered! Please use a different email address.';
            } else {
                $hash = password_hash($user_password, PASSWORD_BCRYPT);
                $pdo->prepare(
                    "INSERT INTO user (user_name,user_email,user_password,user_phone,user_gender,user_education,user_exp)
                     VALUES (?,?,?,?,?,?,?)"
                )->execute([$user_name, $user_email, $hash, $user_phone, $user_gender, $user_education, $user_exp]);

                $new_user_id = (int)$pdo->lastInsertId();
                $guest_att_id = isset($_POST['guest_att_id'])
                    ? (int)$_POST['guest_att_id']
                    : (int)($_SESSION['guest_att_id'] ?? 0);
                if ($guest_att_id > 0) {
                    $chk = $pdo->prepare(
                        "SELECT guest_att_id, test_type FROM guest_attempt
                         WHERE guest_att_id = ? AND completed_indicator = 1"
                    );
                    $chk->execute([$guest_att_id]);
                    $ga = $chk->fetch();
                    if ($ga) {
                        $pdo->prepare(
                            "INSERT INTO quiz_attempt (user_id, attempt_time, completed_indicator, test_type)
                             VALUES (?, NOW(), 1, ?)"
                        )->execute([$new_user_id, $ga['test_type']]);
                        $new_attempt_id = (int)$pdo->lastInsertId();
                        $answers = $pdo->prepare(
                            "SELECT quiz_question, quiz_answer FROM guest_answer WHERE guest_att_id = ?"
                        );
                        $answers->execute([$guest_att_id]);
                        $ins = $pdo->prepare(
                            "INSERT INTO quiz_answer (attempt_id, quiz_question, quiz_answer) VALUES (?, ?, ?)"
                        );
                        foreach ($answers->fetchAll() as $ans) {
                            $ins->execute([$new_attempt_id, $ans['quiz_question'], $ans['quiz_answer']]);
                        }
                        $pdo->prepare("DELETE FROM guest_attempt WHERE guest_att_id = ?")
                            ->execute([$guest_att_id]);
                        unset($_SESSION['guest_att_id']);
                    }
                }
                $success = '✅ Registration successful! Redirecting to login…';
                $old = [];
                header('Refresh: 2; url=login.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register – ModuleMap</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    :root{
      --bg-page:#C9AD93;--bg-nav:#554940;--bg-card:#D4C9BD;
      --accent:#111111;--accent-hover:#333333;
      --text-primary:#111111;--text-muted:#555555;
      --input-bg:#FFFFFF;--input-border:#bbb;
      --radius-card:18px;--radius-input:8px;
      --font:'DM Sans',sans-serif;
    }
    body{font-family:var(--font);background:var(--bg-page);min-height:100vh;display:flex;flex-direction:column;}
    nav{background:var(--bg-nav);padding:0 24px;height:72px;display:flex;align-items:center;gap:14px;position:sticky;top:0;z-index:9999;}
    .logo{width:40px;height:40px;border-radius:10px;overflow:hidden;display:flex;align-items:center;justify-content:center;}
    .logo img{width:200%;height:200%;object-fit:cover;}
    nav span{font-size:20px;font-weight:600;color:#fff;}
    .page-body{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 16px;}
    .card{background:var(--bg-card);border-radius:var(--radius-card);padding:40px 44px 36px;width:100%;max-width:440px;box-shadow:0 8px 32px rgba(0,0,0,0.15);}
    .role-tabs{display:flex;background:rgba(0,0,0,0.06);border-radius:12px;padding:4px;margin-bottom:24px;gap:4px;}
    .role-tab{flex:1;text-align:center;padding:9px 0;border-radius:9px;font-size:14px;font-weight:600;cursor:pointer;color:var(--text-muted);transition:all .15s;user-select:none;}
    .role-tab.active{background:#fff;color:var(--text-primary);box-shadow:0 1px 4px rgba(0,0,0,0.12);}
    h1{font-size:24px;font-weight:700;text-align:center;margin-bottom:22px;}
    .field{margin-bottom:16px;}
    label{display:block;font-size:14px;font-weight:600;color:var(--text-primary);margin-bottom:6px;}
    input[type="email"],input[type="password"],input[type="text"],select{
      width:100%;height:44px;padding:0 14px;border:1px solid var(--input-border);
      border-radius:var(--radius-input);background:var(--input-bg);
      font-family:var(--font);font-size:14px;color:var(--text-primary);outline:none;transition:border-color .2s;}
    input::placeholder{color:#aaa;}
    input:focus,select:focus{border-color:var(--accent);}
    select{cursor:pointer;}
    .alert{padding:10px 14px;border-radius:var(--radius-input);font-size:13px;font-weight:500;margin-bottom:16px;}
    .alert.error  {background:#fde8e8;color:#b91c1c;border-left:4px solid #b91c1c;}
    .alert.success{background:#dcfce7;color:#166534;border-left:4px solid #166534;}
    .alert.info   {background:#eff6ff;color:#1d4ed8;border-left:4px solid #1d4ed8;}
    .btn{width:100%;height:46px;background:var(--accent);color:#fff;border:none;border-radius:30px;font-family:var(--font);font-size:15px;font-weight:600;cursor:pointer;margin-top:8px;transition:background .2s,transform .1s;}
    .btn:hover{background:var(--accent-hover);}
    .btn:active{transform:scale(.98);}
    .foot-link{text-align:center;margin-top:18px;font-size:13px;color:var(--text-muted);}
    .foot-link a{color:var(--text-primary);font-weight:600;text-decoration:none;}
    .foot-link a:hover{text-decoration:underline;}
    .email-status{font-size:12px;margin-top:5px;display:none;}
    .email-status.available{color:#166534;display:block;}
    .email-status.taken    {color:#b91c1c;display:block;}
    .email-status.checking {color:#555;display:block;}
  </style>
</head>
<body>
  <nav>
    <div class="logo"><img src="images/ModuleMap Logo.png" alt="ModuleMap"></div>
    <span>ModuleMap</span>
  </nav>
  <div class="page-body">
    <div class="card">

      <div class="role-tabs">
        <div class="role-tab <?= $role!=='admin'?'active':'' ?>" onclick="switchTab('user')">User Registration</div>
        <div class="role-tab <?= $role==='admin'?'active':'' ?>" onclick="switchTab('admin')">Admin Registration</div>
      </div>

      <?php if ($error):   ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

      <!-- User registration form -->
      <div id="form-user" <?= $role==='admin'?'style="display:none;"':'' ?>>
        <h1>Create An Account</h1>
        <form method="POST" action="">
          <input type="hidden" name="role" value="user"/>
          <input type="hidden" name="guest_att_id"
                 value="<?= (int)($_GET['guest_att_id'] ?? $_SESSION['guest_att_id'] ?? 0) ?>"/>
          <div class="field">
            <label>Email Address</label>
            <input type="email" name="user_email" placeholder="Enter your Email Address"
                   value="<?= htmlspecialchars($old['user_email'] ?? '') ?>" required/>
            <div id="emailStatus" class="email-status"></div>
          </div>
          <div class="field">
            <label>Password</label>
            <input type="password" name="user_password"
                   placeholder="Enter your Password (min. 6 characters)" required/>
          </div>
          <div class="field">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password"
                   placeholder="Confirm your Password" required/>
          </div>
          <div class="field">
            <label>Gender</label>
            <select name="user_gender" required>
              <option value="" disabled <?= empty($old['user_gender'])?'selected':'' ?>>Select Gender</option>
              <option value="Male"   <?= ($old['user_gender']??'')==='Male'  ?'selected':'' ?>>Male</option>
              <option value="Female" <?= ($old['user_gender']??'')==='Female'?'selected':'' ?>>Female</option>
            </select>
          </div>
          <div class="field">
            <label>Phone Number</label>
            <input type="text" name="user_phone" placeholder="Enter your phone number"
                   value="<?= htmlspecialchars($old['user_phone'] ?? '') ?>" required/>
          </div>
          <div class="field">
            <label>Username</label>
            <input type="text" name="user_name" placeholder="Create a Username"
                   value="<?= htmlspecialchars($old['user_name'] ?? '') ?>" required/>
          </div>
          <div class="field">
            <label>Education Level</label>
            <select name="user_education" required>
              <option value="" disabled <?= empty($old['user_education'])?'selected':'' ?>>Select Education Level</option>
              <?php foreach(['High School/Vocational','Undergraduate Degree','Postgraduate','Self-Taught/Professional Certifications'] as $e): ?>
              <option value="<?= $e ?>" <?= ($old['user_education']??'')===$e?'selected':'' ?>>
                <?= $e==='Postgraduate'?'Postgraduate (Masters/PhD)':$e ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Professional Experience</label>
            <select name="user_exp" required>
              <option value="" disabled <?= empty($old['user_exp'])?'selected':'' ?>>Select Experience Level</option>
              <?php foreach(['Student/Entry Level'=>'Student/Entry Level (0-1 years)','Junior'=>'Junior (2–5 years)','Mid-Senior'=>'Mid-Senior (6–12 years)','Executive/Veteran'=>'Executive/Veteran (13+ years)'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($old['user_exp']??'')===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn">Register</button>
        </form>
        <p class="foot-link">Already have an account? <a href="login.php">Login Here</a></p>
      </div>

      <!-- Admin registration form -->
      <div id="form-admin" <?= $role!=='admin'?'style="display:none;"':'' ?>>
        <h1>Create Admin Account</h1>
        <div class="alert info">Admin registration requires an authorisation key.</div>
        <form method="POST" action="">
          <input type="hidden" name="role" value="admin"/>
          <div class="field">
            <label>Admin Username</label>
            <input type="text" name="admin_name" placeholder="Choose an Admin Username"
                   value="<?= htmlspecialchars($old['admin_name'] ?? '') ?>"/>
          </div>
          <div class="field">
            <label>Password</label>
            <input type="password" name="admin_password"
                   placeholder="Enter Password (min. 6 characters)"/>
          </div>
          <div class="field">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Confirm Password"/>
          </div>
          <div class="field">
            <label>Admin Authorisation Key</label>
            <input type="password" name="auth_key"
                   placeholder="Enter the secret authorisation key"/>
          </div>
          <button type="submit" class="btn">Register Admin Account</button>
        </form>
        <p class="foot-link">Already have an account? <a href="login.php">Login Here</a></p>
      </div>

    </div>
  </div>
  <script>
    function switchTab(tab) {
      document.getElementById('form-user').style.display  = tab==='user'  ? '' : 'none';
      document.getElementById('form-admin').style.display = tab==='admin' ? '' : 'none';
      document.querySelectorAll('.role-tab').forEach((el,i)=>{
        el.classList.toggle('active',(i===0&&tab==='user')||(i===1&&tab==='admin'));
      });
    }
    const emailInput  = document.getElementById('user_email');
    const emailStatus = document.getElementById('emailStatus');
    let debounce;
    emailInput?.addEventListener('input', function(){
      clearTimeout(debounce);
      const email = this.value;
      if (!email || email.length < 5) { emailStatus.className='email-status'; return; }
      emailStatus.className='email-status checking';
      emailStatus.textContent='Checking email availability…';
      debounce = setTimeout(async()=>{
        try {
          const r = await fetch('check_email.php?email='+encodeURIComponent(email));
          const d = await r.json();
          emailStatus.className = 'email-status '+(d.registered?'taken':'available');
          emailStatus.textContent = d.registered ? '❌ Email already registered!' : '✓ Email is available';
        } catch { emailStatus.className='email-status'; }
      }, 500);
    });
  </script>
</body>
</html>