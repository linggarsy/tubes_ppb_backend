<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responseError('Method tidak diizinkan', 405);
}

$userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
if ($userId <= 0) responseError('user_id tidak valid');

$conn = getConnection();

// Ambil 7 data terakhir
$stmt = $conn->prepare(
    'SELECT berat, dicatat_at FROM riwayat_berat 
     WHERE user_id = ? 
     ORDER BY dicatat_at DESC 
     LIMIT 7'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

$riwayat = [];
while ($row = $result->fetch_assoc()) {
    $riwayat[] = [
        'berat'      => (float) $row['berat'],
        'dicatat_at' => $row['dicatat_at'],
    ];
}

// Balik urutan supaya dari lama ke baru
$riwayat = array_reverse($riwayat);

$stmt->close();
$conn->close();

responseSuccess([
    'riwayat' => $riwayat,
    'total'   => count($riwayat),
]);