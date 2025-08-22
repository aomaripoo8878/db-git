<?php
session_start();
require 'db.php';
include 'nav.php';
include 'style.php';

if (!isset($_SESSION['employee_code']) || $_SESSION['role'] !== 'admin') {
  header('Location: login.php');
  exit;
}


$employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title> (Admin):ระบบจัดการทรัพย์สิน</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    .editable {
      cursor: pointer;
    }

    .img-thumbnail {
      max-width: 80px;
      max-height: 80px;
      object-fit: contain;
    }
  </style>
</head>

<body>
  <div class="container mt-5">
    <h2>(Admin):ระบบจัดการทรัพย์สิน</h2>

    <input type="text" id="searchInput" class="form-control mb-3" placeholder="ค้นหา...">

    <table class="table table-striped table-hover" id="assetTable">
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
        $sql = "SELECT * FROM assets ORDER BY created_at DESC";
        $result = $conn->query($sql);
        $no = 1;
        if ($result && $result->num_rows > 0):
          while ($row = $result->fetch_assoc()):
            ?>
            <tr data-id="<?= $row['asset_id'] ?>">
              <td><?= $no++ ?></td>
              <td class="editable" data-field="asset_code"><?= htmlspecialchars($row['asset_code']) ?></td>
              <td class="editable" data-field="asset_name"><?= htmlspecialchars($row['asset_name']) ?></td>
              <td class="editable" data-field="category_name"><?= htmlspecialchars($row['category_name']) ?></td>
              <td class="editable" data-field="purchase_date"><?= htmlspecialchars($row['purchase_date']) ?></td>
              <td class="editable" data-field="purchase_price"><?= htmlspecialchars($row['purchase_price']) ?></td>
              <td class="editable" data-field="location_name"><?= htmlspecialchars($row['location_name']) ?></td>
              <td class="editable" data-field="status_name"><?= htmlspecialchars($row['status_name']) ?></td>
              <td>
                <?php if ($row['image_path'] && file_exists($row['image_path'])): ?>
                  <img src="<?= htmlspecialchars($row['image_path']) ?>" class="img-thumbnail edit-image"
                    data-id="<?= $row['asset_id'] ?>">
                <?php else: ?>
                  <span class="edit-image text-primary" style="cursor:pointer;"
                    data-id="<?= $row['asset_id'] ?>">เพิ่มรูป</span>
                <?php endif; ?>
              </td>
              <td>
                <button class="btn btn-sm btn-danger btn-delete">ลบ</button>
              </td>
            </tr>
            <?php
          endwhile;
        else:
          ?>
          <tr>
            <td colspan="10" class="text-center">ยังไม่มีข้อมูลทรัพย์สิน</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <script>
    $(document).ready(function () {

      // Inline edit text/select
      $('.editable').click(function () {
        if ($(this).find('input, select').length > 0) return;
        var td = $(this);
        var value = td.text();
        var field = td.data('field');
        var tr = td.closest('tr');
        var id = tr.data('id');

        if (field === 'status_name') {
          var input = $('<select class="form-select form-select-sm"><option>ใช้งาน</option><option>เสีย</option><option>จำหน่ายแล้ว</option></select>');
          input.val(value);
        } else {
          var input = $('<input type="text" class="form-control form-control-sm">').val(value);
        }

        td.html(input);
        input.focus();

        input.blur(function () {
          var newValue = $(this).val();
          td.text(newValue);

          $.post('asset_update.php', { asset_id: id, field: field, value: newValue }, function (data) {
            if (data.status === 'success') {
              Swal.fire({ icon: 'success', title: 'บันทึกเรียบร้อย', timer: 1000, showConfirmButton: false });
            } else {
              Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: data.message });
              td.text(value);
            }
          }, 'json');
        });
      });

      // Inline image edit
      $('.edit-image').click(function () {
        var id = $(this).data('id');
        Swal.fire({
          title: 'อัปโหลดรูปภาพ',
          html: '<input type="file" id="swalFile" class="swal2-file">',
          showCancelButton: true,
          confirmButtonText: 'อัปโหลด',
        }).then((result) => {
          if (result.isConfirmed) {
            var file = $('#swalFile')[0].files[0];
            if (!file) { Swal.fire('กรุณาเลือกไฟล์'); return; }
            var formData = new FormData();
            formData.append('asset_id', id);
            formData.append('image', file);

            $.ajax({
              url: 'asset_update_image.php',
              type: 'POST',
              data: formData,
              contentType: false,
              processData: false,
              dataType: 'json',
              success: function (data) {
                if (data.status === 'success') {
                  Swal.fire({ icon: 'success', title: 'อัปโหลดเรียบร้อย', timer: 1000, showConfirmButton: false });
                  location.reload();
                } else {
                  Swal.fire('เกิดข้อผิดพลาด', data.message, 'error');
                }
              }
            });
          }
        });
      });

      // Delete
      $('.btn-delete').click(function () {
        var tr = $(this).closest('tr');
        var id = tr.data('id');
        Swal.fire({
          title: 'คุณแน่ใจหรือไม่?',
          text: "ลบรายการนี้ไม่สามารถกู้คืนได้!",
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'ใช่, ลบ!',
          cancelButtonText: 'ยกเลิก'
        }).then((result) => {
          if (result.isConfirmed) {
            $.post('asset_delete.php', { asset_id: id }, function (data) {
              if (data.status === 'success') {
                tr.remove();
                Swal.fire('ลบเรียบร้อยแล้ว!', '', 'success');
              } else {
                Swal.fire('เกิดข้อผิดพลาด', data.message, 'error');
              }
            }, 'json');
          }
        });
      });

      // Search
      $('#searchInput').on('keyup', function () {
        var val = $(this).val().toLowerCase();
        $('#assetTable tbody tr').filter(function () {
          $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1)
        });
      });

    });
  </script>

</body>

</html>