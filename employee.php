<?php
session_start();
ob_start();

if (empty($_SESSION['adminid'])) {
    header("Location:index.php");
    exit();
}

include("connect_db.php");

$adminid = $_SESSION['adminid'];

// ดึงข้อมูลพนักงานพร้อมชื่อแผนก
$sql = "
SELECT e.EmployeeID, e.FirstName, e.Lastname, e.birthday, e.Position, e.DepartmentID, d.DepartmentName, 
       e.BaseSalary, e.Startdate, e.Workstart, e.WorkEnd
FROM employee e
LEFT JOIN department d ON e.DepartmentID = d.DepartmentID
ORDER BY e.EmployeeID ASC
";
$result = $conn->query($sql);
$rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>จัดการข้อมูลพนักงาน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #007bff;
            --bg: #f7f9fc;
            --white: #ffffff;
            --text-dark: #222;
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

        .main {
            margin-left: 260px;
            padding: 24px;
        }

        h1 {
            font-size: 20px;
            margin-bottom: 16px;
        }

        .btn-add {
            background: var(--primary);
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-add:hover {
            background: #0056b3;
            color: #fff;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .table th {
            background: #0b63d4;
            color: #fff;
            padding: 10px;
            text-align: left;
        }

        .table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .table tr:hover {
            background: #f9f9f9;
        }

        .btn-warning {
            background: #f39c12;
            border: none;
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            text-decoration: none;
        }

        .btn-warning:hover {
            background: #d68910;
        }

        .btn-danger {
            background: #e74c3c;
            border: none;
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            text-decoration: none;
        }

        .btn-danger:hover {
            background: #c0392b;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>

    <div class="main">
        <div class="d-flex justify-content-between align-items-center">
            <h1>จัดการข้อมูลพนักงาน</h1>
            <a href="insertEmp.php" class="btn-add">+ เพิ่มพนักงานใหม่</a>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>รหัสพนักงาน</th>
                    <th>ชื่อ-สกุล</th>
                    <th>วันเกิด</th>
                    <th>แผนก</th>
                    <th>ตำแหน่ง</th>
                    <th>เงินเดือน</th>
                    <th>วันที่เริ่มงาน</th>
                    <th>เวลาเริ่มงาน</th>
                    <th>เวลาเลิกงาน</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="10" class="text-center">ไม่มีข้อมูลพนักงาน</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['EmployeeID']) ?></td>
                            <td><?= htmlspecialchars($r['FirstName'] . ' ' . $r['Lastname']) ?></td>
                            <td><?= htmlspecialchars($r['birthday']) ?></td>
                            <td><?= htmlspecialchars($r['DepartmentName'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($r['Position']) ?></td>
                            <td><?= number_format($r['BaseSalary'], 2) ?> ฿</td>
                            <td><?= htmlspecialchars($r['Startdate']) ?></td>
                            <td><?= htmlspecialchars($r['Workstart']) ?></td>
                            <td><?= htmlspecialchars($r['WorkEnd']) ?></td>
                            <td>
                                <a href="form_update_Emp.php?EmployeeID=<?= urlencode($r['EmployeeID']) ?>"
                                    class="btn-warning">แก้ไข</a>
                                <a href="employee_delete.php?EmployeeID=<?= urlencode($r['EmployeeID']) ?>" class="btn-danger"
                                    onclick="return confirm('ยืนยันการลบพนักงาน <?= addslashes(htmlspecialchars($r['FirstName'] . ' ' . $r['Lastname'])) ?> ?')">ลบ</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>