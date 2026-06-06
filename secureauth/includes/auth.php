<?php
// ============================================================
//  auth.php — Core Authentication Functions
//  Handles: hashing, salt generation, register, login
// ============================================================

require_once 'db.php';

// ------------------------------------------------------------
//  generateSalt()
//  Creates a unique random 32-character hex salt per user
// ------------------------------------------------------------
function generateSalt(): string {
    return bin2hex(random_bytes(16)); // 16 bytes = 32 hex chars
}

// ------------------------------------------------------------
//  hashPassword($password, $salt)
//  Formula: SHA-256( password + salt + pepper )
//  The pepper comes from the PEPPER constant in db.php
// ------------------------------------------------------------
function hashPassword(string $password, string $salt): string {
    $combined = $password . $salt . PEPPER;
    return hash('sha256', $combined); // Returns 64-char hex string
}

// ------------------------------------------------------------
//  checkPasswordStrength($password)
//  Returns array: ['score' => 0-5, 'label' => string, 'checks' => array]
// ------------------------------------------------------------
function checkPasswordStrength(string $password): array {
    $checks = [
        'lower'  => (bool) preg_match('/[a-z]/', $password),      // Lowercase letter
        'upper'  => (bool) preg_match('/[A-Z]/', $password),      // Uppercase letter
        'digit'  => (bool) preg_match('/[0-9]/', $password),      // Digit
        'symbol' => (bool) preg_match('/[^a-zA-Z0-9]/', $password), // Special character
        'length' => strlen($password) >= 12,                      // Min 12 characters
    ];

    $score = count(array_filter($checks));

    if ($score >= 5)      $label = 'Strong';
    elseif ($score >= 3)  $label = 'Medium';
    else                  $label = 'Weak';

    return ['score' => $score, 'label' => $label, 'checks' => $checks];
}

// ------------------------------------------------------------
//  registerUser($username, $password, $confirm)
//  Returns: ['success' => bool, 'message' => string]
// ------------------------------------------------------------
function registerUser(string $username, string $password, string $confirm): array {
    $db = getDB();

    // --- Basic validation ---
    if (empty($username)) {
        return ['success' => false, 'message' => 'Username is required.'];
    }
    if (empty($password)) {
        return ['success' => false, 'message' => 'Password is required.'];
    }
    if ($password !== $confirm) {
        return ['success' => false, 'message' => 'Passwords do not match.'];
    }

    // --- Password strength validation ---
    $strength = checkPasswordStrength($password);
    if (!$strength['checks']['lower'])  return ['success' => false, 'message' => 'Password must contain at least one lowercase letter.'];
    if (!$strength['checks']['upper'])  return ['success' => false, 'message' => 'Password must contain at least one uppercase letter.'];
    if (!$strength['checks']['digit'])  return ['success' => false, 'message' => 'Password must contain at least one digit.'];
    if (!$strength['checks']['symbol']) return ['success' => false, 'message' => 'Password must contain at least one special character.'];
    if (!$strength['checks']['length']) return ['success' => false, 'message' => 'Password must be at least 12 characters long.'];

    // --- Check if username already exists ---
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Username already exists.'];
    }

    // --- Secure password storage process ---
    $salt = generateSalt();                      // Step 1: Generate unique random salt
    $hash = hashPassword($password, $salt);      // Step 2: Hash( password + salt + pepper )

    // Step 3: Store ONLY username, hash, and salt — NOT plain password or pepper
    $stmt = $db->prepare("INSERT INTO users (username, password_hash, salt) VALUES (?, ?, ?)");
    $stmt->execute([$username, $hash, $salt]);

    return ['success' => true, 'message' => 'Registration successful!'];
}

// ------------------------------------------------------------
//  loginUser($username, $password)
//  Returns: ['success' => bool, 'message' => string]
// ------------------------------------------------------------
function loginUser(string $username, string $password): array {
    $db = getDB();

    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    // Step 1: Retrieve stored record (hash + salt) by username
    $stmt = $db->prepare("SELECT username, password_hash, salt FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Step 2: If user not found, return generic error (don't reveal which field is wrong)
    if (!$user) {
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    // Step 3: Recompute hash using stored salt + same pepper
    $computed = hashPassword($password, $user['salt']);

    // Step 4: Compare computed hash with stored hash
    if (hash_equals($user['password_hash'], $computed)) {
        return ['success' => true, 'message' => 'Login successful! Welcome, ' . htmlspecialchars($user['username']) . '.'];
    } else {
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }
}
?>
