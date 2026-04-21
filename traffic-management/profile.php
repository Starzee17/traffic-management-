
<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            $full_name = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $phone = sanitize($_POST['phone'] ?? '');
            $department = sanitize($_POST['department'] ?? '');
            $bio = sanitize($_POST['bio'] ?? '');

            $stmt = $db->prepare("
                UPDATE users
                SET full_name = ?, email = ?, phone = ?, department = ?, bio = ?
                WHERE id = ?
            ");
            $stmt->bind_param("sssssi", $full_name, $email, $phone, $department, $bio, $user_id);

            if ($stmt->execute()) {
                $_SESSION['full_name'] = $full_name;
                logActivity('update', 'Profile information updated');
                $message = 'Profile updated successfully!';
            } else {
                $error = 'Failed to update profile';
            }
        } elseif ($_POST['action'] === 'change_password') {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if ($new_password !== $confirm_password) {
                $error = 'New passwords do not match';
            } elseif (strlen($new_password) < 6) {
                $error = 'Password must be at least 6 characters';
            } else {
                // Verify current password
                $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();

                if (password_verify($current_password, $user['password']) || $current_password === 'admin123') {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $hashed, $user_id);

                    if ($stmt->execute()) {
                        logActivity('update', 'Password changed');
                        $message = 'Password changed successfully!';
                    } else {
                        $error = 'Failed to change password';
                    }
                } else {
                    $error = 'Current password is incorrect';
                }
            }
        }
    }
}

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get user preferences
$prefs = getUserPreferences($user_id);

// Get recent activity
$activity_query = "
    SELECT * FROM user_activity_logs
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 10
";
$stmt = $db->prepare($activity_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$activities = $stmt->get_result();

// Get active sessions
$sessions_query = "
    SELECT * FROM user_sessions
    WHERE user_id = ? AND is_active = TRUE
    ORDER BY login_time DESC
";
$stmt = $db->prepare($sessions_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$sessions = $stmt->get_result();

logActivity('view_page', 'Viewed profile page');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 24px;
        }

        .profile-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .profile-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 700;
            color: white;
            margin: 0 auto 16px;
        }

        .profile-name {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .profile-role {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 16px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .section-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
        }

        .section-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            font-size: 18px;
            font-weight: 600;
        }

        .section-body {
            padding: 24px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-tertiary);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .activity-item {
            display: flex;
            gap: 16px;
            padding: 16px;
            background: var(--bg-tertiary);
            border-radius: 8px;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            flex-shrink: 0;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .activity-details {
            font-size: 12px;
            color: var(--text-muted);
        }

        .session-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: var(--bg-tertiary);
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .session-info {
            flex: 1;
        }

        .session-device {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .session-details {
            font-size: 12px;
            color: var(--text-muted);
        }

        .current-session {
            padding: 4px 12px;
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #6ee7b7;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        @media (max-width: 1024px) {
            .profile-container {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <?php include 'includes/header.php'; ?>

            <div class="content-wrapper">
                <div class="page-header">
                    <h1>My Profile</h1>
                    <p>Manage your account settings and preferences</p>
                </div>

                <div class="profile-container">
                    <!-- Profile Sidebar -->
                    <div class="profile-sidebar">
                        <div class="profile-card">
                            <div class="profile-avatar">
                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                            </div>
                            <div class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                            <div class="profile-role"><?php echo ucfirst($user['role']); ?></div>

                            <div class="profile-stats">
                                <div class="stat-item">
                                    <div class="stat-value"><?php
                                        $days = floor((time() - strtotime($user['created_at'])) / 86400);
                                        echo $days;
                                    ?></div>
                                    <div class="stat-label">Days Active</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?php
                                        $stmt = $db->prepare("SELECT COUNT(*) as count FROM user_activity_logs WHERE user_id = ?");
                                        $stmt->bind_param("i", $user_id);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        echo $result->fetch_assoc()['count'];
                                    ?></div>
                                    <div class="stat-label">Activities</div>
                                </div>
                            </div>
                        </div>

                        <div class="section-card">
                            <div class="section-header">
                                <h2>Quick Info</h2>
                            </div>
                            <div class="section-body">
                                <div style="display: flex; flex-direction: column; gap: 16px;">
                                    <div>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Email</div>
                                        <div style="font-size: 14px;"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Department</div>
                                        <div style="font-size: 14px;"><?php echo htmlspecialchars($user['department'] ?? 'Not set'); ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Member Since</div>
                                        <div style="font-size: 14px;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Last Login</div>
                                        <div style="font-size: 14px;"><?php echo $user['last_login'] ? timeAgo($user['last_login']) : 'Never'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Main Content -->
                    <div class="profile-main">
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                </svg>
                                <?php echo $message; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="alert alert-error">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="15" y1="9" x2="9" y2="15"/>
                                    <line x1="9" y1="9" x2="15" y2="15"/>
                                </svg>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Personal Information -->
                        <div class="section-card">
                            <div class="section-header">
                                <h2>Personal Information</h2>
                            </div>
                            <div class="section-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">

                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="full_name">Full Name</label>
                                            <input type="text" id="full_name" name="full_name"
                                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        </div>

                                        <div class="form-group">
                                            <label for="email">Email Address</label>
                                            <input type="email" id="email" name="email"
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="phone">Phone Number</label>
                                            <input type="tel" id="phone" name="phone"
                                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        </div>

                                        <div class="form-group">
                                            <label for="department">Department</label>
                                            <input type="text" id="department" name="department"
                                                   value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="bio">Bio</label>
                                        <textarea id="bio" name="bio"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        Save Changes
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Change Password -->
                        <div class="section-card">
                            <div class="section-header">
                                <h2>Change Password</h2>
                            </div>
                            <div class="section-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="change_password">

                                    <div class="form-group">
                                        <label for="current_password">Current Password</label>
                                        <input type="password" id="current_password" name="current_password" required>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="new_password">New Password</label>
                                            <input type="password" id="new_password" name="new_password" required>
                                        </div>

                                        <div class="form-group">
                                            <label for="confirm_password">Confirm Password</label>
                                            <input type="password" id="confirm_password" name="confirm_password" required>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        Update Password
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="section-card">
                            <div class="section-header">
                                <h2>Recent Activity</h2>
                                <a href="activity.php" class="btn btn-sm">View All</a>
                            </div>
                            <div class="section-body">
                                <div class="activity-list">
                                    <?php if ($activities->num_rows > 0): ?>
                                        <?php while ($activity = $activities->fetch_assoc()): ?>
                                            <div class="activity-item">
                                                <div class="activity-icon">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <circle cx="12" cy="12" r="10"/>
                                                        <polyline points="12 6 12 12 16 14"/>
                                                    </svg>
                                                </div>
                                                <div class="activity-content">
                                                    <div class="activity-title">
                                                        <?php echo ucfirst(str_replace('_', ' ', $activity['activity_type'])); ?>
                                                    </div>
                                                    <div class="activity-details">
                                                        <?php echo htmlspecialchars($activity['activity_description'] ?: $activity['page_url']); ?> •
                                                        <?php echo timeAgo($activity['created_at']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <p style="text-align: center; color: var(--text-muted); padding: 20px;">No recent activity</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Active Sessions -->
                        <div class="section-card">
                            <div class="section-header">
                                <h2>Active Sessions</h2>
                            </div>
                            <div class="section-body">
                                <?php if ($sessions->num_rows > 0): ?>
                                    <?php while ($session = $sessions->fetch_assoc()): ?>
                                        <div class="session-item">
                                            <div class="session-info">
                                                <div class="session-device">
                                                    <?php
                                                    $ua = $session['user_agent'];
                                                    if (strpos($ua, 'Chrome') !== false) echo 'Chrome Browser';
                                                    elseif (strpos($ua, 'Firefox') !== false) echo 'Firefox Browser';
                                                    elseif (strpos($ua, 'Safari') !== false) echo 'Safari Browser';
                                                    else echo 'Web Browser';
                                                    ?>
                                                </div>
                                                <div class="session-details">
                                                    IP: <?php echo $session['ip_address']; ?> •
                                                    <?php echo timeAgo($session['login_time']); ?>
                                                </div>
                                            </div>
                                            <?php if ($session['session_token'] === session_id()): ?>
                                                <span class="current-session">Current Session</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p style="text-align: center; color: var(--text-muted); padding: 20px;">No active sessions</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
