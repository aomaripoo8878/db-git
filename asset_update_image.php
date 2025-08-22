<?php
session_start();
require 'db.php';
include 'nav.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์']);
  exit;
}

$asset_id = intval($_POST['asset_id']);
if (!isset($_FILES['image'])) {
  echo json_encode(['status' => 'error', 'message' => 'ไม่ได้เลือกไฟล์']);
  exit;
}

$upload_dir = "uploads/";
if (!is_dir($upload_dir))
  mkdir($upload_dir, 0777, true);

$file_name = time() . '_' . basename($_FILES['image']['name']);
$target_file = $upload_dir . $file_name;

if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
  $stmt = $conn->prepare("UPDATE assets SET image_path=? WHERE asset_id=?");
  $stmt->bind_param("si", $target_file, $asset_id);
  if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
  } else {
    echo json_encode(['status' => 'error', 'message' => $stmt->error]);
  }
  $stmt->close();
} else {
  echo json_encode(['status' => 'error', 'message' => 'อัปโหลดไม่สำเร็จ']);
}
?>