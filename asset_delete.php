<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์']);
  exit;
}

$asset_id = intval($_POST['asset_id']);

$stmt = $conn->prepare("DELETE FROM assets WHERE asset_id=?");
$stmt->bind_param("i", $asset_id);
if ($stmt->execute()) {
  echo json_encode(['status' => 'success']);
} else {
  echo json_encode(['status' => 'error', 'message' => $stmt->error]);
}
$stmt->close();
?>