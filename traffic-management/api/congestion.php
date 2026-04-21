
<?php
header('Content-Type: application/json');
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

try {
    $db = Database::getInstance()->getConnection();

    // Get latest congestion data for each intersection
    $query = "
        SELECT
            i.id,
            i.name,
            cd.congestion_level as level,
            cd.vehicle_count,
            cd.average_speed,
            cd.wait_time,
            cd.timestamp
        FROM congestion_data cd
        INNER JOIN intersections i ON cd.intersection_id = i.id
        WHERE cd.timestamp > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
        ORDER BY cd.timestamp DESC
        LIMIT 10
    ";

    $result = $db->query($query);
    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'level' => ucfirst($row['level']),
            'vehicle_count' => (int)$row['vehicle_count'],
            'average_speed' => (float)$row['average_speed'],
            'wait_time' => (int)$row['wait_time'],
            'timestamp' => $row['timestamp']
        ];
    }

    jsonResponse(['success' => true, 'data' => $data]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>