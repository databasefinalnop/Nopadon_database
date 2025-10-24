<?php
session_start();
include("connect_db.php"); // เชื่อมต่อฐานข้อมูล

$months = [];
$salary_month = [];
$ot_month = [];
$bonus_month = []; // เงินสวัสดิการจากตาราง bonus
$total_month = [];

// สร้างเดือน 12 เดือน (มกราคม-ธันวาคม)
for ($m = 1; $m <= 12; $m++) {
    $months[] = date('M', mktime(0, 0, 0, $m, 1)); // Jan, Feb, ...

    // ---------- เงินเดือนรวมของเดือน $m ----------
    $sql_salary = "SELECT SUM(BaseSalary) as total_salary 
                   FROM employee 
                   WHERE MONTH(Startdate) <= ?";
    $stmtSalary = $conn->prepare($sql_salary);
    $stmtSalary->bind_param("i", $m);
    $stmtSalary->execute();
    $resSalary = $stmtSalary->get_result();
    $rowS = $resSalary->fetch_assoc();
    $salary = $rowS['total_salary'] ?? 0;
    $salary_month[] = (float)$salary;
    $stmtSalary->close();

    // ---------- OT รวมของเดือน $m ----------
    $sql_ot = "SELECT SUM(otamount) as total_ot 
               FROM ot 
               WHERE MONTH(dates) = ?";
    $stmtOt = $conn->prepare($sql_ot);
    $stmtOt->bind_param("i", $m);
    $stmtOt->execute();
    $resOt = $stmtOt->get_result();
    $rowO = $resOt->fetch_assoc();
    $ot = $rowO['total_ot'] ?? 0;
    $ot_month[] = (float)$ot;
    $stmtOt->close();

    // ---------- สวัสดิการ (จากตาราง bonus) ของเดือน $m ----------
    // ใช้ Type IN (...) เพื่อรวมหลายประเภทอย่างถูกต้อง
    $sql_bonus = "SELECT IFNULL(SUM(Amount),0) AS total_bonus
                  FROM bonus
                  WHERE MONTH(Dates) = ? AND Type IN ('โบนัส','ค่าเดินทาง','ประกัน')";
    $stmtBonus = $conn->prepare($sql_bonus);
    $stmtBonus->bind_param("i", $m);
    $stmtBonus->execute();
    $resBonus = $stmtBonus->get_result();
    $rowB = $resBonus->fetch_assoc();
    $bonus = $rowB['total_bonus'] ?? 0;
    $bonus_month[] = (float)$bonus;
    $stmtBonus->close();

    // ---------- รวมทั้งเดือน (ปรับให้รวม bonus ด้วย) ----------
    // ในที่นี้ total = salary + ot + bonus
    $total_month[] = (float)$salary + (float)$ot + (float)$bonus;
}

// รวมยอดทั้งหมด 12 เดือน
$total_salary = array_sum($salary_month);
$total_ot = array_sum($ot_month);
$total_bonus = array_sum($bonus_month);
$total_all = array_sum($total_month);
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>รายงานสรุป</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #007bff;
            --bg: #f7f9fc;
            --white: #ffffff;
            --text-dark: #222;
            --text-muted: #666;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Kanit', sans-serif; }
        body { background: var(--bg); color: var(--text-dark); }
        .sidebar{width:240px;background:var(--white);position:fixed;top:0;left:0;bottom:0;padding:24px 16px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:16px;}
        .sidebar h2{color:var(--primary);font-size:20px;margin-bottom:10px;}
        .sidebar a{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--text-dark);padding:10px 12px;border-radius:8px;transition:0.2s;}
        .sidebar a:hover{background:var(--primary);color:#fff;}
        .main { margin-left: 260px; padding: 24px; }
        .card { background: #fff; padding: 12px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,.04); margin-bottom: 12px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php if(file_exists("nav.php")) include("nav.php"); ?>
    </div>

<div class="main">
    <h1>รายงานสรุปรายเดือน</h1>

    <div class="card">
        <strong>เงินเดือนรวมทั้งปี:</strong> <?= number_format($total_salary) ?> ฿
        &nbsp; | &nbsp; <strong>โอทีรวมทั้งปี:</strong> <?= number_format($total_ot) ?> ฿
        &nbsp; | &nbsp; <strong>สวัสดิการรวมทั้งปี:</strong> <?= number_format($total_bonus) ?> ฿
        &nbsp; | &nbsp; <strong>รวมทั้งหมด:</strong> <?= number_format($total_all) ?> ฿
    </div>

    <div class="card">
        <canvas id="reportChart" height="140"></canvas>
    </div>

    <script>
    const ctx = document.getElementById('reportChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [
                { label: 'เงินเดือนรวม', data: <?= json_encode($salary_month) ?>, backgroundColor: 'rgba(54, 162, 235, 0.7)' },
                { label: 'โอทีรวม', data: <?= json_encode($ot_month) ?>, backgroundColor: 'rgba(255, 206, 86, 0.7)' },
                { label: 'เงินสวัสดิการ', data: <?= json_encode($bonus_month) ?>, backgroundColor: 'rgba(153, 102, 255, 0.7)' },
                { label: 'รวมทั้งหมด', data: <?= json_encode($total_month) ?>, backgroundColor: 'rgba(75, 192, 192, 0.7)' }
            ]
        },
        options: {
            responsive:true,
            plugins:{ legend:{ position:'bottom' } },
            scales:{ y:{ beginAtZero:true } }
        }
    });
    </script>
</div>
</body>
</html>
