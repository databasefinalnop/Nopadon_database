<?php
session_start();
ob_start();

include("connect_db.php");

$userid = @$_POST['adminid'];   // ใช้ตัวเดียวกันทั้ง admin และ employee
$password = @$_POST['password'];

// ---- เช็คในตาราง admin ก่อน ----
$sql_admin = "SELECT * FROM admin WHERE adminid = '$userid' AND password = '$password' ";
$rs_admin = $conn->query($sql_admin);

if ($rs_admin && mysqli_num_rows($rs_admin) > 0) {
    $admin = $rs_admin->fetch_object();

    // ตั้ง session สำหรับ admin
    $_SESSION['adminid'] = $admin->adminid;
    $_SESSION['role'] = 'admin';

    echo "<script>
        alert('ยินดีต้อนรับผู้ดูแลระบบ');
        window.location = 'home.php'; // ถ้าไฟล์อยู่ในโฟลเดอร์เดียวกัน
    </script>";
    exit();
}

// ---- ถ้าไม่พบใน admin ให้เช็คตาราง employee ----
$sql_emp = "SELECT * FROM employee WHERE EmployeeID = '$userid' AND birthday = '$password' ";
$rs_emp = $conn->query($sql_emp);

if ($rs_emp && mysqli_num_rows($rs_emp) > 0) {
    $emp = $rs_emp->fetch_object();

    // ตั้ง session สำหรับ employee
    $_SESSION['EmployeeID'] = $emp->EmployeeID;
    $_SESSION['FirstName'] = $emp->FirstName;
    $_SESSION['Lastname'] = $emp->Lastname;
    $_SESSION['role'] = 'employee';

    echo "<script>
        alert('ยินดีต้อนรับพนักงาน');
        window.location = '/Nopadon_database/user/profile.php'; // ถ้าอยู่ในโฟลเดอร์ย่อย
    </script>";
    exit();
}

// ---- ถ้าไม่พบทั้งสองตาราง ----
echo "<script>
    alert('ไม่สามารถเข้าสู่ระบบได้ กรุณาตรวจสอบรหัสอีกครั้ง');
    window.location = 'index.php';
</script>";
exit();
?>