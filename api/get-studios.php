<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$locationId = isset($_GET['location_id']) ? intval($_GET['location_id']) : 0;

if ($locationId <= 0) {
    echo json_encode(['error' => 'Invalid location']);
    exit;
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT id, name, description FROM studios WHERE location_id = ? ORDER BY name");
$stmt->bind_param("i", $locationId);
$stmt->execute();
$result = $stmt->get_result();

$studios = [];
while ($row = $result->fetch_assoc()) {
    $studios[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode($studios);
?>
