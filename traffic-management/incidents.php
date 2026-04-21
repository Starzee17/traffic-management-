
<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Handle incident status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status' && hasRole('admin')) {
        $incident_id = (int)$_POST['incident_id'];
        $status = sanitize($_POST['status']);

        $stmt = $db->prepare("UPDATE traffic_incidents SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $incident_id);
        $stmt->execute();

        header('Location: incidents.php?updated=1');
        exit();
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'active';
$where_clause = $filter === 'all' ? '' : "WHERE ti.status = 'active'";

// Get all incidents
$query = "
    SELECT
        ti.*,
        COALESCE(i.name, 'Unknown Location') as location,
        u.full_name as reported_by_name
    FROM traffic_incidents ti
    LEFT JOIN intersections i ON ti.intersection_id = i.id
    LEFT JOIN users u ON ti.reported_by = u.id
    {$where_clause}
    ORDER BY ti.created_at DESC
";

$result = $db->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incidents - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
        }

        .filter-tab {
            padding: 10px 20px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .filter-tab:hover {
            background: var(--bg-tertiary);
        }

        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .incidents-grid {
            display: grid;
            gap: 16px;
        }

        .incident-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
        }

        .incident-card:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow);
        }

        .incident-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }

        .incident-type {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            background: var(--bg-tertiary);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .incident-type.accident {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .incident-type.roadwork {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }

        .incident-type.congestion {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .incident-type.weather {
            background: rgba(6, 182, 212, 0.2);
            color: var(--info);
        }

        .incident-body {
            margin-bottom: 16px;
        }

        .incident-location {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .incident-description {
            color: var(--text-muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .incident-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid var(--border-color);
        }

        .incident-meta {
            font-size: 13px;
            color: var(--text-muted);
        }

        .status-select {
            padding: 6px 12px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            font-size: 13px;
            cursor: pointer;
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
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h1>Traffic Incidents</h1>
                            <p>Monitor and manage traffic incidents and disruptions</p>
                        </div>
                        <button class="btn btn-primary" onclick="reportIncident()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            Report Incident
                        </button>
                    </div>
                </div>

                <div class="filter-tabs">
                    <a href="?filter=active" class="filter-tab <?php echo $filter === 'active' ? 'active' : ''; ?>">
                        Active
                    </a>
                    <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        All Incidents
                    </a>
                </div>

                <div class="incidents-grid">
                    <?php if ($result->num_rows === 0): ?>
                        <div style="text-align: center; padding: 60px 20px; color: var(--text-muted);">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" style="margin-bottom: 16px; opacity: 0.3;">
                                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                            <h3>No incidents found</h3>
                            <p>There are currently no <?php echo $filter === 'active' ? 'active' : ''; ?> incidents to display.</p>
                        </div>
                    <?php else: ?>
                        <?php while ($incident = $result->fetch_assoc()): ?>
                            <div class="incident-card">
                                <div class="incident-header">
                                    <span class="incident-type <?php echo $incident['incident_type']; ?>">
                                        <?php echo str_replace('_', ' ', $incident['incident_type']); ?>
                                    </span>
                                    <span class="congestion-badge congestion-<?php echo strtolower($incident['severity']); ?>">
                                        <?php echo ucfirst($incident['severity']); ?>
                                    </span>
                                </div>

                                <div class="incident-body">
                                    <div class="incident-location">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        <strong><?php echo htmlspecialchars($incident['location']); ?></strong>
                                    </div>
                                    <?php if ($incident['description']): ?>
                                        <div class="incident-description">
                                            <?php echo htmlspecialchars($incident['description']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="incident-footer">
                                    <div class="incident-meta">
                                        Reported by <?php echo htmlspecialchars($incident['reported_by_name'] ?? 'System'); ?> •
                                        <?php echo date('M d, Y H:i', strtotime($incident['created_at'])); ?>
                                    </div>
                                    <?php if (hasRole('admin') || hasRole('operator')): ?>
                                        <form method="POST" style="margin: 0;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="incident_id" value="<?php echo $incident['id']; ?>">
                                            <select name="status" class="status-select" onchange="this.form.submit()">
                                                <option value="active" <?php echo $incident['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="investigating" <?php echo $incident['status'] === 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                                                <option value="resolved" <?php echo $incident['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                            </select>
                                        </form>
                                    <?php else: ?>
                                        <span class="status-badge status-<?php echo $incident['status']; ?>">
                                            <?php echo ucfirst($incident['status']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
    <script>
        function reportIncident() {
            alert('Report Incident Form\n\nThis would open a modal or navigate to a form where you can report a new traffic incident.');
            // Implement modal or navigation to incident report form
        }
    </script>
</body>
</html>
