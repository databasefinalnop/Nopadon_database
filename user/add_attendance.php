<?php
include("../connect_db.php");
session_start();
ob_start();

// ตรวจสอบว่ามีการล็อกอินหรือไม่
if (empty($_SESSION['EmployeeID'])) {
    header("Location:../index.php");
    exit();
}

$EmployeeID = $_SESSION['EmployeeID'];

// ดึงข้อมูลชื่อพนักงานจากฐานข้อมูล (ใช้แสดงในฟอร์มเท่านั้น)
$sql = "SELECT FirstName, Lastname FROM employee WHERE EmployeeID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $EmployeeID);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();
$EmployeeName = $employee ? $employee['FirstName'] . " " . $employee['Lastname'] : '';
$stmt->close();

// ฟังก์ชันสร้าง AttendanceID ใหม่
function generateAttendanceID($conn)
{
    $sql = "SELECT AttendanceID FROM attendance ORDER BY AttendanceID DESC LIMIT 1";
    $result = $conn->query($sql);
    $newID = "AT0001";

    if ($result && $row = $result->fetch_assoc()) {
        $lastID = $row['AttendanceID'];
        $num = (int) substr($lastID, 2) + 1;
        $newID = "AT" . str_pad($num, 4, "0", STR_PAD_LEFT);
    }

    return $newID;
}

// เมื่อผู้ใช้กดปุ่ม 'บันทึก'
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $Dates = $_POST['Dates'] ?? '';
    $Timein = $_POST['Timein'] ?? '';
    $Timeout = $_POST['Timeout'] ?? '';

    // ตรวจสอบข้อมูลเบื้องต้น
    if (empty($EmployeeID) || empty($Dates) || empty($Timein)) {
        echo "<script>alert('❌ กรุณากรอกข้อมูล วันที่ และเวลาเข้า ให้ครบถ้วน');</script>";
    } else {
        // สร้าง AttendanceID ใหม่
        $AttendanceID = generateAttendanceID($conn);

        // กำหนดค่าเริ่มต้น
        $AbsentType = 'ปกติ';
        $Deduction = 0.00;
        $LateMinutes = null;

        $sql = "INSERT INTO attendance 
                (AttendanceID, EmployeeID, Dates, Timein, Timeout, LateMinutes, AbsentType, Deduction) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            echo "<script>alert('❌ SQL Prepare failed: " . $conn->error . "');</script>";
        } else {
            $stmt->bind_param("sssssssd", $AttendanceID, $EmployeeID, $Dates, $Timein, $Timeout, $LateMinutes, $AbsentType, $Deduction);

            if ($stmt->execute()) {
                echo "<script>
                        alert('✅ เพิ่มบันทึกเวลาเรียบร้อยแล้ว');
                        window.location='attendance.php';
                      </script>";
                exit;
            } else {
                echo "<script>alert('❌ เพิ่มข้อมูลไม่สำเร็จ: " . $stmt->error . "');</script>";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>เพิ่มบันทึกเวลาเข้างาน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 650px;
            margin: 60px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            padding: 35px 45px;
        }

        h1 {
            text-align: center;
            color: #0b63d4;
            font-size: 26px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="date"],
        input[type="time"] {
            width: 100%;
            padding: 10px 14px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 8px;
            transition: all 0.25s ease;
        }

        input:focus {
            border-color: #0b63d4;
            box-shadow: 0 0 6px rgba(11, 99, 212, 0.25);
            outline: none;
        }

        .form-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 10px 24px;
            font-size: 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: #0b63d4;
            color: #fff;
        }

        .btn-primary:hover {
            background-color: #084ba1;
            transform: scale(1.05);
        }

        .btn-secondary {
            background-color: #6c757d;
            color: #fff;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            transform: scale(1.05);
        }

        input[readonly] {
            background-color: #e9ecef;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>เพิ่มบันทึกเวลาเข้างานใหม่</h1>
        <form method="POST">

            <div class="form-group">
                <label>รหัสพนักงาน</label>
                <input type="text" name="EmployeeID" value="<?= htmlspecialchars($EmployeeID) ?>" readonly>
            </div>

            <div class="form-group">
                <label>ชื่อพนักงาน</label>
                <input type="text" value="<?= htmlspecialchars($FirstName) ?>" readonly>
            </div>

            <div class="form-group">
                <label>วันที่</label>
                <input type="date" name="Dates" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label>เวลาเข้า</label>
                <input type="time" name="Timein" value="<?= date('H:i') ?>" required>
            </div>

            <div class="form-group">
                <label>เวลาออก (ถ้ายังไม่มีให้เว้นว่าง)</label>
                <input type="time" name="Timeout">
            </div>

            <div class="form-buttons">
                <button type="submit" class="btn btn-primary">➕ บันทึก</button>
                <a href="attendance.php" class="btn btn-secondary">↩ ยกเลิก</a>
            </div>
        </form>
    </div>
</body>

</html>