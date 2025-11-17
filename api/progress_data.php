<?php
require '../config.php';
header('Content-Type: application/json');
$stmt = $pdo->query('SELECT u.nama, IFNULL(AVG(t.progress),0) as avg_progress FROM users u LEFT JOIN tasks t ON t.assigned_to = u.id GROUP BY u.id');
$data = $stmt->fetchAll();
echo json_encode($data);
