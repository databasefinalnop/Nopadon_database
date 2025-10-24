<?php
include("connect_db.php");

// รับค่า EmployeeID ที่ต้องการลบ
$EmployeeID = @$_GET['EmployeeID'];

// ตรวจสอบว่ามี EmployeeID หรือไม่
if (empty($EmployeeID)) {
    ?>
    <script>
        alert("ไม่พบรหัสพนักงาน");
        window.location = "employee.php";
    </script>
    <?php
    exit();
}

// ลบข้อมูลในตาราง account ก่อน
$conn->query("DELETE FROM account WHERE EmployeeID = '$EmployeeID'");

// ลบข้อมูลพนักงานจากตาราง employee
$sql = "DELETE FROM employee WHERE EmployeeID = '$EmployeeID'";
$rs = $conn->query($sql);

if ($rs) {
    ?>
    <script>
        alert("ลบข้อมูลพนักงานสำเร็จ");
        window.location = "employee.php";
    </script>
    <?php
} else {
    ?>
    <script>
        alert("ไม่สามารถลบข้อมูลพนักงานได้");
        window.location = "employee.php";
    </script>
    <?php
}
?>