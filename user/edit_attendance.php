<?php
include("../connect_db.php");
session_start();
ob_start();

// ตรวจสอบการล็อกอิน
if (empty($_SESSION['EmployeeID'])) {
    header("Location:../index.php");
    exit();
}

$EmployeeID = $_SESSION['EmployeeID'];

// ตรวจสอบว่าได้รับ AttendanceID ผ่าน GET
$AttendanceID = $_GET['id'] ?? '';
if (empty($AttendanceID)) {
    echo "<script>alert('ไม่พบรหัสบันทึกเวลา'); window.location='attendance.php';</script>";
    exit;
}

// ดึงข้อมูลจาก attendance โดยตรวจสอบ EmployeeID ด้วย
$sql = "SELECT * FROM attendance WHERE AttendanceID = ? AND EmployeeID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $AttendanceID, $EmployeeID);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    echo "<script>alert('ไม่พบข้อมูล หรือคุณไม่มีสิทธิ์แก้ไข'); window.location='attendance.php';</script>";
    exit;
}

// เมื่อผู้ใช้กดบันทึก
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $Dates = $_POST['Dates'] ?? '';
    $Timein = $_POST['Timein'] ?? '';
    $Timeout = $_POST['Timeout'] ?? '';

    if (!empty($Dates) && !empty($Timein)) {
        $update = "UPDATE attendance 
                   SET Dates = ?, Timein = ?, Timeout = ? 
                   WHERE AttendanceID = ? AND EmployeeID = ?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("sssss", $Dates, $Timein, $Timeout, $AttendanceID, $EmployeeID);

        if ($stmt->execute()) {
            echo "<script>alert('อัปเดตข้อมูลเรียบร้อยแล้ว'); window.location='attendance.php';</script>";
            exit;
        } else {
            echo "<script>alert('เกิดข้อผิดพลาด: " . $stmt->error . "');</script>";
        }
    } else {
        echo "<script>alert('กรุณากรอกวันที่และเวลาเข้า');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>แก้ไขเวลาเข้างาน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f4f6f9;
        }

        .container {
            max-width: 600px;
            margin: 50px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            color: #0b63d4;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="date"],
        input[type="time"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .form-buttons {
            text-align: center;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-primary {
            background: #0b63d4;
            color: #fff;
            margin-right: 10px;
        }

        .btn-primary:hover {
            background: #084ba1;
        }

        .btn-secondary {
            background: #6c757d;
            color: #fff;
            text-decoration: none;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>แก้ไขเวลาเข้างาน (ID: <?= htmlspecialchars($AttendanceID) ?>)</h1>
        <form method="POST">
            <div class="form-group">
                <label>วันที่</label>
                <input type="date" name="Dates" value="<?= htmlspecialchars($data['Dates']) ?>" required>
            </div>
            <div class="form-group">
                <label>เวลาเข้า</label>
                <input type="time" name="Timein" value="<?= htmlspecialchars($data['Timein']) ?>" required>
            </div>
            <div class="form-group">
                <label>เวลาออก</label>
                <input type="time" name="Timeout" value="<?= htmlspecialchars($data['Timeout']) ?>">
            </div>
            <div class="form-buttons">
                <button type="submit" class="btn btn-primary">💾 บันทึก</button>
                <a href="attendance.php" class="btn btn-secondary">↩ ยกเลิก</a>
            </div>
        </form>
    </div>
</body>

</html>