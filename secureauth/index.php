<?php
// ============================================================
//  index.php — Main Page (Registration + Login)
// ============================================================
session_start();
require_once 'includes/auth.php';

$reg_result   = null;
$login_result = null;
$active_tab   = 'register'; // Which tab is shown

// --- Handle Registration Form Submit ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $active_tab = 'register';
    $reg_result = registerUser(
        trim($_POST['username'] ?? ''),
        $_POST['password'] ?? '',
        $_POST['confirm']  ?? ''
    );
}

// --- Handle Login Form Submit ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $active_tab = 'login';
    $login_result = loginUser(
        trim($_POST['username'] ?? ''),
        $_POST['password']  ?? ''
    );
}

// --- Password strength for live display (after failed registration) ---
$pw_strength = null;
if ($active_tab === 'register' && !empty($_POST['password'])) {
    $pw_strength = checkPasswordStrength($_POST['password']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SecureAuth — Cybersecurity Final Project</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="header">
  <span class="logo">&#x25A0; Cybersecurity Final Project</span>
  <h1>SecureAuth</h1>
  <p>Hashing &bull; Salt &bull; Pepper &bull; Password Strength</p>
</div>

<!-- Tab Buttons -->
<div class="tabs">
  <button class="tab-btn <?= $active_tab === 'register' ? 'active' : '' ?>"
          onclick="switchTab('register')">Register</button>
  <button class="tab-btn <?= $active_tab === 'login' ? 'active' : '' ?>"
          onclick="switchTab('login')">Login</button>
</div>

<div class="card">

  <!-- ====== REGISTRATION PANEL ====== -->
  <div id="panel-register" class="panel <?= $active_tab === 'register' ? 'active' : '' ?>">
    <div class="section-title">Create Account</div>

    <?php if ($reg_result): ?>
      <div class="alert <?= $reg_result['success'] ? 'alert-success' : 'alert-danger' ?>">
        <?= $reg_result['success'] ? '&#10003;' : '&#10007;' ?>
        <?= htmlspecialchars($reg_result['message']) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="index.php">
      <input type="hidden" name="action" value="register">

      <div class="form-group">
        <label for="reg-username">Username</label>
        <input type="text" id="reg-username" name="username"
               placeholder="Enter username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               autocomplete="off">
      </div>

      <div class="form-group">
        <label for="reg-password">Password</label>
        <div class="password-wrapper">
          <input type="password" id="reg-password" name="password"
                 placeholder="Enter password"
                 oninput="onPasswordInput(this.value)">
          <button type="button" class="toggle-password" onclick="togglePasswordVisibility('reg-password', this)" aria-label="Toggle Password Visibility">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>

        <!-- Password Strength Meter -->
        <div class="strength-wrap" id="strength-wrap" style="display:none">
          <div class="strength-bar-track">
            <div class="strength-bar-fill" id="strength-bar"></div>
          </div>
          <div class="strength-label" id="strength-label"></div>
        </div>

        <!-- Requirements Checklist -->
        <div class="requirements" id="req-box" style="display:none">
          <div class="req-title">Requirements</div>
          <ul class="req-list">
            <li class="req-item" id="req-lower"><span class="req-dot"></span>Lowercase</li>
            <li class="req-item" id="req-upper"><span class="req-dot"></span>Uppercase</li>
            <li class="req-item" id="req-digit"><span class="req-dot"></span>Digit</li>
            <li class="req-item" id="req-symbol"><span class="req-dot"></span>Symbol</li>
            <li class="req-item" id="req-length"><span class="req-dot"></span>12+ chars</li>
          </ul>
        </div>
      </div>

      <div class="form-group">
        <label for="reg-confirm">Confirm Password</label>
        <div class="password-wrapper">
          <input type="password" id="reg-confirm" name="confirm"
                 placeholder="Confirm password">
          <button type="button" class="toggle-password" onclick="togglePasswordVisibility('reg-confirm', this)" aria-label="Toggle Password Visibility">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn">Register</button>
    </form>
  </div>

  <!-- ====== LOGIN PANEL ====== -->
  <div id="panel-login" class="panel <?= $active_tab === 'login' ? 'active' : '' ?>">
    <div class="section-title">Sign In</div>

    <?php if ($login_result): ?>
      <div class="alert <?= $login_result['success'] ? 'alert-success' : 'alert-danger' ?>">
        <?= $login_result['success'] ? '&#10003;' : '&#10007;' ?>
        <?= htmlspecialchars($login_result['message']) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="index.php">
      <input type="hidden" name="action" value="login">

      <div class="form-group">
        <label for="login-username">Username</label>
        <input type="text" id="login-username" name="username"
               placeholder="Enter username" autocomplete="off">
      </div>

      <div class="form-group">
        <label for="login-password">Password</label>
        <div class="password-wrapper">
          <input type="password" id="login-password" name="password"
                 placeholder="Enter password">
          <button type="button" class="toggle-password" onclick="togglePasswordVisibility('login-password', this)" aria-label="Toggle Password Visibility">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn">Login</button>
    </form>
  </div>

</div>



<script>
// Tab switching
function switchTab(tab) {
  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('panel-' + tab).classList.add('active');
  event.target.classList.add('active');
}

// Toggle password visibility
const eyeIcon = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
const eyeOffIcon = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;

function togglePasswordVisibility(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  if (input.type === 'password') {
    input.type = 'text';
    btn.innerHTML = eyeOffIcon;
  } else {
    input.type = 'password';
    btn.innerHTML = eyeIcon;
  }
}

// Live password strength meter (client-side preview)
function onPasswordInput(password) {
  const wrap  = document.getElementById('strength-wrap');
  const reqBox = document.getElementById('req-box');

  if (!password) {
    wrap.style.display = 'none';
    reqBox.style.display = 'none';
    return;
  }

  wrap.style.display = 'block';
  reqBox.style.display = 'block';

  const checks = {
    lower:  /[a-z]/.test(password),
    upper:  /[A-Z]/.test(password),
    digit:  /[0-9]/.test(password),
    symbol: /[^a-zA-Z0-9]/.test(password),
    length: password.length >= 12
  };

  const score = Object.values(checks).filter(Boolean).length;
  const pct   = (score / 5) * 100;
  const label = score >= 5 ? 'Strong' : score >= 3 ? 'Medium' : 'Weak';
  const colors = { Strong: '#00d4aa', Medium: '#ffaa00', Weak: '#ff4d6d' };

  document.getElementById('strength-bar').style.width = pct + '%';
  document.getElementById('strength-bar').style.background = colors[label];
  document.getElementById('strength-label').textContent = label;
  document.getElementById('strength-label').style.color = colors[label];

  const map = { 'req-lower': 'lower', 'req-upper': 'upper', 'req-digit': 'digit', 'req-symbol': 'symbol', 'req-length': 'length' };
  for (const [id, key] of Object.entries(map)) {
    document.getElementById(id).classList.toggle('met', checks[key]);
  }
}
</script>
</body>
</html>
