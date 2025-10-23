<?php
// attendance.php - จัดการเวลาเข้า-ออกงาน (ตัวอย่างแบบพื้นฐาน)
$attendances = [
    ['id' => 'E001', 'name' => 'สมชาย ใจดี', 'date' => '2025-10-01', 'in' => '08:05', 'out' => '17:00'],
    ['id' => 'E002', 'name' => 'สมหญิง แสนงาม', 'date' => '2025-10-01', 'in' => '08:30', 'out' => '17:10'],
    ['id' => 'E003', 'name' => 'อนุชา แก้วมณี', 'date' => '2025-10-01', 'in' => '07:55', 'out' => '16:50'],
];
// ตั้งค่ามาตรฐาน
$work_start = '08:00';
$late_threshold_min = 15; // ถ้ามาสายเกิน 15 นาทีถือมาสาย
$late_penalty_per_min = 5; // บาท/นาที
// ฟังก์ชันช่วยคำนวณมาสาย (นาที)
function diff_minutes($a, $b)
{
    $ta = strtotime($a);
    $tb = strtotime($b);
    return max(0, intval(round(($ta - $tb) / 60)));
}
?>
<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>จัดการเวลาเข้างาน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
    <style>
        /* ใช้สไตล์เดียวกับไฟล์อื่น ๆ (ย่อ/กระชับ) */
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
            padding: 24px
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden
        }

        .table th {
            background: #0b63d4;
            color: #fff;
            padding: 10px;
            text-align: left
        }

        .table td {
            padding: 10px;
            border-bottom: 1px solid #eee
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 13px
        }

        .badge.late {
            background: #ffecec;
            color: #a00000
        }

        .btn {
            background: #0b63d4;
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 1rem;
            display: inline-block;
        }
    </style>
</head>

<body>
    <div class="sidebar">
            <h2>เมนูหลัก</h2>
            <?php include("nav.php"); ?>
        </div>

    <div class="main">
        <h1>จัดการเวลาเข้างาน</h1>
        <p>ตั้งค่า: เวลาทำงานปกติ <?php echo $work_start; ?> | เกณฑ์มาสาย <?php echo $late_threshold_min; ?> นาที | หัก
            <?php echo $late_penalty_per_min; ?> ฿/นาที
        </p>

        <a class="btn" href="#">+ เพิ่มบันทึกเวลา</a>

        <table class="table" style="margin-top:16px">
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>ชื่อ</th>
                    <th>วันที่</th>
                    <th>เข้า</th>
                    <th>ออก</th>
                    <th>มาสาย (นาที)</th>
                    <th>ค่าหัก (฿)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendances as $r):
                    $late = diff_minutes($r['in'], $work_start);
                    $penalty = ($late > $late_threshold_min) ? ($late * $late_penalty_per_min) : 0;
                    ?>
                    <tr>
                        <td><?php echo $r['id']; ?></td>
                        <td><?php echo $r['name']; ?></td>
                        <td><?php echo $r['date']; ?></td>
                        <td><?php echo $r['in']; ?></td>
                        <td><?php echo $r['out']; ?></td>
                        <td><?php echo $late; ?>
                            <?php if ($late > $late_threshold_min)
                                echo '<span class="badge late">มาสาย</span>'; ?>
                        </td>
                        <td><?php echo number_format($penalty, 0); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>