<?php
session_start();
ob_start();

include("connect_db.php");

// รับค่าจากฟอร์ม
$Username = trim($_POST['Username'] ?? '');
$Password = trim($_POST['PasswordHash'] ?? ''); // ฟิลด์นี้คือรหัสผ่านที่ผู้ใช้พิมพ์เข้ามา

// ตรวจสอบว่ามี username นี้อยู่ในระบบไหม
$sql = "SELECT * FROM account WHERE Username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $Username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $r = $result->fetch_assoc();

    // ตรวจสอบรหัสผ่านด้วย password_verify
    if (password_verify($Password, $r['PasswordHash'])) {
        $_SESSION['Username'] = $r['Username'];
        $_SESSION['Role'] = $r['Role'];

        // ✅ เช็ก role แล้วเปลี่ยนเส้นทางไปตามโฟลเดอร์
        if ($r['Role'] === 'admin') {
            echo "<script>
                alert('เข้าสู่ระบบสำเร็จ! ยินดีต้อนรับผู้ดูแลระบบ');
                window.location = 'admin/home.php';
            </script>";
        } elseif ($r['Role'] === 'employee') {
            echo "<script>
                alert('เข้าสู่ระบบสำเร็จ! ยินดีต้อนรับพนักงาน');
                window.location = 'employee/home.php';
            </script>";
        } else {
            // เผื่อมี role อื่นในอนาคต
            echo "<script>
                alert('เข้าสู่ระบบสำเร็จ!');
                window.location = 'home.php';
            </script>";
        }
    } else {
        echo "<script>
            alert('รหัสผ่านไม่ถูกต้อง');
            window.location = 'index.php';
        </script>";
    }
} else {
    echo "<script>
        alert('ไม่พบบัญชีผู้ใช้นี้');
        window.location = 'index.php';
    </script>";
}

$stmt->close();
$conn->close();
?>
