<?php
include("connect_db.php");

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

// ใช้ SELECT * ธรรมดา
$sql = "SELECT * FROM `{$tableName}` ORDER BY Dates DESC, Timein DESC";
$result = $conn->query($sql);
if ($result === false) {
    echo "<p style='color:red;padding:20px;font-family:kanit;'>❌ Query ผิดพลาด: " . htmlspecialchars($conn->error) . "</p>";
    exit;
}
?>
<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <title>ดูเวลาเข้างาน</title>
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

        .badge.late {
            color: #fff;
            background: #e74c3c;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 12px;
            margin-left: 4px;
        }
    </style>
</head>

<body>
    <?php include("nav.php"); ?>

    <div class="main">
        <h1>ดูเวลาเข้างาน</h1>
        <p>ตั้งค่า: เวลาทำงานปกติ <?php echo $work_start; ?> | เกณฑ์มาสาย <?php echo $late_threshold_min; ?> นาที | หัก
            <?php echo $late_penalty_per_min; ?> ฿/นาที
        </p>

        <table class="table" style="margin-top:16px">
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>ชื่อ</th>
                    <th>วันที่</th>
                    <th>เวลาเข้า</th>
                    <th>เวลาออก</th>
                    <th>มาสาย (นาที)</th>
                    <th>ค่าหัก (฿)</th>
                    <th>สถานะ</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0):
                    while ($r = $result->fetch_assoc()):
                        $emp_id = $r['EmployeeID'] ?? '-';
                        $name = $r['EmployeeName'] ?? '-';
                        $date = $r['Dates'] ?? '-';
                        $time_in = $r['Timein'] ?? '';
                        $time_out = $r['Timeout'] ?? '';

                        $late = diff_minutes($time_in, $work_start);
                        $penalty = ($late > $late_threshold_min) ? ($late * $late_penalty_per_min) : 0;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($emp_id) ?></td>
                            <td><?= htmlspecialchars($name) ?></td>
                            <td><?= htmlspecialchars($date) ?></td>
                            <td><?= htmlspecialchars($time_in) ?></td>
                            <td><?= htmlspecialchars($time_out) ?></td>
                            <td>
                                <?= $late ?>
                                <?php if ($late > $late_threshold_min): ?>
                                    <span class="badge late">มาสาย</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($penalty, 0) ?></td>
                            <td><small style="color:#666">ดูได้อย่างเดียว</small></td>
                        </tr>
                        <?php
                    endwhile;
                else:
                    ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:20px;">ไม่มีข้อมูลบันทึกเวลา</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html> 