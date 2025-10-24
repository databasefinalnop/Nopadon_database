<?php
// logout.php
session_start();
session_unset();
session_destroy();

// ใช้ JavaScript แสดง alert แล้วเปลี่ยนหน้า
echo "<script>
        alert('ออกจากระบบเรียบร้อยแล้ว');
        window.location.href='index.php';
      </script>";
exit;
?>