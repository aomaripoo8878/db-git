<?php
session_start();
require 'db.php';
include 'style.php';
include 'nav.php';

if (!isset($_SESSION['employee_code'])) {
  header('Location: login.php');
  exit;
}

$employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'];
$page = $_GET['page'] ?? 'welcome';
$filter_status = $_GET['status'] ?? null; // ถ้ามีการคลิกการ์ด
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>หน้าหลักผู้ใช้</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
    }

    .sidebar {
      min-width: 220px;
      max-width: 220px;
      background-color: #f8f9fa;
      padding: 20px;
    }

    .sidebar a {
      display: block;
      margin-bottom: 10px;
      padding: 10px;
      color: #007bff;
      text-decoration: none;
      border-radius: 5px;
    }

    .sidebar a:hover {
      background-color: #007bff;
      color: #fff;
    }

    .content {
      flex: 1;
      padding: 20px;
    }

    .welcome {
      margin-bottom: 20px;
    }

    .status-badge {
      padding: 10px 20px;
      font-weight: bold;
      border-radius: 20px;
      font-size: 1.2em;
      color: white;
      cursor: pointer;
      display: inline-block;
    }

    .status-ใช้งาน {
      background-color: #28a745;
    }

    .status-เสีย {
      background-color: #ffc107;
      color: #000;
    }

    .status-จำหน่ายแล้ว {
      background-color: #6c757d;
    }
  </style>
</head>

<body>
  <div class="d-flex">
    <div class="sidebar">
      <h5>HOME</h5>
      <a href="home.php?page=welcome">หน้าหลัก</a>
      <a href="home.php?page=add_asset">เพิ่มรายการทรัพย์สิน</a>
      <a href="home.php?page=list_asset">รายการทรัพย์สินทั้งหมด</a>
      <a href="logout.php" class="text-danger">ออกจากระบบ</a>
    </div>

    <div class="content">
      <div class="welcome">
        <h4>ยินดีต้อนรับ, <?= htmlspecialchars($employee_code) ?></h4>
        <p>คุณเข้าสู่ระบบในฐานะ <strong><?= htmlspecialchars($role) ?></strong></p>
      </div>

      <?php
      switch ($page) {
        case 'add_asset':
          include 'asset_form.php';
          break;
        case 'list_asset':
          include 'asset_list.php';
          break;
        case 'welcome':
        default:
          // นับจำนวนตามสถานะ
          $statuses = ['ใช้งาน', 'เสีย', 'จำหน่ายแล้ว'];
          $statusCounts = ['ใช้งาน' => 0, 'เสีย' => 0, 'จำหน่ายแล้ว' => 0];

          $stmt = $conn->prepare("SELECT status_name, COUNT(*) as count FROM assets GROUP BY status_name");
          $stmt->execute();
          $result = $stmt->get_result();
          while ($row = $result->fetch_assoc()) {
            $statusCounts[$row['status_name']] = (int) $row['count'];
          }
          $stmt->close();
          ?>

          <div class="row">
            <?php foreach ($statuses as $status): ?>
              <div class="col-md-4 mb-3">
                <a href="home.php?page=list_asset&status=<?= urlencode($status) ?>" class="text-decoration-none">
                  <div class="card text-center">
                    <div class="card-body">
                      <h5 class="card-title"><?= htmlspecialchars($status) ?></h5>
                      <span class="status-badge status-<?= htmlspecialchars($status) ?>"><?= $statusCounts[$status] ?></span>
                    </div>
                  </div>
                </a>
              </div>
            <?php endforeach; ?>
          </div>

          <?php
          break;
      }
      ?>
    </div>
  </div>
</body>

</html>