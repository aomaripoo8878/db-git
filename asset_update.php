<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์']);
  exit;
}

$asset_id = intval($_POST['asset_id']);
$field = $_POST['field'];
$value = $_POST['value'];

// ตรวจสอบ field ที่อนุญาต
$allowed = ['asset_code', 'asset_name', 'category_name', 'purchase_date', 'purchase_price', 'location_name', 'status_name'];
if (!in_array($field, $allowed)) {
  echo json_encode(['status' => 'error', 'message' => 'ฟิลด์ไม่ถูกต้อง']);
  exit;
}

$stmt = $conn->prepare("UPDATE assets SET $field=? WHERE asset_id=?");
if ($field === 'purchase_price')
  $stmt->bind_param("di", $value, $asset_id);
else
  $stmt->bind_param("si", $value, $asset_id);

if ($stmt->execute()) {
  echo json_encode(['status' => 'success']);
} else {
  echo json_encode(['status' => 'error', 'message' => $stmt->error]);
}
$stmt->close();
?>