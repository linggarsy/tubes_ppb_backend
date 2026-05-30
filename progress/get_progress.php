<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responseError('Method tidak diizinkan', 405);
}

$userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
if ($userId <= 0) responseError('user_id tidak valid');

$conn = getConnection();

$stmt = $conn->prepare(
    'SELECT hari, selesai_at FROM progress WHERE user_id = ? ORDER BY selesai_at ASC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

$completedDays = [];
while ($row = $result->fetch_assoc()) {
    $completedDays[] = $row['hari'];
}

$stmt->close();
$conn->close();

responseSuccess([
    'completed_days' => $completedDays,
    'total'          => count($completedDays),
]);