<?php
session_start();
require 'db.php';
include 'style.php';

if (!isset($_SESSION['employee_code'])) {
  header('Location: login.php');
  exit;
}

$employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'];
$msg = "";

// ค่า default ของ asset
$asset = [
  'asset_id' => '',
  'asset_code' => '',
  'asset_name' => '',
  'category_name' => '',
  'purchase_date' => '',
  'purchase_price' => '',
  'location_name' => '',
  'status_name' => 'ใช้งาน',
  'description' => '',
  'image_path' => ''
];

// ตรวจสอบว่าเป็นแก้ไข
if (isset($_GET['asset_id'])) {
  $asset_id = intval($_GET['asset_id']);
  $stmt = $conn->prepare("SELECT * FROM assets WHERE asset_id=?");
  $stmt->bind_param("i", $asset_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($result->num_rows > 0) {
    $asset = $result->fetch_assoc();
    if ($asset['employee_code'] !== $employee_code && $role !== 'admin') {
      die("คุณไม่สามารถแก้ไขรายการนี้ได้");
    }
  } else {
    $msg = "ไม่พบข้อมูลทรัพย์สิน";
  }
}

// บันทึกข้อมูลเมื่อ submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $asset_code = $_POST['asset_code'];
  $asset_name = $_POST['asset_name'];
  $category_name = $_POST['category_name'];
  $purchase_date = $_POST['purchase_date'];
  $purchase_price = $_POST['purchase_price'];
  $location_name = $_POST['location_name'];
  $status_name = $_POST['status_name'];
  $description = $_POST['description'];
  $asset_id = $_POST['asset_id'];

  $image_path = $asset['image_path'];
  if (!empty($_FILES['image']['name'])) {
    $upload_dir = "uploads/";
    if (!is_dir($upload_dir))
      mkdir($upload_dir, 0777, true);
    $file_name = time() . "_" . basename($_FILES['image']['name']);
    $target_file = $upload_dir . $file_name;
    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
      $image_path = $target_file;
    }
  }

  if ($asset_id) {
    $stmt = $conn->prepare("
            UPDATE assets SET
                asset_code=?, asset_name=?, category_name=?, purchase_date=?, purchase_price=?,
                location_name=?, status_name=?, description=?, image_path=?, employee_code=?
            WHERE asset_id=?
        ");
    $stmt->bind_param(
      "ssssdsssssi",
      $asset_code,
      $asset_name,
      $category_name,
      $purchase_date,
      $purchase_price,
      $location_name,
      $status_name,
      $description,
      $image_path,
      $employee_code,
      $asset_id
    );
    $msg = $stmt->execute() ? "แก้ไขเรียบร้อยแล้ว" : "เกิดข้อผิดพลาด: " . $stmt->error;
  } else {
    $stmt = $conn->prepare("
            INSERT INTO assets
            (asset_code, asset_name, category_name, purchase_date, purchase_price, location_name, status_name, description, image_path, employee_code)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
    $stmt->bind_param(
      "ssssdsssss",
      $asset_code,
      $asset_name,
      $category_name,
      $purchase_date,
      $purchase_price,
      $location_name,
      $status_name,
      $description,
      $image_path,
      $employee_code
    );
    $msg = $stmt->execute() ? "บันทึกเรียบร้อยแล้ว" : "เกิดข้อผิดพลาด: " . $stmt->error;
  }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title><?= $asset['asset_id'] ? 'แก้ไข' : 'เพิ่ม' ?>ทรัพย์สิน</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* ปุ่มเล็กกะทัดรัด */
    .btn-compact {
      padding: 0.25rem 0.5rem !important;
      font-size: 0.75rem !important;
      line-height: 1 !important;
    }
  </style>
</head>

<body class="bg-light">
  <div class="container mt-5">
    <h2 class="mb-4"><?= $asset['asset_id'] ? 'แก้ไข' : 'เพิ่ม' ?>ทรัพย์สิน</h2>

    <?php if ($msg): ?>
      <div class="alert alert-info"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card p-4 shadow-sm bg-white">
      <input type="hidden" name="asset_id" value="<?= htmlspecialchars($asset['asset_id']) ?>">

      <div class="mb-3">
        <label class="form-label">รหัสทรัพย์สิน</label>
        <input type="text" name="asset_code" class="form-control" required
          value="<?= htmlspecialchars($asset['asset_code']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">ชื่อทรัพย์สิน</label>
        <input type="text" name="asset_name" class="form-control" required
          value="<?= htmlspecialchars($asset['asset_name']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">ประเภท</label>
        <input type="text" name="category_name" class="form-control" required
          value="<?= htmlspecialchars($asset['category_name']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">วันที่ซื้อ</label>
        <input type="date" name="purchase_date" class="form-control"
          value="<?= htmlspecialchars($asset['purchase_date']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">ราคาซื้อ</label>
        <input type="number" step="0.01" name="purchase_price" class="form-control"
          value="<?= htmlspecialchars($asset['purchase_price']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">สถานที่เก็บ</label>
        <input type="text" name="location_name" class="form-control"
          value="<?= htmlspecialchars($asset['location_name']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">สถานะ</label>
        <select name="status_name" class="form-select">
          <option value="ใช้งาน" <?= $asset['status_name'] == 'ใช้งาน' ? 'selected' : '' ?>>ใช้งาน</option>
          <option value="เสีย" <?= $asset['status_name'] == 'เสีย' ? 'selected' : '' ?>>เสีย</option>
          <option value="จำหน่ายแล้ว" <?= $asset['status_name'] == 'จำหน่ายแล้ว' ? 'selected' : '' ?>>จำหน่ายแล้ว</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">รายละเอียด</label>
        <textarea name="description" class="form-control"><?= htmlspecialchars($asset['description']) ?></textarea>
      </div>

      <div class="mb-3">
        <label class="form-label">รูปภาพ</label>
        <input type="file" name="image" class="form-control">
        <?php if ($asset['image_path'] && file_exists($asset['image_path'])): ?>
          <img src="<?= htmlspecialchars($asset['image_path']) ?>" class="img-thumbnail mt-2" style="max-width:150px;">
        <?php endif; ?>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <button type="submit" class="btn btn-primary btn-sm btn-compact">
          <?= $asset['asset_id'] ? 'อัปเดต' : 'บันทึก' ?>
        </button>
        <a href="asset_list.php" class="btn btn-secondary btn-sm btn-compact">กลับไปหน้ารายการ</a>
      </div>
    </form>
  </div>
</body>

</html>