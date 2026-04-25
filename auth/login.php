<?php
// auth/login.php — User Login
require_once '../config/db.php';

// If already logged in, redirect to dashboard
if (!empty($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    redirect(SITE_URL . "/$role/dashboard.php");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role']      = $user['role'];

            // Redirect based on role
            redirect(SITE_URL . '/' . $user['role'] . '/dashboard.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$errParam = $_GET['error'] ?? '';
if ($errParam === 'unauthorized') {
    $error = 'You do not have permission to access that page.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — CaterPro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  :root {
    --gold:   #C9A84C;
    --dark:   #1A1A2E;
    --card:   #16213E;
    --accent: #E8D5A3;
    --muted:  rgba(255,255,255,0.55);
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    min-height: 100vh;
    background: var(--dark);
    font-family: 'DM Sans', sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: auto;
  }

  /* Decorative background */
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
      radial-gradient(ellipse 80% 60% at 20% 10%, rgba(201,168,76,0.15) 0%, transparent 60%),
      radial-gradient(ellipse 60% 50% at 80% 90%, rgba(201,168,76,0.10) 0%, transparent 60%);
    pointer-events: none;
  }

  .auth-wrapper {
    width: 100%;
    max-width: 960px;
    min-height: 540px;
    display: flex;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 30px 80px rgba(0,0,0,0.5);
    position: relative;
    z-index: 1;
    margin: 20px;
  }

  /* Left branding panel */
  .brand-panel {
    flex: 1;
    background: linear-gradient(135deg, #C9A84C 0%, #8B6914 100%);
    padding: 60px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow: hidden;
  }
  .brand-panel::after {
    content: '';
    position: absolute;
    right: -80px; top: -80px;
    width: 300px; height: 300px;
    border-radius: 50%;
    background: rgba(255,255,255,0.08);
  }
  .brand-panel::before {
    content: '';
    position: absolute;
    left: -60px; bottom: -60px;
    width: 250px; height: 250px;
    border-radius: 50%;
    background: rgba(255,255,255,0.06);
  }
  .brand-logo {
    font-family: 'Playfair Display', serif;
    font-size: 2.8rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: -1px;
    position: relative;
    z-index: 1;
    margin-bottom: 16px;
  }
  .brand-logo span { color: rgba(255,255,255,0.6); font-size: 1rem; display: block; font-family: 'DM Sans', sans-serif; font-weight: 300; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 8px; }
  .brand-tagline {
    color: rgba(255,255,255,0.85);
    font-size: 1rem;
    line-height: 1.7;
    position: relative;
    z-index: 1;
    max-width: 280px;
    margin-top: 16px;
  }
  .brand-features {
    margin-top: 40px;
    position: relative;
    z-index: 1;
  }
  .brand-features .feat {
    display: flex;
    align-items: center;
    gap: 12px;
    color: rgba(255,255,255,0.85);
    font-size: 0.875rem;
    margin-bottom: 14px;
  }
  .brand-features .feat i { font-size: 1.1rem; }

  /* Right form panel */
  .form-panel {
    flex: 1;
    background: var(--card);
    padding: 60px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .form-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    color: #fff;
    margin-bottom: 8px;
  }
  .form-subtitle { color: var(--muted); font-size: 0.9rem; margin-bottom: 36px; }

  .form-label { color: rgba(255,255,255,0.75); font-size: 0.85rem; font-weight: 500; margin-bottom: 6px; }

  .form-control {
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
    color: #fff;
    padding: 12px 16px;
    border-radius: 10px;
    transition: all 0.2s;
    font-family: 'DM Sans', sans-serif;
  }
  .form-control:focus {
    background: rgba(255,255,255,0.09);
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(201,168,76,0.2);
    color: #fff;
    outline: none;
  }
  .form-control::placeholder { color: rgba(255,255,255,0.3); }

  .input-group-text {
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
    color: var(--muted);
    border-right: none;
    border-radius: 10px 0 0 10px;
  }
  .input-group .form-control { border-left: none; border-radius: 0 10px 10px 0; }
  .input-group .form-control:focus { border-left: none; }

  .btn-login {
    background: linear-gradient(135deg, var(--gold), #8B6914);
    border: none;
    color: #fff;
    padding: 14px 32px;
    border-radius: 10px;
    font-weight: 500;
    font-size: 1rem;
    width: 100%;
    cursor: pointer;
    transition: all 0.3s;
    font-family: 'DM Sans', sans-serif;
    margin-top: 8px;
  }
  .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(201,168,76,0.35); }

  .auth-link { color: var(--gold); text-decoration: none; font-weight: 500; }
  .auth-link:hover { color: var(--accent); }

  .divider { color: var(--muted); font-size: 0.8rem; text-align: center; margin: 24px 0; position: relative; }
  .divider::before, .divider::after {
    content: '';
    position: absolute;
    top: 50%;
    width: 40%;
    height: 1px;
    background: rgba(255,255,255,0.1);
  }
  .divider::before { left: 0; }
  .divider::after  { right: 0; }

  .demo-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 20px; }
  .demo-pill {
    background: rgba(201,168,76,0.1);
    border: 1px solid rgba(201,168,76,0.25);
    border-radius: 6px;
    padding: 6px 12px;
    font-size: 0.75rem;
    color: var(--accent);
    cursor: pointer;
    transition: all 0.2s;
  }
  .demo-pill:hover { background: rgba(201,168,76,0.2); }
  .demo-pill strong { color: var(--gold); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; }

  .alert-error {
    background: rgba(220,53,69,0.15);
    border: 1px solid rgba(220,53,69,0.3);
    color: #ff6b7a;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 0.875rem;
    margin-bottom: 20px;
  }

  /* Password toggle */
  .pass-wrapper { position: relative; }
  .pass-toggle {
    position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
    color: var(--muted); cursor: pointer; background: none; border: none; font-size: 1rem;
    z-index: 10;
  }

  @media (max-width: 768px) {
    .brand-panel { display: none; }
    .form-panel  { padding: 40px 28px; }
  }
</style>
</head>
<body>
<div class="auth-wrapper">
  <!-- Left: Branding -->
  <div class="brand-panel">
    <div class="brand-logo">
      <span>Welcome to</span>
      🍽️ CaterPro
    </div>
    <p class="brand-tagline">Your complete catering management solution — from booking to billing, all in one place.</p>
    <div class="brand-features">
      <div class="feat"><i class="bi bi-calendar-check"></i> Smart Event Booking</div>
      <div class="feat"><i class="bi bi-grid"></i> Full Menu Management</div>
      <div class="feat"><i class="bi bi-people"></i> Multi-Role Access</div>
      <div class="feat"><i class="bi bi-bar-chart"></i> Revenue Reports</div>
    </div>
  </div>

  <!-- Right: Login Form -->
  <div class="form-panel">
    <h2 class="form-title">Sign In</h2>
    <p class="form-subtitle">Enter your credentials to access your dashboard</p>

    <?php if ($error): ?>
      <div class="alert-error"><i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate id="loginForm">
      <div class="mb-4">
        <label class="form-label">Email Address</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-envelope"></i></span>
          <input type="email" name="email" class="form-control" placeholder="you@example.com"
                 value="<?= e($_POST['email'] ?? '') ?>" id="emailInput" required>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="pass-wrapper">
          <input type="password" name="password" class="form-control" placeholder="••••••••" id="passInput" required>
          <button type="button" class="pass-toggle" onclick="togglePass()"><i class="bi bi-eye" id="eyeIcon"></i></button>
        </div>
      </div>

      <button type="submit" class="btn-login">
        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
      </button>
    </form>

    <p class="text-center mt-4" style="color:var(--muted); font-size:0.875rem;">
      Don't have an account? <a href="signup.php" class="auth-link">Create one</a>
    </p>

    <div class="divider">Demo Accounts (password: password)</div>
    <div class="demo-pills">
      <div class="demo-pill" onclick="fillDemo('admin@catering.com')">
        <strong>Admin</strong>admin@catering.com
      </div>
      <div class="demo-pill" onclick="fillDemo('staff@catering.com')">
        <strong>Staff</strong>staff@catering.com
      </div>
      <div class="demo-pill" onclick="fillDemo('ali@example.com')">
        <strong>Customer</strong>ali@example.com
      </div>
    </div>
  </div>
</div>

<script>
function togglePass() {
  const inp = document.getElementById('passInput');
  const ico = document.getElementById('eyeIcon');
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    ico.className = 'bi bi-eye';
  }
}
function fillDemo(email) {
  document.getElementById('emailInput').value = email;
  document.getElementById('passInput').value  = 'password';
}
</script>
</body>
</html>
