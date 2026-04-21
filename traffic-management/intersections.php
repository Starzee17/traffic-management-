
<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Get all intersections
$query = "
    SELECT
        i.*,
        COUNT(DISTINCT ts.id) as sensor_count,
        COUNT(DISTINCT tl.id) as light_count,
        cd.congestion_level,
        cd.vehicle_count
    FROM intersections i
    LEFT JOIN traffic_sensors ts ON i.id = ts.intersection_id
    LEFT JOIN traffic_lights tl ON i.id = tl.intersection_id
    LEFT JOIN (
        SELECT DISTINCT ON (intersection_id)
            intersection_id, congestion_level, vehicle_count
        FROM congestion_data
        ORDER BY intersection_id, timestamp DESC
    ) cd ON i.id = cd.intersection_id
    GROUP BY i.id
    ORDER BY i.priority_level DESC, i.name
";

$result = $db->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intersections - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .intersections-table {
            width: 100%;
            background: var(--bg-secondary);
            border-radius: 12px;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--bg-tertiary);
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        tbody tr:hover {
            background: rgba(59, 130, 246, 0.05);
        }

        .status-badge {
            display: inline-flex;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-online {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .status-offline {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .status-maintenance {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }

        .action-btn {
            padding: 6px 12px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s;
            font-size: 12px;
        }

        .action-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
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
                            <h1>Intersections</h1>
                            <p>Manage traffic intersections and monitoring points</p>
                        </div>
                        <?php if (hasRole('admin')): ?>
                        <button class="btn btn-primary" onclick="addIntersection()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            Add Intersection
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="intersections-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th>Sensors</th>
                                <th>Traffic Lights</th>
                                <th>Congestion</th>
                                <th>Vehicles</th>
                                <th>Priority</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['address'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $row['sensor_count']; ?></td>
                                <td><?php echo $row['light_count']; ?></td>
                                <td>
                                    <?php if ($row['congestion_level']): ?>
                                        <span class="congestion-badge congestion-<?php echo strtolower($row['congestion_level']); ?>">
                                            <?php echo ucfirst($row['congestion_level']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">No data</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $row['vehicle_count'] ?? 'N/A'; ?></td>
                                <td>
                                    <span style="color: var(--text-muted);">Level <?php echo $row['priority_level']; ?></span>
                                </td>
                                <td>
                                    <button class="action-btn" onclick="viewDetails(<?php echo $row['id']; ?>)">
                                        View Details
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
    <script>
        function viewDetails(id) {
            alert('View details for intersection #' + id);
            // Implement modal or navigation to details page
        }

        function addIntersection() {
            alert('Add new intersection form');
            // Implement modal or navigation to add form
        }
    </script>
</body>
</html>