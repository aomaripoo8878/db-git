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
$filter_status = $_GET['status'] ?? null; // ดึงค่าที่ส่งมาจากการคลิกการ์ด

// --- Handle Delete ---
if (isset($_GET['delete_id'])) {
  $delete_id = intval($_GET['delete_id']);

  // ตรวจสอบเจ้าของหรือ admin
  $stmt = $conn->prepare("SELECT employee_code FROM assets WHERE asset_id = ?");
  $stmt->bind_param("i", $delete_id);
  $stmt->execute();
  $stmt->bind_result($owner);
  $stmt->fetch();
  $stmt->close();

  if ($owner === $employee_code || $role === 'admin') {
    $stmt = $conn->prepare("DELETE FROM assets WHERE asset_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header("Location: asset_list.php" . ($filter_status ? "?status=" . urlencode($filter_status) : ""));
    exit;
  } else {
    echo "<script>alert('คุณไม่สามารถลบรายการนี้ได้');</script>";
  }
}

// --- Query แสดงรายการ ---
$whereClause = "";
$params = [];
$types = "";

if (!empty($filter_status)) {
  $whereClause = "WHERE status_name = ?";
  $params[] = $filter_status;
  $types .= "s";
}

$sql = "SELECT * FROM assets $whereClause ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>รายการทรัพย์สิน</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    .img-thumbnail {
      max-width: 80px;
      max-height: 80px;
      object-fit: contain;
    }
  </style>
</head>

<body>
  <div class="container mt-5">
    <h2 class="mb-4">รายการทรัพย์สิน <?= $filter_status ? "(สถานะ: " . htmlspecialchars($filter_status) . ")" : "" ?>
    </h2>

    <table class="table table-striped table-hover">
      <thead class="table-dark">
        <tr>
          <th>#</th>
          <th>รหัสทรัพย์สิน</th>
          <th>ชื่อทรัพย์สิน</th>
          <th>ประเภท</th>
          <th>วันที่ซื้อ</th>
          <th>ราคาซื้อ</th>
          <th>สถานที่เก็บ</th>
          <th>สถานะ</th>
          <th>รูปภาพ</th>
          <th>จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $no = 1;
        if ($result && $result->num_rows > 0):
          while ($row = $result->fetch_assoc()):
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($row['asset_code']) ?></td>
              <td><?= htmlspecialchars($row['asset_name']) ?></td>
              <td><?= htmlspecialchars($row['category_name']) ?></td>
              <td><?= htmlspecialchars($row['purchase_date']) ?></td>
              <td><?= number_format($row['purchase_price'], 2) ?></td>
              <td><?= htmlspecialchars($row['location_name']) ?></td>
              <td><?= htmlspecialchars($row['status_name']) ?></td>
              <td>
                <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                  <img src="<?= htmlspecialchars($row['image_path']) ?>" class="img-thumbnail">
                <?php endif; ?>
              </td>
              <td>
                <?php if ($row['employee_code'] === $employee_code || $role === 'admin'): ?>
                  <a href="asset_form.php?asset_id=<?= $row['asset_id'] ?>" class="btn btn-sm btn-warning">แก้ไข</a>
                  <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $row['asset_id'] ?>)">ลบ</button>
                <?php else: ?>
                  <span class="text-muted">ไม่สามารถแก้ไข/ลบ</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php
          endwhile;
        else:
          echo '<tr><td colspan="10" class="text-center">ยังไม่มีข้อมูลทรัพย์สิน</td></tr>';
        endif;
        ?>
      </tbody>
    </table>

    <!-- ปุ่มกลับไปหน้าหลัก -->
    <div class="mt-3">
      <a href="home.php?page=welcome" class="btn btn-secondary">← กลับไปหน้าหลัก</a>
    </div>
  </div>

  <script>
    function confirmDelete(id) {
      Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "คุณจะไม่สามารถกู้คืนข้อมูลนี้ได้!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'ใช่, ลบเลย!',
        cancelButtonText: 'ยกเลิก'
      }).then((result) => {
        if (result.isConfirmed) {
          let url = 'asset_list.php?delete_id=' + id;
          <?php if (!empty($filter_status)): ?>
            url += '&status=<?= urlencode($filter_status) ?>';
          <?php endif; ?>
          window.location.href = url;
        }
      });
    }
  </script>

</body>

</html>