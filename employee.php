<?php
session_start();
ob_start();

if (empty($_SESSION['adminid'])) {
    header("Location:index.php");
    exit();
}

include("connect_db.php");

$adminid = $_SESSION['adminid'];

$sql = "SELECT EmployeeID, FirstName, Lastname,birthday, Position, DepartmentID, BaseSalary, Startdate, Workstart, WorkEnd 
        FROM employee 
        ORDER BY EmployeeID ASC";
$result = $conn->query($sql);
$rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>จัดการข้อมูลพนักงาน - Payroll System</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --bg: #f7f9fc;
            --card: #ffffff;
            --accent: #0b63d4;
            --muted: #65738a;
            --primary: #007bff;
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
            padding: 30px 40px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 20px;
            margin-top: 0;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #0b63d4;
            color: #fff;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .btn-add {
            background: var(--accent);
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            padding: 8px 14px;
        }

        .btn-add:hover {
            background: #084a9a;
            color: #fff;
        }

        .btn-warning {
            background: #f39c12;
            border: none;
        }

        .btn-danger {
            background: #e74c3c;
            border: none;
        }

        .btn-warning:hover {
            background: #d68910;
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
            <a href="insertEmp.php" class="btn btn-add">+ เพิ่มพนักงานใหม่</a>
        </div>

        <table class="table mt-3">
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
                        <td colspan="9" class="text-center">ไม่มีข้อมูลพนักงาน</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['EmployeeID']) ?></td>
                            <td><?= htmlspecialchars($r['FirstName'] . ' ' . $r['Lastname']) ?></td>
                            <td><?= htmlspecialchars($r['birthday']) ?></td>
                       
                            <td><?= htmlspecialchars($r['DepartmentID']) ?></td>
                                 <td><?= htmlspecialchars($r['Position']) ?></td>
                            <td><?= number_format($r['BaseSalary'], 2) ?> ฿</td>
                            <td><?= htmlspecialchars($r['Startdate']) ?></td>
                            <td><?= htmlspecialchars($r['Workstart']) ?></td>
                            <td><?= htmlspecialchars($r['WorkEnd']) ?></td>
                            <td>
                                <a href="form_update_Emp.php?EmployeeID=<?= urlencode($r['EmployeeID']) ?>"
                                    class="btn btn-sm btn-warning text-white">แก้ไข</a>
                                <a href="employee_delete.php?EmployeeID=<?= urlencode($r['EmployeeID']) ?>"
                                    class="btn btn-sm btn-danger text-white"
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