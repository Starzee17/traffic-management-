
<?php
header('Content-Type: application/json');
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get incidents
    try {
        $db = Database::getInstance()->getConnection();

        $query = "
            SELECT
                ti.id,
                ti.incident_type as type,
                ti.severity,
                ti.description,
                COALESCE(i.name, CONCAT('Lat: ', ti.latitude, ', Long: ', ti.longitude)) as location,
                ti.status,
                TIMESTAMPDIFF(MINUTE, ti.created_at, NOW()) as minutes_ago,
                ti.created_at
            FROM traffic_incidents ti
            LEFT JOIN intersections i ON ti.intersection_id = i.id
            WHERE ti.status = 'active'
            ORDER BY ti.created_at DESC
            LIMIT 5
        ";

        $result = $db->query($query);
        $data = [];

        while ($row = $result->fetch_assoc()) {
            $minutes = (int)$row['minutes_ago'];
            if ($minutes < 60) {
                $time = $minutes . ' mins ago';
            } else {
                $hours = floor($minutes / 60);
                $time = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
            }

            $data[] = [
                'id' => (int)$row['id'],
                'type' => $row['type'],
                'severity' => ucfirst($row['severity']),
                'description' => $row['description'],
                'location' => $row['location'],
                'status' => $row['status'],
                'time' => $time,
                'created_at' => $row['created_at']
            ];
        }

        jsonResponse(['success' => true, 'data' => $data]);

    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create new incident
    requireLogin();

    try {
        $db = Database::getInstance()->getConnection();

        $input = json_decode(file_get_contents('php://input'), true);

        $intersection_id = isset($input['intersection_id']) ? (int)$input['intersection_id'] : null;
        $incident_type = sanitize($input['incident_type'] ?? '');
        $severity = sanitize($input['severity'] ?? 'medium');
        $description = sanitize($input['description'] ?? '');
        $latitude = isset($input['latitude']) ? (float)$input['latitude'] : null;
        $longitude = isset($input['longitude']) ? (float)$input['longitude'] : null;

        if (empty($incident_type)) {
            jsonResponse(['success' => false, 'message' => 'Incident type is required'], 400);
        }

        $stmt = $db->prepare("
            INSERT INTO traffic_incidents
            (intersection_id, incident_type, severity, description, latitude, longitude, reported_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $user_id = $_SESSION['user_id'];
        $stmt->bind_param("isssddi", $intersection_id, $incident_type, $severity, $description,
                         $latitude, $longitude, $user_id);

        if ($stmt->execute()) {
            jsonResponse([
                'success' => true,
                'message' => 'Incident reported successfully',
                'id' => $db->insert_id
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to report incident'], 500);
        }

    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }

} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}
?>