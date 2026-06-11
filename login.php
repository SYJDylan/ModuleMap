<?php
session_start();
require_once __DIR__ . '/admin_db.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error   = '';
$success = '';
$suspended = false;
$role    = $_POST['role'] ?? 'user';
date_default_timezone_set('Asia/Kuala_Lumpur');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['guest_login'])) {

        $_SESSION['guest'] = true;
        $_SESSION['guest_name'] = "Guest";

        header("Location: result.php");
        exit;
    }

    if ($role === 'admin') {
        $admin_name     = trim($_POST['admin_name'] ?? '');
        $admin_password = trim($_POST['admin_password'] ?? '');
        if ($admin_name === '' || $admin_password === '') {
            $error = 'Error: All fields are required.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE admin_name = ?");
            $stmt->execute([$admin_name]);
            $adminRecord = $stmt->fetch();
            if (!$adminRecord) {
                $error = 'Rejected: Admin username does not exist.';
            } elseif (!password_verify($admin_password, $adminRecord['password'])) {
                $error = 'Rejected: Incorrect password.';
            } else {
                $_SESSION['admin_id']   = $adminRecord['admin_id'];
                $_SESSION['admin_name'] = $adminRecord['admin_name'];
                $success = 'Approved: Login successful! Redirecting...';
                header('Refresh: 2; url=admin_dashboard.php');
            }
        }

    }

    else {

        $user_email    = trim($_POST['user_email'] ?? '');
        $user_password = trim($_POST['user_password'] ?? '');

        if ($user_email === '' || $user_password === '') {

            $error = 'Error: All fields are required.';

        } else {
            $stmt = $pdo->prepare("SELECT * FROM user WHERE user_email = ?");
            $stmt->execute([$user_email]);
            $userRecord = $stmt->fetch();
            if (!$userRecord) {
                $error = 'Rejected: Email does not exist.';
            } elseif (!password_verify($user_password, $userRecord['user_password'])) {
                $error = 'Rejected: Incorrect password.';
            } elseif ($userRecord['status'] === 'Suspend') {
                $suspended = true;
            } else {
                $now = date('Y-m-d H:i:s');
                $stmt2 = $pdo->prepare("UPDATE user SET last_login = ?, status = 'Active' WHERE user_id = ?");
                $stmt2->execute([$now, $userRecord['user_id']]);
                unset($_SESSION['guest']);
                unset($_SESSION['guest_name']);
                unset($_SESSION['guest_favourites']);

                $_SESSION['user_id']   = $userRecord['user_id'];
                $_SESSION['user_name'] = $userRecord['user_name'];

                $success = 'Approved: Login successful! Redirecting...';

                header('Refresh: 2; url=dashboard.php');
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
<title>Login – ModuleMap</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>

<style>
  *,*::before,*::after{
      box-sizing:border-box;
      margin:0;
      padding:0;
  }

  :root{
      --bg-page:#C9AD93;
      --bg-nav:#554940;
      --bg-card:#D4C9BD;

      --accent:#111111;
      --accent-hover:#333333;

      --text-primary:#111111;
      --text-muted:#555555;

      --input-bg:#FFFFFF;
      --input-border:#bbb;

      --radius-card:18px;
      --radius-input:8px;

      --font:'DM Sans',sans-serif;
  }

  body{
      font-family:var(--font);
      background:var(--bg-page);
      min-height:100vh;
      display:flex;
      flex-direction:column;
  }

  nav{
      background:var(--bg-nav);
      padding:0 24px;
      height:72px;
      display:flex;
      align-items:center;
      gap:14px;
      position:sticky;
      top:0;
      z-index:9999;
  }

  .logo{
      width:40px;
      height:40px;
      border-radius:10px;
      overflow:hidden;
      display:flex;
      align-items:center;
      justify-content:center;
  }

  .logo img{
      width:200%;
      height:200%;
      object-fit:cover;
  }

  nav span{
      font-size:20px;
      font-weight:600;
      color:#fff;
  }

  .page-body{
      flex:1;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:30px 20px;
  }

  .login-wrapper{
      width:100%;
      max-width:1000px;
      display:flex;
      gap:24px;
      align-items:stretch;
  }

  .card{
      flex:1;
      background:var(--bg-card);
      border-radius:var(--radius-card);
      padding:32px;
      box-shadow:0 8px 32px rgba(0,0,0,0.15);
      min-height:520px;
      display:flex;
      flex-direction:column;
      justify-content:flex-start;
  }

  .guest-card{
      flex:1;
      background:var(--bg-card);
      backdrop-filter:blur(8px);
      border-radius:var(--radius-card);
      padding:36px 30px;
      min-height:520px;
      display:flex;
      flex-direction:column;
      justify-content:center;
      box-shadow:0 8px 32px rgba(0,0,0,0.12);
  }

  .guest-card h2{
      font-size:28px;
      margin-bottom:18px;
      color:var(--text-primary);
  }

  .guest-card p{
      font-size:15px;
      line-height:1.8;
      color:var(--text-muted);
      margin-bottom:28px;
  }

  .guest-btn{
      width:100%;
      height:46px;
      background:var(--accent);
      color:#fff;
      border:none;
      border-radius:30px;
      font-size:15px;
      font-weight:600;
      cursor:pointer;
      transition:0.2s;
  }

  .guest-btn:hover{
      background:var(--accent-hover);
  }

  .role-tabs{
      display:flex;
      background:rgba(0,0,0,0.06);
      border-radius:12px;
      padding:4px;
      margin-bottom:22px;
      gap:4px;
  }

  .role-tab{
      flex:1;
      text-align:center;
      padding:9px 0;
      border-radius:9px;
      font-size:14px;
      font-weight:600;
      cursor:pointer;
      color:var(--text-muted);
      transition:all .15s;
      user-select:none;
  }

  .role-tab.active{
      background:#fff;
      color:var(--text-primary);
      box-shadow:0 1px 4px rgba(0,0,0,0.12);
  }

  h1{
      font-size:24px;
      font-weight:700;
      text-align:center;
      margin-bottom:22px;
  }

  .field{
      margin-bottom:16px;
  }

  label{
      display:block;
      font-size:14px;
      font-weight:600;
      color:var(--text-primary);
      margin-bottom:6px;
  }

  input[type="email"],
  input[type="password"],
  input[type="text"]{

      width:100%;
      height:42px;
      padding:0 14px;

      border:1px solid var(--input-border);
      border-radius:var(--radius-input);

      background:var(--input-bg);

      font-family:var(--font);
      font-size:14px;
      color:var(--text-primary);

      outline:none;
      transition:border-color .2s;
  }

  input::placeholder{
      color:#aaa;
  }

  input:focus{
      border-color:var(--accent);
  }

  .alert{
      padding:10px 14px;
      border-radius:var(--radius-input);
      font-size:13px;
      font-weight:500;
      margin-bottom:16px;
  }

  .alert.error{
      background:#fde8e8;
      color:#b91c1c;
      border-left:4px solid #b91c1c;
  }

  .alert.success{
      background:#dcfce7;
      color:#166534;
      border-left:4px solid #166534;
  }

  .alert.info{
      background:#eff6ff;
      color:#1d4ed8;
      border-left:4px solid #1d4ed8;
  }

  .btn{
      width:100%;
      height:44px;

      background:var(--accent);
      color:#fff;

      border:none;
      border-radius:30px;

      font-family:var(--font);
      font-size:15px;
      font-weight:600;

      cursor:pointer;
      margin-top:6px;

      transition:background .2s,transform .1s;
  }

  .btn:hover{
      background:var(--accent-hover);
  }

  .btn:active{
      transform:scale(.98);
  }

  .foot-link{
      text-align:center;
      margin-top:16px;
      font-size:13px;
      color:var(--text-muted);
  }

  .foot-link a{
      color:var(--text-primary);
      font-weight:600;
      text-decoration:none;
  }

  .foot-link a:hover{
      text-decoration:underline;
  }

  @media(max-width:768px){

    .page-body{
        padding:40px 30px;
        align-items:flex-start;
    }

    .login-wrapper{
        flex-direction:column;
        gap:16px;
    }

    .card,
    .guest-card{
        width:100%;
        min-height:auto;
    }

    .card{
        padding:22px 20px;
    }

    .guest-card{
        padding:24px 22px;
    }

    h1{
        font-size:22px;
        margin-bottom:18px;
    }

    .guest-card h2{
        font-size:22px;
    }

    .guest-card p{
        font-size:14px;
        line-height:1.6;
        margin-bottom:20px;
    }

    .field{
        margin-bottom:14px;
    }

    input[type="email"],
    input[type="password"],
    input[type="text"]{
        height:40px;
    }

    .btn,
    .guest-btn{
        height:42px;
        font-size:14px;
    }

    .foot-link{
        font-size:12px;
    }
  }

  /* Suspended account popup */
  .suspended-overlay{
      display:none;
      position:fixed;
      inset:0;
      background:rgba(0,0,0,0.55);
      z-index:10000;
      align-items:center;
      justify-content:center;
  }
  .suspended-overlay.show{ display:flex; }
  .suspended-box{
      background:var(--bg-card);
      border-radius:var(--radius-card);
      padding:32px 28px;
      max-width:420px;
      width:90%;
      box-shadow:0 8px 32px rgba(0,0,0,0.2);
      text-align:center;
  }
  .suspended-box h3{
      font-size:18px;
      font-weight:700;
      color:var(--text-primary);
      margin-bottom:10px;
  }
  .suspended-box p{
      font-size:14px;
      line-height:1.7;
      color:var(--text-muted);
      margin-bottom:22px;
  }
  .suspended-box a{ color:var(--text-primary); font-weight:600; }
  .suspended-box .btn{ margin-top:0; }

</style>
</head>

<body>

<nav>
    <div class="logo">
        <img src="images/ModuleMap Logo.png" alt="ModuleMap">
    </div>

    <span>ModuleMap</span>
</nav>

<div class="page-body">

    <div class="login-wrapper">

        <div class="card">

            <div class="role-tabs">
                <div class="role-tab <?= $role!=='admin'?'active':'' ?>"
                    onclick="switchTab('user')">

                    User Login

                </div>

                <div class="role-tab <?= $role==='admin'?'active':'' ?>"
                    onclick="switchTab('admin')">

                    Admin Login

                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <!-- USER LOGIN -->
            <div id="form-user"
                <?= $role==='admin'?'style="display:none;"':'' ?>>

                <h1>User Access</h1>

                <form method="POST" action="">

                    <input type="hidden" name="role" value="user"/>

                    <div class="field">
                        <label>Email Address</label>

                        <input type="email"
                            name="user_email"
                            placeholder="Enter your Email Address"
                            value="<?= htmlspecialchars($_POST['user_email'] ?? '') ?>"/>
                    </div>

                    <div class="field">
                        <label>Password</label>

                        <input type="password"
                            name="user_password"
                            placeholder="Enter your Password"/>
                    </div>

                    <button type="submit" class="btn">
                        Sign In
                    </button>

                </form>

                <p class="foot-link">
                    Haven't have an account?
                    <a href="register.php">
                        Register Here
                    </a>
                </p>

            </div>

            <div id="form-admin"
                <?= $role!=='admin'?'style="display:none;"':'' ?>>

                <h1>Admin Access</h1>

                <div class="alert info">
                    Enter your administrator credentials to continue.
                </div>

                <form method="POST" action="">

                    <input type="hidden" name="role" value="admin"/>

                    <div class="field">

                        <label>Admin Username</label>

                        <input type="text"
                            name="admin_name"
                            placeholder="Enter Admin Username"
                            value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>"/>
                    </div>

                    <div class="field">

                        <label>Password</label>

                        <input type="password"
                            name="admin_password"
                            placeholder="Enter Admin Password"/>
                    </div>

                    <button type="submit" class="btn">
                        Sign In as Admin
                    </button>

                    <p class="foot-link">Haven't have an account? <a href="register.php">Register Here</a></p>

                </form>

            </div>

        </div>

        <div class="guest-card">

            <h2>Continue as Guest</h2>

            <p>
                You can search for jobs and take the career test
                without creating an account.
                <br><br>
                You will have a chance to create an account later
                to save your progress and results.
            </p>

            <form method="POST">

                <button type="submit"
                    name="guest_login"
                    class="guest-btn">

                    Continue as Guest

                </button>

            </form>

        </div>

    </div>

</div>

<script>

function switchTab(tab){

    document.getElementById('form-user').style.display =
        tab==='user' ? '' : 'none';

    document.getElementById('form-admin').style.display =
        tab==='admin' ? '' : 'none';

    document.querySelectorAll('.role-tab')
    .forEach((el,i)=>{

        el.classList.toggle(
            'active',
            (i===0&&tab==='user') ||
            (i===1&&tab==='admin')
        );
    });
}

</script>

<!-- Suspended account popup -->
<div class="suspended-overlay" id="suspendedPopup">
    <div class="suspended-box">
        <h3>Account Suspended</h3>
        <p>
            Since your last login was 6 months or more ago, your account has been suspended.
            Please send an email to <a href="mailto:mmadmin@gmail.com">mmadmin@gmail.com</a>
            to request to recover your account.
        </p>
        <button class="btn" onclick="document.getElementById('suspendedPopup').classList.remove('show')">
            OK
        </button>
    </div>
</div>

<?php if ($suspended): ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    document.getElementById('suspendedPopup').classList.add('show');
});
</script>
<?php endif; ?>

</body>
</html>