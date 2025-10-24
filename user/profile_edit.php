<?php
session_start();
ob_start();

if (empty($_SESSION['EmployeeID'])) {
    header("Location:../index.php");
    exit();
}

$EmployeeID = $_SESSION['EmployeeID'];

include("../connect_db.php");

// ดึงข้อมูลพนักงาน
$sql = "SELECT * FROM employee WHERE EmployeeID = '$EmployeeID'";
$rs = $conn->query($sql);
$employee = $rs->fetch_object();

// หากมีการกดบันทึก
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $birthday = $_POST['birthday'];

    $update_sql = "UPDATE employee SET 
        FirstName='$firstname',
        Lastname='$lastname',
        birthday='$birthday'
        WHERE EmployeeID='$EmployeeID'";

    if ($conn->query($update_sql)) {
        echo "<script>alert('บันทึกข้อมูลเรียบร้อย'); window.location='profile.php';</script>";
    } else {
        echo "เกิดข้อผิดพลาด: " . $conn->error;
    }
}
?>

<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>แก้ไขข้อมูลโปรไฟล์ - Payroll System</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #fff;
            --accent: #0b63d4;
        }

        * {
            box-sizing: border-box;
            font-family: 'Kanit', sans-serif;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: #12222b;
        }

        .container {
            max-width: 500px;
            margin: 40px auto;
            padding: 20px;
        }

        .card {
            background: var(--card);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(10, 30, 60, .06);
        }

        h2 {
            margin-bottom: 24px;
            color: var(--accent);
            justify-content: center;
            display: flex;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            font-weight: 600;
            color: #334;
            display: block;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="date"] {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            background: var(--accent);
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn.secondary {
            background: #6c757d;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="card">
            <h2>แก้ไขข้อมูลโปรไฟล์</h2>
            <form method="POST">
                <div class="form-group">
                    <label>ชื่อ:</label>
                    <input type="text" name="firstname" value="<?= htmlspecialchars($employee->FirstName ?? '') ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>นามสกุล:</label>
                    <input type="text" name="lastname" value="<?= htmlspecialchars($employee->Lastname ?? '') ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>วันเกิด:</label>
                    <input type="date" name="birthday" value="<?= htmlspecialchars($employee->birthday ?? '') ?>">
                </div>

                <div class="actions">
                    <button type="submit" class="btn">บันทึก</button>
                    <button type="reset" class="btn secondary">รีเซ็ต</button>
                    <a href="profile.php" class="btn secondary">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</body>

</html>