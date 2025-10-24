<?php
session_start();
include("connect_db.php"); // เชื่อมต่อฐานข้อมูล

$year_start = date('Y-01-01'); // วันที่ 1 มกราคมปีปัจจุบัน
$bonus_percent = 10; // 10% ของเงินเดือน
$transport_per_month = 1500; // ค่าเดินทางต่อเดือน
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
// 0️⃣ ลบโบนัสของพนักงานที่ทำงานไม่ครบปี (Startdate หลัง 1 มกราคม)
$delete_sql = "DELETE b FROM bonus b
               JOIN employee e ON b.EmployeeID = e.EmployeeID
               WHERE b.Type='bonus' AND b.Dates=? AND e.Startdate > ?";
$del_stmt = $conn->prepare($delete_sql);
$del_stmt->bind_param("ss", $year_start, $year_start);
$del_stmt->execute();
$del_stmt->close();

// 1️⃣ Insert โบนัสประจำปีสำหรับพนักงานที่เริ่มงานก่อน 1 มกราคม
$sql_emp = "SELECT EmployeeID, FirstName, BaseSalary, Startdate 
            FROM employee 
            WHERE Startdate <= ?";
$stmt_emp = $conn->prepare($sql_emp);
$stmt_emp->bind_param("s", $year_start);
$stmt_emp->execute();
$result_emp = $stmt_emp->get_result();

while ($row = $result_emp->fetch_assoc()) {
    $emp_id = $row['EmployeeID'];
    $bonus_amount = round($row['BaseSalary'] * $bonus_percent / 100, 2);

    // ตรวจสอบว่ามีโบนัสปีนี้แล้วหรือยัง
    $check = $conn->prepare("SELECT * FROM bonus WHERE EmployeeID=? AND Type='bonus' AND Dates=?");
    $check->bind_param("ss", $emp_id, $year_start);
    $check->execute();
    $res_check = $check->get_result();

    if ($res_check->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO bonus (EmployeeID, Type, Amount, Dates) VALUES (?, 'bonus', ?, ?)");
        $insert->bind_param("sds", $emp_id, $bonus_amount, $year_start);
        $insert->execute();
        $insert->close();
    }
    $check->close();

    // --- เพิ่มสวัสดิการค่าเดินทางรายเดือน ---
    $start = new DateTime($row['Startdate']);
    $end = new DateTime(); // วันนี้
    $interval = new DateInterval('P1M');
    $period = new DatePeriod($start, $interval, $end);

    foreach ($period as $dt) {
        $allowance_date = $dt->format('Y-m-01'); // วันที่ 1 ของแต่ละเดือน

        // ตรวจสอบว่าเคยมีแล้วไหม
        $chk_allow = $conn->prepare("SELECT * FROM bonus WHERE EmployeeID=? AND Type='ค่าเดินทาง' AND Dates=?");
        $chk_allow->bind_param("ss", $emp_id, $allowance_date);
        $chk_allow->execute();
        $res_chk_allow = $chk_allow->get_result();

        if ($res_chk_allow->num_rows == 0) {
            $ins_allow = $conn->prepare("INSERT INTO bonus (EmployeeID, Type, Amount, Dates) VALUES (?, 'ค่าเดินทาง', ?, ?)");
            $ins_allow->bind_param("sds", $emp_id, $transport_per_month, $allowance_date);
            $ins_allow->execute();
            $ins_allow->close();
        }
        $chk_allow->close();
    }
}
$stmt_emp->close();

// 2️⃣ ดึงข้อมูลจาก table bonus join กับ employee เรียงตามวันที่ล่าสุด
$sql = "SELECT e.EmployeeID, e.FirstName, e.BaseSalary, b.Type, b.Amount, b.Dates
        FROM bonus b
        JOIN employee e ON e.EmployeeID = b.EmployeeID
        ORDER BY b.Dates DESC, e.EmployeeID ASC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

$employees = [];
$total_bonus = 0;
while ($row = $result->fetch_assoc()) {
    $employees[] = $row;
    $total_bonus += $row['Amount'];
}
$stmt->close();

$sql = "SELECT e.EmployeeID, e.FirstName, e.BaseSalary, b.Type, b.Amount, b.Dates
        FROM bonus b
        JOIN employee e ON e.EmployeeID = b.EmployeeID";

if ($filter_type != '') {
    $sql .= " WHERE b.Type = ?";
    $sql .= " ORDER BY b.Dates DESC, e.EmployeeID ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $filter_type);
} else {
    $sql .= " ORDER BY b.Dates DESC, e.EmployeeID ASC";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();

$employees = [];
$total_bonus = 0;
while ($row = $result->fetch_assoc()) {
    $employees[] = $row;
    $total_bonus += $row['Amount'];
}
$stmt->close();
?>



<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>โบนัสประจำปี</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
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

        .note {
            background: #fff;
            padding: 12px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            margin-bottom: 12px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .table th {
            background: #0b63d4;
            color: #fff;
            padding: 10px;
            text-align: center;
        }

        .table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: center;
        }

        .table tr:last-child {
            font-weight: 700;
            background: #f0f4ff;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>

    <div class="main">
        <h1>สวัสดิการประจำปี <?= date('Y') ?></h1>
        <div class="note">
            <p>จำนวนพนักงานที่ได้รับสวัสดิการ: <?= count($employees) ?></p>
            <p>รวมเงินทั้งหมด: <?= number_format($total_bonus, 2) ?> ฿</p>
            <form method="get" style="margin-top:10px;">
                <label>กรองสวัสดิการ: </label>
                <select name="type" onchange="this.form.submit()">
                    <option value="">ทั้งหมด</option>
                    <option value="bonus" <?= ($filter_type == 'bonus') ? 'selected' : '' ?>>โบนัส</option>
                    <option value="ค่าเดินทาง" <?= ($filter_type == 'ค่าเดินทาง') ? 'selected' : '' ?>>ค่าเดินทาง</option>
                </select>
            </form>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>ชื่อ</th>
                    <th>เงินเดือน</th>
                    <th>ประเภท</th>
                    <th>จำนวนเงิน (฿)</th>
                    <th>วันที่</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['EmployeeID']) ?></td>
                        <td><?= htmlspecialchars($e['FirstName']) ?></td>
                        <td><?= number_format($e['BaseSalary']) ?></td>
                        <td><?= htmlspecialchars($e['Type']) ?></td>
                        <td><?= number_format($e['Amount'], 2) ?></td>
                        <td><?= htmlspecialchars($e['Dates']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>