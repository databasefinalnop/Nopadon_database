<?php
include("../connect_db.php");

session_start();
ob_start();

if (empty($_SESSION['EmployeeID'])) {
    header("Location:../index.php");
    exit();
}

$EmployeeID = $_SESSION['EmployeeID'];
// รับค่า id (ซึ่งก็คือ AttendanceID)
$id = isset($_GET['id']) ? $_GET['id'] : '';

if (!empty($id)) {

    // ‼️‼️ ใช้ AttendanceID ที่ถูกต้อง (ซึ่งตอนนี้มีในตารางแล้ว) ‼️‼️
    $sql = "DELETE FROM attendance WHERE AttendanceID = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("❌ SQL Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $id); // "i" for integer

    if ($stmt->execute()) {
        echo "<script>
                alert('✅ ลบข้อมูลเรียบร้อยแล้ว');
                window.location='attendance.php';
              </script>";
    } else {
        echo "<script>
                alert('❌ ลบข้อมูลไม่สำเร็จ: " . $stmt->error . "');
                window.location='attendance.php';
              </script>";
    }

    $stmt->close();
} else {
    echo "<script>
            alert('⚠️ ไม่พบรหัสที่จะลบ');
            window.location='attendance.php';
          </script>";
}

$conn->close();
?>