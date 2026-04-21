
<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'traffic_management');

// Application Configuration
define('SITE_URL', 'http://localhost/traffic-management');
define('APP_NAME', 'Smart Traffic Management System');

// Google Maps API Key (Add your own key)
define('GOOGLE_MAPS_API_KEY', 'YOUR_GOOGLE_MAPS_API_KEY_HERE');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Class
class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        try {
            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }

            $this->conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Database Connection Error: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    // Prevent cloning
    private function __clone() {}
}

// Helper Functions
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Activity Logging Functions
function logActivity($activity_type, $description = '', $page_url = '') {
    if (!isLoggedIn()) return false;

    try {
        $db = Database::getInstance()->getConnection();
        $user_id = $_SESSION['user_id'];
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        if (empty($page_url)) {
            $page_url = $_SERVER['REQUEST_URI'] ?? '';
        }

        $stmt = $db->prepare("
            INSERT INTO user_activity_logs
            (user_id, activity_type, activity_description, page_url, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param("isssss", $user_id, $activity_type, $description, $page_url, $ip_address, $user_agent);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
        return false;
    }
}

// Create user session record
function createUserSession($user_id) {
    try {
        $db = Database::getInstance()->getConnection();
        $session_token = session_id();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Deactivate old sessions
        $stmt = $db->prepare("UPDATE user_sessions SET is_active = FALSE WHERE user_id = ? AND is_active = TRUE");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Create new session
        $stmt = $db->prepare("
            INSERT INTO user_sessions
            (user_id, session_token, ip_address, user_agent)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param("isss", $user_id, $session_token, $ip_address, $user_agent);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Session creation error: " . $e->getMessage());
        return false;
    }
}

// End user session
function endUserSession() {
    if (!isLoggedIn()) return false;

    try {
        $db = Database::getInstance()->getConnection();
        $session_token = session_id();

        $stmt = $db->prepare("
            UPDATE user_sessions
            SET is_active = FALSE, logout_time = NOW()
            WHERE session_token = ?
        ");

        $stmt->bind_param("s", $session_token);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Session end error: " . $e->getMessage());
        return false;
    }
}

// Get user preferences
function getUserPreferences($user_id = null) {
    if ($user_id === null && isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
    }

    if ($user_id === null) return [];

    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        // Create default preferences if not exist
        $stmt = $db->prepare("INSERT INTO user_preferences (user_id) VALUES (?)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        return getUserPreferences($user_id);
    } catch (Exception $e) {
        error_log("Get preferences error: " . $e->getMessage());
        return [];
    }
}

// Get unread notifications count
function getUnreadNotificationCount() {
    if (!isLoggedIn()) return 0;

    try {
        $db = Database::getInstance()->getConnection();
        $user_id = $_SESSION['user_id'];

        $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return (int)$row['count'];
    } catch (Exception $e) {
        return 0;
    }
}

// Format time ago
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;

    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' min' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>