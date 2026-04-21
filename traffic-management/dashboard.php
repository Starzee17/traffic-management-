
<?php
require_once 'config.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Get statistics
$stats = [];

// Total intersections
$result = $db->query("SELECT COUNT(*) as count FROM intersections WHERE status = 'online'");
$stats['active_intersections'] = $result->fetch_assoc()['count'];

// Active incidents
$result = $db->query("SELECT COUNT(*) as count FROM traffic_incidents WHERE status = 'active'");
$stats['active_incidents'] = $result->fetch_assoc()['count'];

// High congestion areas
$result = $db->query("SELECT COUNT(DISTINCT intersection_id) as count FROM congestion_data WHERE congestion_level IN ('high', 'severe') AND timestamp > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$stats['high_congestion'] = $result->fetch_assoc()['count'];

// Average traffic flow
$result = $db->query("SELECT AVG(average_speed) as avg_speed FROM congestion_data WHERE timestamp > DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
$stats['avg_speed'] = round($result->fetch_assoc()['avg_speed'] ?? 0, 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=visualization"></script>
</head>
<body>
    <div class="app-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <?php include 'includes/header.php'; ?>

            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Traffic Management Dashboard</h1>
                    <p>Real-time monitoring and control system</p>
                </div>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $stats['active_intersections']; ?></div>
                            <div class="stat-label">Active Intersections</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $stats['active_incidents']; ?></div>
                            <div class="stat-label">Active Incidents</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="1" y="3" width="15" height="13"/>
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                                <circle cx="5.5" cy="18.5" r="2.5"/>
                                <circle cx="18.5" cy="18.5" r="2.5"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $stats['high_congestion']; ?></div>
                            <div class="stat-label">High Congestion Areas</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                                <polyline points="17 6 23 6 23 12"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $stats['avg_speed']; ?> mph</div>
                            <div class="stat-label">Average Speed</div>
                        </div>
                    </div>
                </div>

                <!-- Main Dashboard Content -->
                <div class="dashboard-grid">
                    <div class="dashboard-card map-card">
                        <div class="card-header">
                            <h2>Traffic Map</h2>
                            <div class="card-actions">
                                <button class="btn btn-sm" onclick="refreshMap()">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
                                    </svg>
                                    Refresh
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="traffic-map" class="traffic-map"></div>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2>Live Congestion</h2>
                        </div>
                        <div class="card-body">
                            <div id="congestion-list" class="congestion-list"></div>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2>Recent Incidents</h2>
                            <a href="incidents.php" class="btn btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <div id="incidents-list" class="incidents-list"></div>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2>Traffic Analytics</h2>
                            <select id="analytics-period" class="form-select" onchange="updateAnalytics()">
                                <option value="today">Today</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                            </select>
                        </div>
                        <div class="card-body">
                            <canvas id="analytics-chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
