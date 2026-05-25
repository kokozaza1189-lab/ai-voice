<?php
/**
 * HyperShorts — Auth API
 * Actions: login | register | logout | me
 */
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Parse JSON body if applicable
$body = [];
$raw  = file_get_contents('php://input');
if ($raw) {
    $body = json_decode($raw, true) ?? [];
}
// Merge with POST
$input = array_merge($_POST, $body);

// ── GET me ────────────────────────────────────────────────────────────────
if ($method === 'GET' && $action === 'me') {
    if (empty($_SESSION['user_id'])) {
        resp(false, 'Not logged in', null, 401);
    }
    $user = authUser();
    resp(true, '', $user);
}

// ── POST login ────────────────────────────────────────────────────────────
if ($method === 'POST' && $action === 'login') {
    $email    = trim($input['email']    ?? '');
    $password =      $input['password'] ?? '';

    if (!$email || !$password) {
        resp(false, 'Email and password are required', null, 400);
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        resp(false, 'Invalid email or password', null, 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];

    unset($user['password_hash']);
    resp(true, 'Login successful', $user);
}

// ── POST register ─────────────────────────────────────────────────────────
if ($method === 'POST' && $action === 'register') {
    $email     = trim(strtolower($input['email']     ?? ''));
    $password  =                 $input['password']  ?? '';
    $name      = trim(           $input['name']      ?? '');
    $shopName  = trim(           $input['shop_name'] ?? '');

    if (!$email || !$password || !$name) {
        resp(false, 'Email, password and name are required', null, 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        resp(false, 'Invalid email address', null, 400);
    }
    if (strlen($password) < 6) {
        resp(false, 'Password must be at least 6 characters', null, 400);
    }

    // Check duplicate
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        resp(false, 'Email already registered', null, 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = db()->prepare(
        'INSERT INTO users (email, password_hash, name, shop_name) VALUES (?,?,?,?)'
    );
    $stmt->execute([$email, $hash, $name, $shopName]);
    $userId = (int) db()->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;

    $user = [
        'id'          => $userId,
        'email'       => $email,
        'name'        => $name,
        'shop_name'   => $shopName,
        'plan'        => 'pro',
        'quota_used'  => 0,
        'quota_limit' => 50,
    ];
    resp(true, 'Registration successful', $user, 201);
}

// ── POST logout ───────────────────────────────────────────────────────────
if ($method === 'POST' && $action === 'logout') {
    session_unset();
    session_destroy();
    resp(true, 'Logged out');
}

resp(false, 'Invalid action or method', null, 400);
