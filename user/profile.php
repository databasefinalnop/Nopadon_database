<?php
session_start();
ob_start();

if (empty($_SESSION['EmployeeID'])) {
    header("Location:../index.php");
    exit();
}

$EmployeeID = $_SESSION['EmployeeID'];

include("../connect_db.php");
$sql = "SELECT e.*, d.DepartmentName 
        FROM employee e 
        LEFT JOIN department d ON e.DepartmentID = d.DepartmentID
        WHERE EmployeeID = '$EmployeeID'";
$rs = $conn->query($sql);
$r = $rs->fetch_object();
?>

<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>โปรไฟล์ - Payroll System</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #007bff;
            --bg: #f7f9fc;
            --white: #ffffff;
            --text-dark: #222;
            --text-muted: #666;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Kanit', sans-serif;
        }

        body {
            background: var(--bg);
            color: var(--text-dark);
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            background: var(--white);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            padding: 24px 16px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .sidebar h2 {
            color: var(--primary);
            font-size: 20px;
            margin-bottom: 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-dark);
            padding: 10px 12px;
            border-radius: 8px;
            transition: 0.2s;
        }

        .sidebar a:hover {
            background: var(--primary);
            color: #fff;
        }

        /* Main Content */
        .main {
            margin-left: 260px;
            padding: 30px 40px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 22px;
        }

        .user-info a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        /* Profile Card */
        .card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }

        .card-content {
            flex: 1;
            min-width: 250px;
        }

        h2.card-title {
            margin-bottom: 16px;
            color: var(--primary);
        }

        .info {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 10px 16px;
        }

        .info label {
            font-weight: 600;
            color: #334;
        }

        .info div {
            padding: 6px 0;
            border-bottom: 1px solid #e0e4e8;
        }

        .actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }

        .btn {
            background: var(--primary);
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

        @media (max-width: 768px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: center;
            }

            .main {
                margin-left: 0;
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>

    <div class="main">
        <div class="header">
            <h1>โปรไฟล์ผู้ใช้งาน</h1>
            <div class="user-info">
                ผู้ใช้งาน:
                <a href="profile.php"><?= htmlspecialchars($r->FirstName) ?> <?= htmlspecialchars($r->Lastname) ?></a>
            </div>
        </div>

        <div class="card">
            <div class="card-content">
                <h2 class="card-title">ข้อมูลโปรไฟล์</h2>
                <div class="info">
                    <label>ชื่อ-นามสกุล:</label>
                    <div><?= htmlspecialchars($r->FirstName) ?> <?= htmlspecialchars($r->Lastname) ?></div>

                    <label>ตำแหน่ง:</label>
                    <div><?= htmlspecialchars($r->Position ?? '-') ?></div>

                    <label>แผนก:</label>
                    <div><?= htmlspecialchars($r->DepartmentName ?? '-') ?></div>

                    <label>วันเกิด:</label>
                    <div><?= htmlspecialchars($r->birthday ?? '-') ?></div>

                    <label>เงินเดือนฐาน:</label>
                    <div><?= htmlspecialchars($r->BaseSalary ?? '-') ?></div>

                    <label>เวลาเริ่มงาน:</label>
                    <div><?= htmlspecialchars($r->Workstart ?? '-') ?></div>

                    <label>เวลาสิ้นสุดงาน:</label>
                    <div><?= htmlspecialchars($r->WorkEnd ?? '-') ?></div>
                </div>

                <div class="actions">
                    
                    <a href="profile_edit.php" class="btn">แก้ไขข้อมูล</a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>