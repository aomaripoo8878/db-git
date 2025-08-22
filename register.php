<?php
session_start();
include 'style.php';
include 'nav.php';
require 'db.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $employee_code = trim($_POST['employee_code'] ?? '');
  $employee_name = trim($_POST['employee_name'] ?? '');
  $department = trim($_POST['department'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm_password = $_POST['confirm_password'] ?? '';
  $email = trim($_POST['email'] ?? '');
  $role = $_POST['role'] ?? 'user';

  // ตรวจสอบค่าว่าง
  if (empty($employee_code) || empty($employee_name) || empty($department) || empty($password) || empty($confirm_password) || empty($email)) {
    $errors[] = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
  }

  // ตรวจสอบรหัสผ่าน
  if ($password !== $confirm_password) {
    $errors[] = "รหัสผ่านไม่ตรงกัน";
  }

  // ตรวจสอบอีเมล
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "รูปแบบอีเมลไม่ถูกต้อง";
  }

  // ตรวจสอบว่า employee_code ซ้ำหรือไม่
  if (empty($errors)) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE employee_code = ?");
    $stmt->bind_param("s", $employee_code);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $errors[] = "รหัสพนักงานนี้มีอยู่แล้ว";
    }
    $stmt->close();
  }

  // ตรวจสอบ email ซ้ำ
  if (empty($errors)) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $errors[] = "อีเมลนี้ถูกใช้งานแล้ว";
    }
    $stmt->close();
  }

  // บันทึกลง DB
  if (empty($errors)) {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (employee_code, employee_name, department, password_hash, email, role) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $employee_code, $employee_name, $department, $password_hash, $email, $role);

    if ($stmt->execute()) {
      $success = true;
    } else {
      $errors[] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $stmt->error;
    }

    $stmt->close();
  }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>สมัครสมาชิก</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-light">
  <div class="container mt-5">
    <div class="card mx-auto" style="max-width: 600px;">
      <div class="card-body">
        <h3 class="card-title mb-4 text-center">สมัครสมาชิก</h3>

        <?php if ($success): ?>
          <script>
            Swal.fire({
              icon: 'success',
              title: 'สมัครสมาชิกเรียบร้อยแล้ว',
              text: 'คุณสามารถเข้าสู่ระบบได้ทันที',
              confirmButtonText: 'ตกลง'
            }).then(() => { window.location = 'login.php'; });
          </script>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <script>
            Swal.fire({
              icon: 'error',
              title: 'เกิดข้อผิดพลาด',
              html: '<?= implode("<br>", array_map("htmlspecialchars", $errors)) ?>'
            });
          </script>
        <?php endif; ?>

        <form method="post" action="">
          <div class="mb-3">
            <label for="email" class="form-label">อีเมล</label>
            <input type="email" class="form-control" name="email" required
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label for="employee_code" class="form-label">รหัสพนักงาน</label>
            <input type="text" class="form-control" name="employee_code" required
              value="<?= htmlspecialchars($_POST['employee_code'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label for="employee_name" class="form-label">ชื่อพนักงาน</label>
            <input type="text" class="form-control" name="employee_name" required
              value="<?= htmlspecialchars($_POST['employee_name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label for="department" class="form-label">แผนก</label>
            <input type="text" class="form-control" name="department" required
              value="<?= htmlspecialchars($_POST['department'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">รหัสผ่าน</label>
            <input type="password" class="form-control" name="password" required>
          </div>
          <div class="mb-3">
            <label for="confirm_password" class="form-label">ยืนยันรหัสผ่าน</label>
            <input type="password" class="form-control" name="confirm_password" required>
          </div>
          <div class="mb-3">
            <label for="role" class="form-label">สิทธิ์การใช้งาน</label>
            <select class="form-select" name="role" required>
              <option value="user" <?= (($_POST['role'] ?? '') === 'user') ? 'selected' : '' ?>>ผู้ใช้ทั่วไป</option>
              <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>ผู้ดูแลระบบ</option>
            </select>
          </div>
          <div class="d-grid">
            <button type="submit" class="btn btn-primary">สมัครสมาชิก</button>
          </div>
        </form>

        <p class="mt-3 text-center">มีบัญชีแล้ว? <a href="login.php">เข้าสู่ระบบ</a></p>
      </div>
    </div>
  </div>
  <?php include 'footer.php'; ?>
</body>

</html>