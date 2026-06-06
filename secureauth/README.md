# SecureAuth — Password Security Mechanics

This README explains the core security mechanisms implemented in the SecureAuth project for user registration and authentication, specifically hashing with salt and pepper, the password strength evaluation, and the requirements check.

---

## 1. Hash, Salt, and Pepper

To securely store passwords, this application implements a custom salting and peppering workflow before hashing.

### Code Implementation
These functions are located in [`includes/auth.php`](file:///c:/xampp/htdocs/secureauth/includes/auth.php) and [`includes/db.php`](file:///c:/xampp/htdocs/secureauth/includes/db.php):

#### Salt Generation (`auth.php`)
Every user gets a unique, randomly generated 32-character hexadecimal salt at registration time.
```php
function generateSalt(): string {
    return bin2hex(random_bytes(16)); // 16 random bytes = 32 hex characters
}
```

#### Hashing Formula (`auth.php`)
The hashing function combines the plain-text password, the user's unique salt, and a system-wide static **Pepper** (defined in `db.php`) before calculating the SHA-256 hash.
```php
// Statically defined in includes/db.php
define('PEPPER', 'Cx9#mZ2@qP!rN7$v');

// Hashing function in includes/auth.php
function hashPassword(string $password, string $salt): string {
    $combined = $password . $salt . PEPPER;
    return hash('sha256', $combined); // Returns a 64-char hex string
}
```

### Security Concepts
* **Salt**: A cryptographically random value generated per user. Even if two users choose the same password, they will have different salts and thus completely different hashes. This prevents **rainbow table attacks**.
* **Pepper**: A system-wide secret key. Unlike the salt, the pepper is hardcoded in the server source code (`db.php`) and is **never** stored in the database. If the database is compromised, the attacker still cannot crack the hashes without obtaining the pepper from the server files.

---

## 2. Password Requirements & Server-Side Validation

The server enforces strict cybersecurity-standard password policies on registration to guarantee accounts are not made with weak passwords.

### Code Implementation
Located in [`includes/auth.php`](file:///c:/xampp/htdocs/secureauth/includes/auth.php):

```php
function checkPasswordStrength(string $password): array {
    $checks = [
        'lower'  => (bool) preg_match('/[a-z]/', $password),      // Lowercase letter
        'upper'  => (bool) preg_match('/[A-Z]/', $password),      // Uppercase letter
        'digit'  => (bool) preg_match('/[0-9]/', $password),      // Digit
        'symbol' => (bool) preg_match('/[^a-zA-Z0-9]/', $password), // Special character
        'length' => strlen($password) >= 12,                      // Minimum 12 characters
    ];

    $score = count(array_filter($checks));

    if ($score >= 5)      $label = 'Strong';
    elseif ($score >= 3)  $label = 'Medium';
    else                  $label = 'Weak';

    return ['score' => $score, 'label' => $label, 'checks' => $checks];
}
```

---

## 3. Client-Side Live Password Strength Meter

To give users instant visual feedback as they type, a JavaScript-based live strength meter and checklist are rendered on the front end.

### Code Implementation
Located in [`index.php`](file:///c:/xampp/htdocs/secureauth/index.php):

```javascript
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

  // Client-side regex match verification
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

  // Update Visual Strength Meter Fill Bar & Label
  document.getElementById('strength-bar').style.width = pct + '%';
  document.getElementById('strength-bar').style.background = colors[label];
  document.getElementById('strength-label').textContent = label;
  document.getElementById('strength-label').style.color = colors[label];

  // Update Checklist Visual Dot Colors
  const map = { 
    'req-lower': 'lower', 
    'req-upper': 'upper', 
    'req-digit': 'digit', 
    'req-symbol': 'symbol', 
    'req-length': 'length' 
  };
  for (const [id, key] of Object.entries(map)) {
    document.getElementById(id).classList.toggle('met', checks[key]);
  }
}
```
