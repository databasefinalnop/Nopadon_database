<?php
include("../connect_db.php");
session_start();
ob_start();

if (empty($_SESSION['EmployeeID'])) {
    header("Location:../index.php");
    exit();
}

$EmployeeID = $_SESSION['EmployeeID'];

// ตั้งค่าพื้นฐาน
$work_start = '08:00';
$late_threshold_min = 15;
$late_penalty_per_min = 5;

function diff_minutes($a, $b)
{
    if (empty($a) || empty($b))
        return 0;
    $ta = strtotime($a);
    $tb = strtotime($b);
    if ($ta === false || $tb === false)
        return 0;
    return max(0, intval(round(($ta - $tb) / 60)));
}

// ตรวจว่าตาราง attendance มีอยู่หรือไม่
$tableName = 'attendance';
$check = $conn->query("SHOW TABLES LIKE '{$tableName}'");
if (!$check || $check->num_rows == 0) {
    echo "<p style='color:red;padding:20px;font-family:kanit;'>❌ ไม่พบตาราง '{$tableName}' ในฐานข้อมูล</p>";
    exit;
}

// ✅ JOIN employee เพื่อดึงชื่อจาก employee
$sql = "
    SELECT a.*, e.FirstName, e.Lastname 
    FROM attendance a
    INNER JOIN employee e ON a.EmployeeID = e.EmployeeID
    WHERE a.EmployeeID = ?
    ORDER BY a.Dates DESC, a.Timein DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $EmployeeID);
$stmt->execute();
$result = $stmt->get_result();
?>

<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <title>จัดการเวลาเข้างาน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #007bff;
            --bg: #f7f9fc;
            --white: #ffffff;
            --text-dark: #222;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            --edit: #28a745;
            --delete: #dc3545;
            --late: #e74c3c;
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
            font-size: 22px;
            margin-bottom: 12px;
            color: var(--primary);
        }

        .btn-add {
            background: var(--primary);
            color: #fff;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            transition: 0.2s;
        }

        .btn-add:hover {
            background: #0056b3;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            background: var(--white);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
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

        .btn-edit,
        .btn-delete {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            transition: 0.2s;
            margin-right: 4px;
        }

        .btn-edit {
            background: var(--edit);
        }

        .btn-edit:hover {
            background: #218838;
        }

        .btn-delete {
            background: var(--delete);
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .badge.late {
            display: inline-block;
            background: var(--late);
            color: #fff;
            font-size: 12px;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 6px;
        }

        p {
            margin-bottom: 10px;
            color: #333;
        }
    </style>
</head>

<body>
    <?php include("nav.php"); ?>

    <div class="main">
        <h1>จัดการเวลาเข้างาน</h1>
        <p>ตั้งค่า: เวลาทำงานปกติ <b><?= $work_start ?></b> | เกณฑ์มาสาย <b><?= $late_threshold_min ?></b> นาที |
            หัก <b><?= $late_penalty_per_min ?></b> ฿/นาที
        </p>
        <a class="btn-add" href="add_attendance.php">+ เพิ่มบันทึกเวลา</a>

        <table class="table">
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>ชื่อพนักงาน</th>
                    <th>วันที่</th>
                    <th>เวลาเข้า</th>
                    <th>เวลาออก</th>
                    <th>มาสาย (นาที)</th>
                    <th>ค่าหัก (฿)</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($r = $result->fetch_assoc()):
                        $emp_id = $r['EmployeeID'];
                        $name = $r['FirstName'] . ' ' . $r['Lastname'];
                        $date = $r['Dates'];
                        $time_in = $r['Timein'];
                        $time_out = $r['Timeout'];
                        $attendance_id = $r['AttendanceID'];

                        $late = diff_minutes($time_in, $work_start);
                        $penalty = ($late > $late_threshold_min) ? ($late * $late_penalty_per_min) : 0;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($emp_id) ?></td>
                            <td><?= htmlspecialchars($name) ?></td>
                            <td><?= htmlspecialchars($date) ?></td>
                            <td><?= htmlspecialchars($time_in) ?></td>
                            <td><?= htmlspecialchars($time_out ?: '-') ?></td>
                            <td>
                                <?= $late ?>
                                <?php if ($late > $late_threshold_min): ?>
                                    <span class="badge late">มาสาย</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($penalty, 0) ?></td>
                            <td>
                                <a href="edit_attendance.php?id=<?= urlencode($attendance_id) ?>" class="btn-edit">แก้ไข</a>
                                <a href="delete_attendance.php?id=<?= urlencode($attendance_id) ?>" class="btn-delete"
                                    onclick="return confirm('ต้องการลบข้อมูลนี้หรือไม่?')">ลบ</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:20px;">ไม่มีข้อมูลบันทึกเวลา</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>