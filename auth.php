<?php
// 1. FIX: Initialize the session handler immediately at the top of the file
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? ''; // Added fallback to check for GET requests if necessary

// ── Signup ────────────────────────────────────────────────────
if ($action === 'signup') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$email || !$password)
        exit(json_encode(['success' => false, 'message' => 'All fields are required']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        exit(json_encode(['success' => false, 'message' => 'Invalid email address']));
    if (strlen($password) < 6)
        exit(json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']));
    if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username))
        exit(json_encode(['success' => false, 'message' => 'Username: 3-20 chars, letters/numbers/underscore only']));

    $chk = $conn->prepare("SELECT id FROM users WHERE email=? OR username=?");
    $chk->bind_param("ss", $email, $username);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0)
        exit(json_encode(['success' => false, 'message' => 'Email or username already taken']));

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username,email,password) VALUES (?,?,?)");
    $stmt->bind_param("sss", $username, $email, $hash);
    echo $stmt->execute()
        ? json_encode(['success' => true, 'message' => 'Account created! Please login.'])
        : json_encode(['success' => false, 'message' => 'Registration failed, try again']);
}

// ── Login ─────────────────────────────────────────────────────
if ($action === 'login') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($password, $user['password']))
        exit(json_encode(['success' => false, 'message' => 'Invalid email or password']));
    if ($user['is_blocked'])
        exit(json_encode(['success' => false, 'message' => 'Your account is blocked. Contact admin.']));

    // Now securely saves into the initialized session engine
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    echo json_encode(['success' => true, 'role' => $user['role'], 'username' => $user['username']]);
}

// ── Logout ────────────────────────────────────────────────────
if ($action === 'logout') {
    // Clear all session variables
    $_SESSION = array();
    
    // Completely destroy the active session
    session_destroy();
    echo json_encode(['success' => true]);
}

// ── Check Session ─────────────────────────────────────────────
if ($action === 'check') {
    if (isset($_SESSION['user_id'])) {
        echo json_encode(['logged_in' => true, 'role' => $_SESSION['role'], 'username' => $_SESSION['username']]);
    } else {
        echo json_encode(['logged_in' => false]);
    }
}