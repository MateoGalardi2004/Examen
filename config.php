<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DATABASE CONFIGURATION
define('DB_HOST', 'localhost');
define('DB_NAME', 'tai_mateo_galardi_v2');
define('DB_USER', 'tai_mateo_galardi_v2');
define('DB_PASS', '60ZDSE91XI_v2'); 
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("❌ Connection Error: " . $e->getMessage());
}

/** AUTHENTICATION */
function auth() {
    return $_SESSION['user'] ?? ['role' => 'visitor', 'id' => 0, 'username' => 'Guest'];
}

/** ROLE CHECK */
function is_role($role) {
    $user = auth();
    return strtolower($user['role']) === strtolower($role);
}

/** NOTIFICATIONS */
function notify($user_id, $message) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$user_id, $message]);
    } catch (Exception $e) {
        error_log("Notification Error: " . $e->getMessage());
    }
}

/** ACTIVITY LOGS (Restauré) */
function add_log($record_id, $action) {
    global $pdo;
    $user = auth();
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (record_id, user_id, action) VALUES (?, ?, ?)");
        $stmt->execute([$record_id, $user['id'], $action]);
    } catch (Exception $e) {
        error_log("Log Error: " . $e->getMessage());
    }
}

/** SECURITY: CAN MANAGE RECORD */
function can_manage_record($owner_id) {
    $user = auth();
    if (is_role('admin') || is_role('manager')) return true;
    return ($user['id'] != 0 && $user['id'] == $owner_id);
}
?>