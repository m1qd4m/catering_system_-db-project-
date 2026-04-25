<?php
// auth/signup.php — Customer Registration
require_once '../config/db.php';

if (!empty($_SESSION['user_id'])) {
    redirect(SITE_URL . '/' . $_SESSION['role'] . '/dashboard.php');
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email']     ?? '');
    $phone    = trim($_POST['phone']     ?? '');
    $password = trim($_POST['password']  ?? '');
    $confirm  = trim($_POST['confirm']   ?? '');

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = getDB();
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?,?,?,?,'customer')");
            $stmt->execute([$name, $email, $phone, $hash]);
            $success = 'Account created! You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up — CaterPro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  :root { --gold:#C9A84C; --dark:#1A1A2E; --card:#16213E; --accent:#E8D5A3; --muted:rgba(255,255,255,0.55); }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh; background: var(--dark);
    font-family: 'DM Sans', sans-serif;
    display: flex; align-items: center; justify-content: center;
    background-image: radial-gradient(ellipse 80% 60% at 20% 10%, rgba(201,168,76,0.12) 0%, transparent 60%),
                      radial-gradient(ellipse 60% 50% at 80% 90%, rgba(201,168,76,0.08) 0%, transparent 60%);
    padding: 20px;
  }
  .signup-card {
    background: var(--card); border-radius: 20px; padding: 48px 52px;
    width: 100%; max-width: 560px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.5);
  }
  .logo { font-family:'Playfair Display',serif; font-size:1.8rem; color:#fff; margin-bottom:4px; }
  .logo span { color:var(--gold); }
  .form-subtitle { color:var(--muted); font-size:0.875rem; margin-bottom:32px; }
  .form-label { color:rgba(255,255,255,0.75); font-size:0.85rem; font-weight:500; margin-bottom:6px; }
  .form-control {
    background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.12);
    color:#fff; padding:11px 15px; border-radius:10px; transition:all 0.2s;
    font-family:'DM Sans',sans-serif;
  }
  .form-control:focus { background:rgba(255,255,255,0.09); border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,168,76,0.2); color:#fff; }
  .form-control::placeholder { color:rgba(255,255,255,0.3); }
  .form-control.is-invalid { border-color: #dc3545 !important; }
  .invalid-feedback { color: #ff6b7a; font-size:0.78rem; }
  .btn-signup {
    background:linear-gradient(135deg,var(--gold),#8B6914); border:none; color:#fff;
    padding:13px 32px; border-radius:10px; font-weight:500; font-size:1rem;
    width:100%; cursor:pointer; transition:all 0.3s; font-family:'DM Sans',sans-serif;
  }
  .btn-signup:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(201,168,76,0.35); }
  .auth-link { color:var(--gold); text-decoration:none; font-weight:500; }
  .auth-link:hover { color:var(--accent); }
  .alert-error   { background:rgba(220,53,69,0.15); border:1px solid rgba(220,53,69,0.3); color:#ff6b7a; padding:12px 16px; border-radius:10px; font-size:0.875rem; margin-bottom:20px; }
  .alert-success { background:rgba(25,135,84,0.15); border:1px solid rgba(25,135,84,0.3); color:#5cb85c; padding:12px 16px; border-radius:10px; font-size:0.875rem; margin-bottom:20px; }
  .strength-bar { height:4px; border-radius:2px; margin-top:6px; transition:all 0.3s; background:#333; }
</style>
</head>
<body>
<div class="signup-card">
  <div class="logo">🍽️ Cater<span>Pro</span></div>
  <p class="form-subtitle">Create your customer account to start booking</p>

  <?php if ($error):   ?><div class="alert-error"><i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert-success"><i class="bi bi-check-circle me-2"></i><?= e($success) ?> <a href="login.php" class="auth-link">Login now →</a></div><?php endif; ?>

  <?php if (!$success): ?>
  <form method="POST" id="signupForm" novalidate>
    <div class="row g-3">
      <div class="col-12">
        <label class="form-label">Full Name <span style="color:#dc3545">*</span></label>
        <input type="text" name="full_name" class="form-control" placeholder="Your full name"
               value="<?= e($_POST['full_name'] ?? '') ?>" required>
      </div>
      <div class="col-12">
        <label class="form-label">Email Address <span style="color:#dc3545">*</span></label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com"
               value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="col-12">
        <label class="form-label">Phone Number</label>
        <input type="tel" name="phone" class="form-control" placeholder="+92-300-0000000"
               value="<?= e($_POST['phone'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Password <span style="color:#dc3545">*</span></label>
        <input type="password" name="password" class="form-control" id="passField" placeholder="Min 6 characters" required>
        <div class="strength-bar" id="strengthBar"></div>
      </div>
      <div class="col-md-6">
        <label class="form-label">Confirm Password <span style="color:#dc3545">*</span></label>
        <input type="password" name="confirm" class="form-control" id="confirmField" placeholder="Repeat password" required>
      </div>
    </div>

    <button type="submit" class="btn-signup mt-4">
      <i class="bi bi-person-plus me-2"></i>Create Account
    </button>
  </form>
  <?php endif; ?>

  <p class="text-center mt-4" style="color:var(--muted); font-size:0.875rem;">
    Already have an account? <a href="login.php" class="auth-link">Sign in</a>
  </p>
</div>
<script>
  // Password strength indicator
  document.getElementById('passField')?.addEventListener('input', function() {
    const v = this.value;
    const bar = document.getElementById('strengthBar');
    let strength = 0;
    if (v.length >= 6) strength++;
    if (v.length >= 10) strength++;
    if (/[A-Z]/.test(v)) strength++;
    if (/[0-9]/.test(v)) strength++;
    if (/[^A-Za-z0-9]/.test(v)) strength++;
    const colors = ['#dc3545','#fd7e14','#ffc107','#20c997','#198754'];
    const widths = ['20%','40%','60%','80%','100%'];
    bar.style.background = colors[strength-1] || '#333';
    bar.style.width = widths[strength-1] || '0%';
    bar.style.display = 'block';
  });
</script>
</body>
</html>
